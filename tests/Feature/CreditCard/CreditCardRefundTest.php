<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\CreditCard\RefundOptions;
use Ycs77\NewebPay\Options\Options;
use Ycs77\NewebPay\Resources\CreditCard;
use Ycs77\NewebPay\Results\CreditCard\RefundResult;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->responseData = [
        'Status' => 'SUCCESS',
        'Message' => '退款成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 1050,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => 'Order001',
        ],
    ];

    $this->expectedOptionsData = [
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.1',
            'Amt' => 1050,
            'MerchantOrderNo' => 'Order001',
            'TimeStamp' => Carbon::now()->timestamp,
            'IndexType' => 1,
            'TradeNo' => '',
            'CloseType' => 2,
        ],
    ];
});

test('信用卡退款 → 成功退款', function () {
    partialMock(Crypto::class)->allows('encryptByAES')->andReturn('encrypted_data');
    Http::fake(['*' => Http::response($this->responseData)]);

    $result = NewebPay::creditCard()
        ->refund()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->onPreparedOptions(function (Options $options) {
            expect($options->toArray())->toBe($this->expectedOptionsData);
        })
        ->send();

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->amount())->toBe(1050);
});

test('信用卡退款 → 成功取消退款', function () {
    $this->responseData['Message'] = '取消退款成功';
    $this->expectedOptionsData['PostData_']['Cancel'] = 1;

    partialMock(Crypto::class)->allows('encryptByAES')->andReturn('encrypted_data');
    Http::fake(['*' => Http::response($this->responseData)]);

    $result = NewebPay::creditCard()
        ->refund()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->reverse()
        ->onPreparedOptions(function (Options $options) {
            expect($options->toArray())->toBe($this->expectedOptionsData);
        })
        ->send();

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->amount())->toBe(1050);
});

test('信用卡退款 → 模擬退款交易', function () {
    NewebPay::fake([RefundResult::make($this->responseData)]);

    $result = NewebPay::creditCard()
        ->refund()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->send();

    NewebPay::assertSent(CreditCard::class, 'refund', function (RefundOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->amount === 1050
            && $options->reverse === false;
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->amount())->toBe(1050);
});

test('信用卡退款 → 模擬取消退款交易', function () {
    $this->responseData['Message'] = '取消退款成功';

    NewebPay::fake([RefundResult::make($this->responseData)]);

    $result = NewebPay::creditCard()
        ->refund()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->reverse()
        ->send();

    NewebPay::assertSent(CreditCard::class, 'refund', function (RefundOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->amount === 1050
            && $options->reverse === true;
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->amount())->toBe(1050);
});
