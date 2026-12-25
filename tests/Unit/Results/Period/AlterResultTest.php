<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodType;
use Ycs77\NewebPay\Results\Period\AlterResult;

test('AlterResult → 解析修改委託金額', function () {
    $data = [
        'period' => [
            'Status' => 'SUCCESS',
            'Message' => '修改成功',
            'Result' => [
                'MerOrderNo' => 'Order001',
                'PeriodNo' => '20200101000000001',
                'AlterAmt' => '1000',
                'PeriodType' => 'D',
                'PeriodPoint' => '3',
                'NewNextAmt' => '1000',
                'NewNextTime' => '2020-02-04',
                'PeriodTimes' => 10,
                'ExtDay' => '2902',
                'NotifyURL' => 'https://example.com/pay/period/notify',
            ],
        ],
    ];

    $result = new AlterResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('修改成功')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('20200101000000001')
        ->and($result->periodAmount())->toBe(1000)
        ->and($result->periodType())->toBe(PeriodType::EVERY_FEW_DAYS)
        ->and($result->periodPoint())->toBe('3')
        ->and($result->newNextAmount())->toBe(1000)
        ->and($result->newNextTime())->toBeInstanceOf(Carbon::class)
        ->and($result->newNextTime()->format('Y-m-d H:i:s'))->toBe('2020-02-04 00:00:00')
        ->and($result->periodTimes())->toBe(10)
        ->and($result->notifyUrl())->toBe('https://example.com/pay/period/notify');

    Carbon::withTestNow('2025-01-31 00:00:00', function () use ($result) {
        expect($result->creditExpiredAt()->format('Y-m'))->toBe('2029-02');
    });
});

test('AlterResult → 未變更欄位與未修改通知網址回傳 null', function () {
    $data = [
        'period' => [
            'Status' => 'SUCCESS',
            'Message' => '定期定額委託單修改成功！',
            'Result' => [
                'MerOrderNo' => 'Order001',
                'PeriodNo' => '20200101000000001',
                'AlterAmt' => '-',
                'PeriodType' => null,
                'PeriodPoint' => null,
                'NewNextAmt' => '-',
                'NewNextTime' => '2023-12-05',
                'PeriodTimes' => 12,
                'ExtDay' => '',
                'NotifyURL' => '-',
            ],
        ],
    ];

    $result = new AlterResult($data);

    expect($result->periodAmount())->toBeNull()
        ->and($result->newNextAmount())->toBeNull()
        ->and($result->periodType())->toBeNull()
        ->and($result->periodPoint())->toBeNull()
        ->and($result->creditExpiredAt())->toBeNull()
        ->and($result->notifyUrl())->toBeNull();
});
