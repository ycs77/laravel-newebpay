<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\CreditCard\CaptureBuilder;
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

    $this->builder = new CaptureBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $config);
});

test('CaptureBuilder → 可用商店訂單編號請款', function () {
    $options = $this->builder
        ->withOrder('Order001')
        ->withAmount(1050)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.1',
            'Amt' => 1050,
            'MerchantOrderNo' => 'Order001',
            'TimeStamp' => Carbon::now()->timestamp,
            'IndexType' => 1,
            'TradeNo' => '',
            'CloseType' => 1,
        ],
    ]);
});

test('CaptureBuilder → 可用藍新金流交易序號請款', function () {
    $options = $this->builder
        ->withTrade('23061500000000000')
        ->withAmount(1050)
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.1',
            'Amt' => 1050,
            'MerchantOrderNo' => '',
            'TimeStamp' => Carbon::now()->timestamp,
            'IndexType' => 2,
            'TradeNo' => '23061500000000000',
            'CloseType' => 1,
        ],
    ]);
});

test('CaptureBuilder → 取消請款', function () {
    $options = $this->builder
        ->withOrder('Order001')
        ->withAmount(1050)
        ->reverse()
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.1',
            'Amt' => 1050,
            'MerchantOrderNo' => 'Order001',
            'TimeStamp' => Carbon::now()->timestamp,
            'IndexType' => 1,
            'TradeNo' => '',
            'CloseType' => 1,
            'Cancel' => 1,
        ],
    ]);
});

test('CaptureBuilder → 商店訂單編號與藍新金流交易序號只能擇一', function () {
    $this->builder
        ->withOrder('Order001')
        ->withTrade('23061500000000000');
})->throws(InvalidArgumentException::class, '商店訂單編號與藍新金流交易序號只能擇一填入');
