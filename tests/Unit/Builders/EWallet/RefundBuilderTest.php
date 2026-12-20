<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\EWallet\RefundBuilder;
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

    $this->builder = new RefundBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $config);
});

test('RefundBuilder → 設定 TWQR、商店訂單編號與退款金額', function () {
    $options = $this->builder
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(100)
        ->options();

    expect($options->toArray())->toBe([
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.0',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amount' => 100,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'TWQR',
        ],
        'RespondType_' => 'JSON',
    ]);
});
