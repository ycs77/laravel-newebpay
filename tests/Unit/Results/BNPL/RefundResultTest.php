<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\BNPLRefundType;
use Ycs77\NewebPay\Results\BNPL\RefundResult;

test('BNPL RefundResult → 解析退款成功結果', function () {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'EncryptData' => [
            'MerchantOrderNo' => 'Order001',
            'TradeNo' => '26031917135714673',
            'RefundAmount' => '100',
            'RefundDate' => '2026-04-20 16:51:16',
            'RefundType' => 'refund',
        ],
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.1',
    ];

    $result = new RefundResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('成功')
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('26031917135714673')
        ->and($result->amount())->toBe(100)
        ->and($result->refundDate())->toEqual(Carbon::create(2026, 4, 20, 16, 51, 16))
        ->and($result->refundType())->toBe(BNPLRefundType::REFUND)
        ->and($result->refundType()->label())->toBe('退款');
});

test('BNPL RefundResult → 解析取消交易結果', function () {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'EncryptData' => [
            'MerchantOrderNo' => 'Order001',
            'TradeNo' => '26031917135714673',
            'RefundAmount' => '1050',
            'RefundDate' => '2026-04-20 16:51:16',
            'RefundType' => 'cancel',
        ],
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.1',
    ];

    $result = new RefundResult($data);

    expect($result->amount())->toBe(1050)
        ->and($result->refundType())->toBe(BNPLRefundType::CANCEL)
        ->and($result->refundType()->label())->toBe('取消交易');
});
