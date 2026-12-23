<?php

namespace Ycs77\NewebPay\Tests\Unit\Results\Period;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\PeriodStatus;
use Ycs77\NewebPay\Results\Period\AlterStatusResult;

test('AlterStatusResult → 解析修改委託狀態', function () {
    $result = new AlterStatusResult([
        'period' => [
            'Status' => 'SUCCESS',
            'Message' => '修改成功',
            'Result' => [
                'MerOrderNo' => 'Order001',
                'PeriodNo' => '20200101000000001',
                'AlterType' => 'terminate',
                'NewNextTime' => '2020-02-01',
            ],
        ],
    ]);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('修改成功')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('20200101000000001')
        ->and($result->periodStatus())->toBe(PeriodStatus::TERMINATE)
        ->and($result->newNextTime())->toBeInstanceOf(Carbon::class)
        ->and($result->newNextTime()->format('Y-m-d H:i:s'))->toBe('2020-02-01 00:00:00');
});
