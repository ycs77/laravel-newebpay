<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Period\AlterBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
    ];

    $this->builder = (new AlterBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $config))
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->withAmount(1000);

    $this->expectedPostData = [
        'RespondType' => 'JSON',
        'Version' => '1.1',
        'TimeStamp' => Carbon::now()->timestamp,
        'MerOrderNo' => 'Order001',
        'PeriodNo' => '20200101000000001',
        'AlterAmt' => 1000,
    ];
});

test('AlterBuilder → 修改委託金額並改為每隔 3 天授權', function () {
    $options = $this->builder
        ->everyFewDays(3)
        ->times(10)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '3',
            'PeriodTimes' => 10,
        ],
    ]);
});

test('AlterBuilder → 改為每週五授權', function () {
    $options = $this->builder
        ->weekly(5)
        ->times(5)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'W',
            'PeriodPoint' => '5',
            'PeriodTimes' => 5,
        ],
    ]);
});

test('AlterBuilder → 改為每月 15 日授權', function () {
    $options = $this->builder
        ->monthly(15)
        ->times(12)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'M',
            'PeriodPoint' => '15',
            'PeriodTimes' => 12,
        ],
    ]);
});

test('AlterBuilder → 改為每年 6 月 15 日授權', function () {
    $options = $this->builder
        ->yearly(6, 15)
        ->times(3)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'Y',
            'PeriodPoint' => '0615',
            'PeriodTimes' => 3,
        ],
    ]);
});
