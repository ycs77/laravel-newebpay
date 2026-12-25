<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Results\Period\NotifyResult;

test('NotifyResult → 授權失敗時區分缺值與零', function () {
    $result = new NotifyResult(['Period' => [
        'Status' => 'PER10001',
        'Result' => ['AuthDate' => '2026-12-01 00:00:00', 'AuthAmt' => 0, 'NextAuthDate' => '', 'AuthCode' => ''],
    ]]);

    expect($result->orderNo())->toBeNull()
        ->and($result->periodOrderNo())->toBeNull()
        ->and($result->alreadyTimes())->toBeNull()
        ->and($result->respondCode())->toBeNull()
        ->and($result->authAmount())->toBe(0)
        ->and($result->nextAuthDate())->toBeNull()
        ->and($result->authCode())->toBeNull();
});

test('NotifyResult → 解析每期授權通知', function () {
    $data = [
        'Period' => [
            'Status' => 'SUCCESS',
            'Message' => '授權成功',
            'Result' => [
                'RespondCode' => '00',
                'MerchantID' => 'TestMerchantID1234',
                'MerchantOrderNo' => 'Order001',
                'OrderNo' => 'Order001_1',
                'TradeNo' => '20200101000000001',
                'AuthDate' => '2020-01-01 00:00:00',
                'TotalTimes' => '6',
                'AlreadyTimes' => '1',
                'AuthAmt' => 1050,
                'AuthCode' => '123456',
                'EscrowBank' => 'HNCB',
                'AuthBank' => 'CTBC',
                'NextAuthDate' => '2020-02-01',
                'PeriodNo' => '20200101000000001',
            ],
        ],
    ];

    $result = new NotifyResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodOrderNo())->toBe('Order001_1')
        ->and($result->respondCode())->toBe('00')
        ->and($result->tradeNo())->toBe('20200101000000001')
        ->and($result->authDate())->toBeInstanceOf(Carbon::class)
        ->and($result->authDate()->format('Y-m-d H:i:s'))->toBe('2020-01-01 00:00:00')
        ->and($result->totalTimes())->toBe(6)
        ->and($result->alreadyTimes())->toBe(1)
        ->and($result->authAmount())->toBe(1050)
        ->and($result->authCode())->toBe('123456')
        ->and($result->escrowBank())->toBe('HNCB')
        ->and($result->authBank())->toBe(AuthBank::CTBC)
        ->and($result->nextAuthDate())->toBeInstanceOf(Carbon::class)
        ->and($result->nextAuthDate()->format('Y-m-d H:i:s'))->toBe('2020-02-01 00:00:00')
        ->and($result->periodNo())->toBe('20200101000000001');
});
