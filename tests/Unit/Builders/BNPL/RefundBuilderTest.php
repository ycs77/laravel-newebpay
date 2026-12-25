<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\BNPL\RefundBuilder;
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

    $this->builder = new RefundBuilder(mock(Factory::class), $crypto, mock(HttpTransporter::class), $config);
});

test('BNPL RefundBuilder → 設定 AFTEE、商店訂單編號、金額與原因', function () {
    $reason = str_repeat('退', 100);
    $options = $this->builder
        ->withAftee()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withReason($reason)
        ->options();

    expect($options->toArray())->toBe([
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.1',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'AFTEE',
            'Reason' => $reason,
        ],
        'RespondType_' => 'JSON',
    ]);
});

test('BNPL RefundBuilder → 拒絕漏填、空白或超過 100 字的退款原因', function (?string $reason) {
    $builder = $this->builder->withOppay()->withOrder('Order001')->withAmount(1050);

    if ($reason !== null) {
        $builder->withReason($reason);
    }

    $builder->options()->toArray();
})->with([null, '   ', str_repeat('退', 101)])->throws(InvalidArgumentException::class);

test('BNPL RefundBuilder → 設定 OPPAY、商店訂單編號、金額與原因', function () {
    $options = $this->builder
        ->withOppay()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withReason('消費者取消訂單')
        ->options();

    expect($options->toArray())->toBe([
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.1',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'OPPAY',
            'Reason' => '消費者取消訂單',
        ],
        'RespondType_' => 'JSON',
    ]);
});
