<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Results\BNPL\CaptureResult;

test('BNPL CaptureResult → 解析請款成功結果', function () {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'EncryptData' => [
            'MerchantOrderNo' => 'Order001',
            'TradeNo' => '26033109045614806',
            'Amount' => '1050',
            'CloseDate' => '2026-03-31 09:34:27',
        ],
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.1',
    ];

    $result = new CaptureResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('成功')
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('26033109045614806')
        ->and($result->amount())->toBe(1050)
        ->and($result->closeDate())->toEqual(Carbon::create(2026, 3, 31, 9, 34, 27));
});
