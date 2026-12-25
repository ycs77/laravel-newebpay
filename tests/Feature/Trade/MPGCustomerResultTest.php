<?php

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Results\Trade\CustomerResult;

use function Pest\Laravel\partialMock;

test('MPG 金流 → 解析 ATM/超商條碼/超商代碼 取號資料', function () {
    $crypto = partialMock(Crypto::class);
    $crypto->shouldReceive('hashBySHA')
        ->with('encrypted_trade_data')
        ->andReturn('encrypted_sha_data');
    $crypto->allows('decryptByAES')->andReturn([
        'Status' => 'SUCCESS',
        'Message' => '條碼取號成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686763446',
            'PaymentType' => 'BARCODE',
            'RespondType' => 'JSON',
            'ExpireDate' => '2023-01-01',
            'ExpireTime' => '21:22:20',
            'Barcode_1' => 'TEST1',
            'Barcode_2' => 'TEST2',
            'Barcode_3' => 'TEST3',
        ],
    ]);

    $result = NewebPay::customer(Request::create('/callback', 'POST', [
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => 'encrypted_trade_data',
        'TradeSha' => 'encrypted_sha_data',
        'Version' => '2.3',
    ]));

    expect($result)->toBeInstanceOf(CustomerResult::class)
        ->and($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->message())->toBe('條碼取號成功')
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->amount())->toBe(120)
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->orderNo())->toBe('1686763446')
        ->and($result->paymentType())->toBe(PaymentType::BARCODE)
        ->and($result->expireDate()?->format('Y-m-d'))->toBe('2023-01-01')
        ->and($result->expireTime()?->format('H:i:s'))->toBe('21:22:20');
});

test('MPG 金流 → 取號回傳 TradeSha 驗證失敗或缺少時拋出 DecryptException', function (array $payload) {
    $crypto = partialMock(Crypto::class);
    $crypto->allows('hashBySHA')
        ->with('encrypted_trade_data')
        ->andReturn('expected_sha_data');

    NewebPay::customer(Request::create('/callback', 'POST', $payload));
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
