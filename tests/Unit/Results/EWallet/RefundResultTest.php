<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Results\EWallet\RefundResult;

test('RefundResult → 解析退款成功結果', function () {
    $data = [
        'Status' => '1000',
        'Message' => '退款申請完成',
        'EncryptData' => [
            'TradeNo' => '21053116112052752',
            'BankMessage' => '成功',
            'BankCode' => '0000',
            'MerchantOrderNo' => 'Order001',
            'RefundAmount' => '100',
            'RefundDate' => '2025-01-01 12:34:56',
        ],
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.0',
    ];

    $result = new RefundResult($data);

    expect($result->status())->toBe('1000')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('退款申請完成')
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->tradeNo())->toBe('21053116112052752')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->amount())->toBe(100)
        ->and($result->refundDate())->toEqual(Carbon::create(2025, 1, 1, 12, 34, 56))
        ->and($result->bankCode())->toBe('0000')
        ->and($result->bankMessage())->toBe('成功');
});

test('RefundResult → 解析退款失敗狀態', function () {
    $data = [
        'Status' => 'TRA10001',
        'Message' => '查無此交易',
    ];

    $result = new RefundResult($data);

    expect($result->status())->toBe('TRA10001')
        ->and($result->isSuccess())->toBeFalse()
        ->and($result->isFail())->toBeTrue()
        ->and($result->message())->toBe('查無此交易');
});
