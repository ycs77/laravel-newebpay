<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Period\AlterStatusBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PeriodStatus;
use Ycs77\NewebPay\Factory;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
    ];

    $this->builder = (new AlterStatusBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $config))
        ->withOrder('Order001')
        ->withPeriod('20200101000000001');
});

test('AlterStatusBuilder → 以商店訂單編號與委託單號指定要終止的委託', function () {
    $options = $this->builder
        ->withStatus(PeriodStatus::TERMINATE)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.0',
            'TimeStamp' => Carbon::now()->timestamp,
            'MerOrderNo' => 'Order001',
            'PeriodNo' => '20200101000000001',
            'AlterType' => 'terminate',
        ],
    ]);
});

test('AlterStatusBuilder → 暫停委託', function () {
    $options = $this->builder
        ->withStatus(PeriodStatus::SUSPEND)
        ->options();

    expect($options->toArray()['PostData_']['AlterType'])->toBe('suspend');
});

test('AlterStatusBuilder → 重啟委託', function () {
    $options = $this->builder
        ->withStatus(PeriodStatus::RESTART)
        ->options();

    expect($options->toArray()['PostData_']['AlterType'])->toBe('restart');
});

test('AlterStatusBuilder → 終止委託', function () {
    $options = $this->builder
        ->withStatus(PeriodStatus::TERMINATE)
        ->options();

    expect($options->toArray()['PostData_']['AlterType'])->toBe('terminate');
});
