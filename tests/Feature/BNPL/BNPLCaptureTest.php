<?php

use Carbon\Carbon;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\BNPL\CaptureOptions;
use Ycs77\NewebPay\Options\Options;
use Ycs77\NewebPay\Resources\BNPL;
use Ycs77\NewebPay\Results\BNPL\CaptureResult;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->decryptedData = [
        'MerchantOrderNo' => 'Order001',
        'TradeNo' => '26033109045614806',
        'Amount' => '1050',
        'CloseDate' => '2026-03-31 09:34:27',
    ];

    $this->responseData = [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'EncryptData' => 'encrypted_response_data',
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.1',
    ];

    $this->expectedOptionsData = [
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.1',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'AFTEE',
        ],
        'RespondType_' => 'JSON',
    ];
});

test('BNPL 請款 → AFTEE 成功請款', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_response_data')
            ->andReturn('hashed_response_data');
        $mock->shouldReceive('decryptByAES')
            ->with('encrypted_response_data')
            ->andReturn($this->decryptedData);
    });
    Http::fake(['*' => Http::response($this->responseData)]);

    $result = NewebPay::bnpl()
        ->capture()
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->onPreparedOptions(function (Options $options) {
            expect($options->toArray())->toBe($this->expectedOptionsData);
        })
        ->send();

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://ccore.newebpay.com/API/Bnpl/settle'
            && $request['UID_'] === 'TestMerchantID1234'
            && $request['Version_'] === '1.1'
            && $request['EncryptData_'] === 'encrypted_request_data'
            && $request['HashData_'] === 'hashed_request_data'
            && $request['RespondType_'] === 'JSON';
    });

    expect($result)->toBeInstanceOf(CaptureResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('26033109045614806')
        ->and($result->amount())->toBe(1050)
        ->and($result->closeDate())->toEqual(Carbon::create(2026, 3, 31, 9, 34, 27));
});

test('BNPL 請款 → 模擬請款交易', function () {
    NewebPay::fake([
        CaptureResult::make(array_merge($this->responseData, [
            'EncryptData' => $this->decryptedData,
        ])),
    ]);

    $result = NewebPay::bnpl()
        ->capture()
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->send();

    NewebPay::assertSent(BNPL::class, 'capture', function (CaptureOptions $options) {
        return $options->paymentType === PaymentType::AFTEE
            && $options->orderNo === 'Order001'
            && $options->amount === 1050;
    });

    expect($result)->toBeInstanceOf(CaptureResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->amount())->toBe(1050);
});
