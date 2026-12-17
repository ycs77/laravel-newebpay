<?php

namespace Ycs77\NewebPay\Tests\Unit\Results\Period;

use Ycs77\NewebPay\Enums\PeriodStatus;
use Ycs77\NewebPay\Results\Period\AlterStatusResult;

function makeAlterStatusResult(string $type): AlterStatusResult
{
    return new AlterStatusResult([
        'period' => [
            'Status' => 'SUCCESS',
            'Message' => '修改成功',
            'Result' => [
                'MerOrderNo' => 'Order001',
                'PeriodNo' => '20200101000000001',
                'AlterType' => $type,
                'NewNextTime' => '2020-02-01',
            ],
        ],
    ]);
}

test('AlterStatusResult → 解析修改委託狀態', function () {
    $result = makeAlterStatusResult('terminate');

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('修改成功')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('20200101000000001')
        ->and($result->periodStatus())->toBe(PeriodStatus::TERMINATE)
        ->and($result->newNextTime())->toBe('2020-02-01');
});

test('AlterStatusResult → 解析暫停委託狀態', function () {
    expect(makeAlterStatusResult('suspend')->periodStatus())->toBe(PeriodStatus::SUSPEND);
});

test('AlterStatusResult → 解析重啟委託狀態', function () {
    expect(makeAlterStatusResult('restart')->periodStatus())->toBe(PeriodStatus::RESTART);
});
