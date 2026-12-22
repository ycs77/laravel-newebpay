<?php

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Results\Trade\PaymentResult;

use function Pest\Laravel\partialMock;

test('MPG 金流 → 解析金流回傳資料', function () {
    $crypto = partialMock(Crypto::class);
    $crypto->shouldReceive('hashBySHA')
        ->with('encrypted_trade_data')
        ->andReturn('encrypted_sha_data');
    $crypto->allows('decryptByAES')->andReturn([
        'Status' => 'SUCCESS',
        'Message' => '授權成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => 'HNCB',
            'ItemDesc' => '我的商品',
            'PaymentType' => 'CREDIT',
            'PayTime' => '2023-01-01 00:00:00',
            'RespondCode' => '00',
            'Auth' => '222111',
            'Card6No' => '400022',
            'Card4No' => '1111',
            'Exp' => '6405',
            'TokenUseStatus' => 0,
            'InstFirst' => 0,
            'InstEach' => 0,
            'Inst' => 0,
            'ECI' => '',
            'PaymentMethod' => 'CREDIT',
            'AuthBank' => 'CTBC',
        ],
    ]);

    $result = NewebPay::result(Request::create('/callback', 'POST', [
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => 'encrypted_sha_data',
        'Version' => '2.3',
    ]));

    expect($result)->toBeInstanceOf(PaymentResult::class)
        ->and($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('授權成功')
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->amount())->toBe(120)
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->orderNo())->toBe('1686759318')
        ->and($result->paymentType())->toBe(PaymentType::CREDIT)
        ->and($result->payTime()?->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00')
        ->and($result->ip())->toBe('127.0.0.1')
        ->and($result->escrowBank())->toBe('HNCB');
});

test('MPG 金流 → TradeSha 驗證失敗或缺少時拋出 DecryptException', function (array $payload) {
    $crypto = partialMock(Crypto::class);
    $crypto->allows('hashBySHA')
        ->with('encrypted_trade_data')
        ->andReturn('expected_sha_data');

    NewebPay::result(Request::create('/callback', 'POST', $payload));
})->with([
    'TradeSha 錯誤' => [[
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => 'invalid_sha_data',
        'Version' => '2.3',
    ]],
    'TradeSha 空字串' => [[
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => '',
        'Version' => '2.3',
    ]],
    '缺少 TradeSha' => [[
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'Version' => '2.3',
    ]],
    'TradeInfo 為陣列' => [[
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => ['encrypted_trade_data'],
        'TradeSha' => 'expected_sha_data',
        'Version' => '2.3',
    ]],
    'TradeSha 為陣列' => [[
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => ['expected_sha_data'],
        'Version' => '2.3',
    ]],
])->throws(DecryptException::class, '雜湊驗證錯誤');

test('MPG 金流 → 內外層交易狀態不一致或內層缺少 Status 時以解密後的 TradeInfo.Status 為準', function (array $decryptedTradeInfo, string $expectedStatus) {
    $crypto = partialMock(Crypto::class);
    $crypto->shouldReceive('hashBySHA')
        ->with('encrypted_trade_data')
        ->andReturn('encrypted_sha_data');
    $crypto->allows('decryptByAES')->andReturn($decryptedTradeInfo);

    $result = NewebPay::result(Request::create('/callback', 'POST', [
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => 'encrypted_sha_data',
        'Version' => '2.3',
    ]));

    expect($result->status())->toBe($expectedStatus)
        ->and($result->toArray()['Status'])->toBe($expectedStatus)
        ->and($result->isSuccess())->toBeFalse()
        ->and($result->isFail())->toBeTrue();
})->with([
    '外層成功、內層失敗' => [
        ['Status' => 'MPG03009', 'Message' => '交易失敗', 'Result' => []],
        'MPG03009',
    ],
    '內層缺少 Status' => [
        ['Message' => '狀態缺失', 'Result' => []],
        '',
    ],
]);
