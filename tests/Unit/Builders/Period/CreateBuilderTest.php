<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Period\CreateBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Enums\PeriodStartType;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Url\PrependAppUrl;
use Ycs77\NewebPay\Url\WithSessionIdKey;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
        'lang' => LangType::ZH_TW,
    ];

    $this->withSessionIdKey = mock(WithSessionIdKey::class);
    $this->withSessionIdKey->allows('handle')->andReturnArg(0);

    $this->prependAppUrl = mock(PrependAppUrl::class);
    $this->prependAppUrl->allows('handle')->andReturnArg(0);

    $this->crypto = mock(Crypto::class);
    $this->crypto->allows('setHashKey');
    $this->crypto->allows('setHashIv');

    $this->builder = (new CreateBuilder(mock(Factory::class), $this->crypto, mock(HttpTransporter::class), $this->withSessionIdKey, $this->prependAppUrl, $this->config))
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withItemDescription('測試商品')
        ->withEmail('customer@example.com');

    $this->expectedPostData = [
        'RespondType' => 'JSON',
        'Version' => '1.5',
        'TimeStamp' => Carbon::now()->timestamp,
        'MerOrderNo' => 'Order001',
        'ProdDesc' => '測試商品',
        'PeriodAmt' => 1050,
        'PayerEmail' => 'customer@example.com',
    ];
});

test('CreateBuilder → 每隔 2 天授權一次，共 3 次', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 2,
        ],
    ]);
});

test('CreateBuilder → 每週日授權', function () {
    $options = $this->builder
        ->weekly(7)
        ->times(1)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'W',
            'PeriodPoint' => '7',
            'PeriodTimes' => 1,
            'PeriodStartType' => 2,
        ],
    ]);
});

test('CreateBuilder → 每月 20 日授權', function () {
    $options = $this->builder
        ->monthly(20)
        ->times(1)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'M',
            'PeriodPoint' => '20',
            'PeriodTimes' => 1,
            'PeriodStartType' => 2,
        ],
    ]);
});

test('CreateBuilder → 每年 3 月 4 日授權', function () {
    $options = $this->builder
        ->yearly(3, 4)
        ->times(1)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'Y',
            'PeriodPoint' => '0304',
            'PeriodTimes' => 1,
            'PeriodStartType' => 2,
        ],
    ]);
});

test('CreateBuilder → 每月 4 日授權，共 6 次', function () {
    $options = $this->builder
        ->monthly(4)
        ->times(6)
        ->options();

    expect($options->toArray()['PostData_'])->toMatchArray([
        'PeriodType' => 'M',
        'PeriodPoint' => '04',
        'PeriodTimes' => 6,
    ]);
});

test('CreateBuilder → 指定建立委託時先授權 10 元', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->startWith(PeriodStartType::TEN_DOLLARS_NOW)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 1,
        ],
    ]);
});

test('CreateBuilder → 立即執行十元授權', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->startWithTenDollarAuth()
        ->options();

    expect($options->toArray()['PostData_']['PeriodStartType'])->toBe(1);
});

test('CreateBuilder → 立即執行委託金額授權', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->startWithImmediateAuth()
        ->options();

    expect($options->toArray()['PostData_']['PeriodStartType'])->toBe(2);
});

test('CreateBuilder → 禁止修改付款人信箱並隱藏付款與訂單資訊', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->disableEmailModify()
        ->disablePaymentInfo()
        ->disableOrderInfo()
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 2,
            'EmailModify' => 0,
            'PaymentInfo' => 'N',
            'OrderInfo' => 'N',
        ],
    ]);
});

test('CreateBuilder → 付款頁可切換為英文', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->withLang(LangType::EN)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.5',
            'TimeStamp' => Carbon::now()->timestamp,
            'LangType' => 'en',
            'MerOrderNo' => 'Order001',
            'ProdDesc' => '測試商品',
            'PeriodAmt' => 1050,
            'PayerEmail' => 'customer@example.com',
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 2,
        ],
    ]);
});

test('CreateBuilder → 無限期授權', function () {
    $options = $this->builder
        ->monthly(5)
        ->unlimitedTimes()
        ->options();

    expect($options->toArray()['PostData_'])->toMatchArray([
        'PeriodType' => 'M',
        'PeriodPoint' => '05',
        'PeriodTimes' => 'NE',
    ]);
});

test('CreateBuilder → 設定委託備註', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->memo('這是委託備註')
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 2,
            'PeriodMemo' => '這是委託備註',
        ],
    ]);
});

test('CreateBuilder → 建立委託時不授權，改在指定日期首次扣款', function () {
    $options = $this->builder
        ->firstChargeAt(2028, 2, 29)
        ->everyFewDays(999)
        ->times(99)
        ->startWithoutAuth()
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '999',
            'PeriodTimes' => 99,
            'PeriodStartType' => 3,
            'PeriodFirstdate' => '2028/02/29',
        ],
    ]);
});

test('CreateBuilder → 拒絕不支援的首期授權日設定', function (string $period, PeriodStartType $start, int $year) {
    $this->builder
        ->{$period}(2)
        ->times(3)
        ->startWith($start)
        ->firstChargeAt($year, 2, 29)
        ->options()->toArray();
})->with([
    '非閏年' => ['everyFewDays', PeriodStartType::NO_AUTHORIZE, 2027],
    '非固定天期制' => ['monthly', PeriodStartType::NO_AUTHORIZE, 2028],
    '建立委託時授權' => ['everyFewDays', PeriodStartType::AUTHORIZE_NOW, 2028],
])->throws(InvalidArgumentException::class);

test('CreateBuilder → 全站預設日文時改用藍新預設繁體中文', function () {
    $options = (new CreateBuilder(
        mock(Factory::class),
        $this->crypto,
        mock(HttpTransporter::class),
        $this->withSessionIdKey,
        $this->prependAppUrl,
        [...$this->config, 'lang' => LangType::JP],
    ))
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withItemDescription('測試商品')
        ->withEmail('customer@example.com')
        ->monthly(1)
        ->times(1)
        ->options();

    expect($options->toArray()['PostData_'])->not->toHaveKey('LangType');
});

test('CreateBuilder → 拒絕日文付款頁', function () {
    $this->builder->monthly(1)->times(1)->withLang(LangType::JP)->options()->toArray();
})->throws(InvalidArgumentException::class);

test('CreateBuilder → 拒絕無效的週期與期數', function (string $method, array $arguments) {
    $this->builder->monthly(1)->times(1)->{$method}(...$arguments)->options()->toArray();
})->with([
    '固定天期少於 2 天' => ['everyFewDays', [1]],
    '固定天期超過 999 天' => ['everyFewDays', [1000]],
    '每週第 0 天' => ['weekly', [0]],
    '每週超過第 7 天' => ['weekly', [8]],
    '每月第 0 天' => ['monthly', [0]],
    '每月超過第 31 天' => ['monthly', [32]],
    '不存在的月份' => ['yearly', [13, 1]],
    '不存在的月日' => ['yearly', [4, 31]],
    '期數小於 1' => ['times', [0]],
    '期數大於 99' => ['times', [100]],
])->throws(InvalidArgumentException::class);
