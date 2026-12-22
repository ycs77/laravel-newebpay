<?php

use Carbon\Carbon;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\BNPLRefundType;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\BNPL\RefundOptions;
use Ycs77\NewebPay\Options\Options;
use Ycs77\NewebPay\Resources\BNPL;
use Ycs77\NewebPay\Results\BNPL\RefundResult;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->decryptedData = [
        'MerchantOrderNo' => 'Order001',
        'TradeNo' => '26031917135714673',
        'RefundAmount' => '100',
        'RefundDate' => '2026-04-20 16:51:16',
        'RefundType' => 'refund',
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
            'Amt' => 100,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'AFTEE',
            'Reason' => '一般退貨',
        ],
        'RespondType_' => 'JSON',
    ];
});

test('BNPL 取消交易／退款 → AFTEE 成功退款', function () {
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
        ->refund()
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(100)
        ->withReason('一般退貨')
        ->onPreparedOptions(function (Options $options) {
            expect($options->toArray())->toBe($this->expectedOptionsData);
        })
        ->send();

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://ccore.newebpay.com/API/Bnpl/refund'
            && $request['UID_'] === 'TestMerchantID1234'
            && $request['Version_'] === '1.1'
            && $request['EncryptData_'] === 'encrypted_request_data'
            && $request['HashData_'] === 'hashed_request_data'
            && $request['RespondType_'] === 'JSON';
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('26031917135714673')
        ->and($result->amount())->toBe(100)
        ->and($result->refundDate())->toEqual(Carbon::create(2026, 4, 20, 16, 51, 16))
        ->and($result->refundType())->toBe(BNPLRefundType::REFUND);
});

test('BNPL 取消交易／退款 → 回應雜湊驗證失敗時拋出 DecryptException', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_response_data')
            ->andReturn('expected_hash_data');
    });
    Http::fake(['*' => Http::response($this->responseData)]);

    NewebPay::bnpl()
        ->refund()
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(100)
        ->withReason('一般退貨')
        ->send();
})->throws(DecryptException::class, '雜湊驗證錯誤');

test('BNPL 取消交易／退款 → 模擬退款交易', function () {
    NewebPay::fake([
        RefundResult::make(array_merge($this->responseData, [
            'EncryptData' => $this->decryptedData,
        ])),
    ]);

    $result = NewebPay::bnpl()
        ->refund()
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(100)
        ->withReason('一般退貨')
        ->send();

    NewebPay::assertSent(BNPL::class, 'refund', function (RefundOptions $options) {
        return $options->paymentType === PaymentType::AFTEE
            && $options->orderNo === 'Order001'
            && $options->amount === 100
            && $options->reason === '一般退貨';
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->amount())->toBe(100);
});
