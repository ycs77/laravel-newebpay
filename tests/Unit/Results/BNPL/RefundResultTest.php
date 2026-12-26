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

test('BNPL RefundResult → 保留藍新回傳的 cancel 類型與金額', function (string $amount, int $expectedAmount) {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'EncryptData' => [
            'MerchantOrderNo' => 'Order001',
            'TradeNo' => '26031917135714673',
            'RefundAmount' => $amount,
            'RefundDate' => '2026-04-20 16:51:16',
            'RefundType' => 'cancel',
        ],
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.1',
    ];

    $result = new RefundResult($data);

    expect($result->amount())->toBe($expectedAmount)
        ->and($result->refundType())->toBe(BNPLRefundType::CANCEL)
        ->and($result->refundType()->label())->toBe('取消交易');
})->with([
    '整筆取消或全額退款' => ['1050', 1050],
    '退完剩餘金額' => ['650', 650],
]);
