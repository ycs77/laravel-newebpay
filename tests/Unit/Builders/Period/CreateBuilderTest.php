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

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
        'lang' => LangType::ZH_TW,
    ];

    $withSessionIdKey = mock(WithSessionIdKey::class);
    $withSessionIdKey->allows('handle')->andReturnArg(0);

    $prependAppUrl = mock(PrependAppUrl::class);
    $prependAppUrl->allows('handle')->andReturnArg(0);

    $this->builder = (new CreateBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $withSessionIdKey, $prependAppUrl, $config))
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

test('CreateBuilder → 每隔 40 天授權', function () {
    $options = $this->builder
        ->everyFewDays(40)
        ->times(3)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '40',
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

test('CreateBuilder → 啟用銀聯卡', function () {
    $options = $this->builder
        ->everyFewDays(2)
        ->times(3)
        ->enableUnionPay()
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 2,
            'UNIONPAY' => 1,
        ],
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
        ->everyFewDays(2)
        ->times(3)
        ->startWithoutAuth()
        ->firstChargeAt(2023, 3, 1)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            ...$this->expectedPostData,
            'PeriodType' => 'D',
            'PeriodPoint' => '2',
            'PeriodTimes' => 3,
            'PeriodStartType' => 3,
            'PeriodFirstdate' => '2023/03/01',
        ],
    ]);
});
