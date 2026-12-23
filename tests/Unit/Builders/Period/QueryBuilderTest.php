<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Period\QueryBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Factory;

test('QueryBuilder → 產生委託單查詢請求參數', function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
    ];

    $options = (new QueryBuilder(mock(Factory::class), new Crypto, mock(HttpTransporter::class), $config))
        ->withOrder('Order001')
        ->withPeriod('P231115153213aMDNWZ')
        ->options();

    expect($options->toArray())->toBe([
        'MerchantID_' => 'TestMerchantID1234',
        'PostData_' => [
            'RespondType' => 'JSON',
            'Version' => '1.0',
            'TimeStamp' => Carbon::now()->timestamp,
            'MerOrderNo' => 'Order001',
            'PeriodNo' => 'P231115153213aMDNWZ',
        ],
    ]);
});
