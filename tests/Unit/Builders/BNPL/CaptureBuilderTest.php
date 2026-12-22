<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\BNPL\CaptureBuilder;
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

    $crypto = mock(Crypto::class);
    $crypto->allows('setHashKey');
    $crypto->allows('setHashIv');

    $this->builder = new CaptureBuilder(mock(Factory::class), $crypto, mock(HttpTransporter::class), $config);
});

test('BNPL CaptureBuilder → 設定 AFTEE、商店訂單編號與請款金額', function () {
    $options = $this->builder
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->options();

    expect($options->toArray())->toBe([
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.1',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'AFTEE',
        ],
        'RespondType_' => 'JSON',
    ]);
});

test('BNPL CaptureBuilder → 設定 OPPAY、商店訂單編號與請款金額', function () {
    $options = $this->builder
        ->withOppay()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->options();

    expect($options->toArray())->toBe([
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.1',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'OPPAY',
        ],
        'RespondType_' => 'JSON',
    ]);
});
