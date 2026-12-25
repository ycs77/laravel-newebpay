<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Period\AlterBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Url\PrependAppUrl;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
    ];

    $this->prependAppUrl = mock(PrependAppUrl::class);
    $this->prependAppUrl->allows('handle')->andReturnUsing(fn (string $url) => 'https://example.com'.$url);

    $this->crypto = mock(Crypto::class);
    $this->crypto->allows('setHashKey');
    $this->crypto->allows('setHashIv');

    $this->builder = (new AlterBuilder(mock(Factory::class), $this->crypto, mock(HttpTransporter::class), $this->prependAppUrl, $this->config))
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->withAmount(1000);

    $this->expectedPostData = [
        'RespondType' => 'JSON',
        'Version' => '1.2',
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

test('AlterBuilder → 只修改通知網址時不送出 AlterAmt', function () {
    $options = (new AlterBuilder(mock(Factory::class), $this->crypto, mock(HttpTransporter::class), $this->prependAppUrl, $this->config))
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->withNotifyUrl('/pay/period/notify')
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.2',
            'TimeStamp' => Carbon::now()->timestamp,
            'MerOrderNo' => 'Order001',
            'PeriodNo' => '20200101000000001',
            'NotifyURL' => 'https://example.com/pay/period/notify',
        ],
    ]);
});

test('AlterBuilder → 修改信用卡到期年月與總期數', function () {
    $options = (new AlterBuilder(mock(Factory::class), $this->crypto, mock(HttpTransporter::class), $this->prependAppUrl, $this->config))
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->creditExpiredAt(2029, 8)
        ->times(12)
        ->options();

    expect($options->toArray()['PostData_'])->toBe([
        'RespondType' => 'JSON',
        'Version' => '1.2',
        'TimeStamp' => Carbon::now()->timestamp,
        'MerOrderNo' => 'Order001',
        'PeriodNo' => '20200101000000001',
        'PeriodTimes' => 12,
        'Extday' => '2908',
    ]);
});

test('AlterBuilder → 修改信用卡到期年月時須一併指定總期數', function () {
    $options = $this->builder->creditExpiredAt(2029, 8)->options();

    expect(fn () => $options->toArray())->toThrow(InvalidArgumentException::class);
});

test('AlterBuilder → 拒絕無效的授權週期', function () {
    $this->builder->weekly(0)->options()->toArray();
})->throws(InvalidArgumentException::class);

test('AlterBuilder → 拒絕無效的信用卡到期年月', function (int $year, int $month) {
    $this->builder->creditExpiredAt($year, $month);
})->with([
    '兩位數年份' => [29, 8],
    '月份小於 1' => [2029, 0],
    '月份大於 12' => [2029, 13],
])->throws(InvalidArgumentException::class);
