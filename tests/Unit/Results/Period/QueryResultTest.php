<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodQueryStatus;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Results\Period\QueryResult;

test('QueryResult → 解析委託單查詢結果', function () {
    $data = [
        'period' => [
            'status' => 'SUCCESS',
            'message' => '查詢成功',
            'result' => [
                'MerchantID' => 'TestMerchantID1234',
                'MerchantOrderNo' => 'Order001',
                'PeriodNo' => 'P231115153213aMDNWZ',
                'PeriodAmt' => 15,
                'PeriodType' => 'M',
                'PeriodPoint' => '05',
                'CreateDate' => '2023-11-15',
                'Status' => 1,
                'TotalTimes' => '12',
                'AlreadyTimes' => '3',
                'NextAuthDate' => '2024-02-05',
            ],
        ],
    ];

    $result = new QueryResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('查詢成功')
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('P231115153213aMDNWZ')
        ->and($result->periodAmount())->toBe(15)
        ->and($result->periodType())->toBe(PeriodType::MONTHLY)
        ->and($result->periodPoint())->toBe('05')
        ->and($result->createDate())->toBeInstanceOf(Carbon::class)
        ->and($result->createDate()->format('Y-m-d H:i:s'))->toBe('2023-11-15 00:00:00')
        ->and($result->periodStatus())->toBe(PeriodQueryStatus::ACTIVE)
        ->and($result->totalTimes())->toBe(12)
        ->and($result->alreadyTimes())->toBe(3)
        ->and($result->nextAuthDate())->toBeInstanceOf(Carbon::class)
        ->and($result->nextAuthDate()->format('Y-m-d H:i:s'))->toBe('2024-02-05 00:00:00');
});
