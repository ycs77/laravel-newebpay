<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Trade\QueryBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;

test('QueryBuilder → 以商店訂單編號與金額查詢交易', function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
    ];

    $crypto = mock(Crypto::class);
    $crypto->allows('setHashKey');
    $crypto->allows('setHashIv');

    $options = (new QueryBuilder(mock(Factory::class), $crypto, mock(HttpTransporter::class), $config))
        ->withOrder('Order001')
        ->withAmount(1050)
        ->options();

    Carbon::setTestNow('2025-01-01 00:10:00');

    $expectedOptionsData = [
        'MerchantID' => 'TestMerchantID1234',
        'Version' => '1.3',
        'RespondType' => 'JSON',
        'CheckValue' => [
            'MerchantID' => 'TestMerchantID1234',
            'MerchantOrderNo' => 'Order001',
            'Amt' => 1050,
        ],
        'TimeStamp' => Carbon::now()->timestamp,
        'MerchantOrderNo' => 'Order001',
        'Amt' => 1050,
    ];

    expect($options->toArray())->toBe($expectedOptionsData);
});
