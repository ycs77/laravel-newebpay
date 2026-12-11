<?php

use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Enums\BarcodePayStore;
use Ycs77\NewebPay\Enums\CreditPaymentMethod;
use Ycs77\NewebPay\Enums\CryptoCurrency;
use Ycs77\NewebPay\Enums\EzPayChannel;
use Ycs77\NewebPay\Enums\LgsTradeType;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\PaymentStoreType;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Enums\TokenUseStatus;
use Ycs77\NewebPay\Results\Trade\PaymentResult;

test('PaymentResult → 解析付款結果', function () {
    $tradeData = [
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
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    expect($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->amount())->toBe(120)
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->orderNo())->toBe('1686759318')
        ->and($result->paymentType())->toBe(PaymentType::CREDIT)
        ->and($result->hasCredit())->toBeTrue()
        ->and($result->payTime()?->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00')
        ->and($result->ip())->toBe('127.0.0.1')
        ->and($result->escrowBank())->toBe('HNCB');
});

test('PaymentResult → 解析信用卡付款', function () {
    $tradeData = [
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
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $credit = $result->credit();

    expect($result->paymentType())->toBe(PaymentType::CREDIT);
    expect($result->hasCredit())->toBeTrue()
        ->and($result->hasAtm())->toBeFalse()
        ->and($result->hasStoreCode())->toBeFalse()
        ->and($result->hasStoreBarcode())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasEzPay())->toBeFalse()
        ->and($result->hasEsunWallet())->toBeFalse()
        ->and($result->hasTaiwanPay())->toBeFalse();
    expect($credit->authBank())->toBe(AuthBank::CTBC)
        ->and($credit->authBank()->label())->toBe('中國信託銀行')
        ->and($credit->respondCode())->toBe('00')
        ->and($credit->auth())->toBe('222111')
        ->and($credit->card6No())->toBe('400022')
        ->and($credit->card4No())->toBe('1111')
        ->and($credit->inst())->toBe(0)
        ->and($credit->instFirst())->toBe(0)
        ->and($credit->instEach())->toBe(0)
        ->and($credit->ECI())->toBe('')
        ->and($credit->tokenUseStatus())->toBe(TokenUseStatus::NOT_USED)
        ->and($credit->paymentMethod())->toBe(CreditPaymentMethod::CREDIT);
});

test('PaymentResult → 解析 ATM 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '取號成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => 'HNCB',
            'PaymentType' => 'VACC',
            'PayTime' => '2023-01-01 00:00:00',
            'PayBankCode' => null,
            'PayerAccount5Code' => '12345',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $atm = $result->atm();

    expect($result->paymentType())->toBe(PaymentType::VACC);
    expect($result->hasAtm())->toBeTrue();
    expect($atm->payBankCode())->toBe(null)
        ->and($atm->payerAccount5Code())->toBe('12345');
});

test('PaymentResult → 解析 WebATM 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '付款完成',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => 'HNCB',
            'PaymentType' => 'WEBATM',
            'PayTime' => '2023-01-01 00:00:00',
            'PayBankCode' => '809',
            'PayerAccount5Code' => '12345',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $atm = $result->atm();

    expect($result->paymentType())->toBe(PaymentType::WEBATM);
    expect($result->hasAtm())->toBeTrue();
    expect($atm->payBankCode())->toBe('809')
        ->and($atm->payerAccount5Code())->toBe('12345');
});

test('PaymentResult → 解析超商代碼付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '模擬付款成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => 'HNCB',
            'PaymentType' => 'CVS',
            'CodeNo' => 'TEST1234567890',
            'StoreType' => 4,
            'StoreID' => 'S9999',
            'PayTime' => '2023-01-01 00:00:00',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $storeCode = $result->storeCode();

    expect($result->paymentType())->toBe(PaymentType::CVS);
    expect($result->hasStoreCode())->toBeTrue();
    expect($storeCode->codeNo())->toBe('TEST1234567890')
        ->and($storeCode->storeType())->toBe(PaymentStoreType::HI_LIFE)
        ->and($storeCode->storeType()->label())->toBe('萊爾富')
        ->and($storeCode->storeId())->toBe('S9999');
});

test('PaymentResult → 解析超商條碼付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '模擬銷帳成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => 'HNCB',
            'PaymentType' => 'BARCODE',
            'Barcode_1' => 'TEST1',
            'Barcode_2' => 'TEST2',
            'Barcode_3' => 'TEST3',
            'RepayTimes' => 0,
            'PayStore' => 'SEVEN',
            'PayTime' => '2023-01-01 00:00:00',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $storeBarcode = $result->storeBarcode();

    expect($result->paymentType())->toBe(PaymentType::BARCODE);
    expect($result->hasStoreBarcode())->toBeTrue();
    expect($storeBarcode->barcode1())->toBe('TEST1')
        ->and($storeBarcode->barcode2())->toBe('TEST2')
        ->and($storeBarcode->barcode3())->toBe('TEST3')
        ->and($storeBarcode->repayTimes())->toBe(0)
        ->and($storeBarcode->payStore())->toBe(BarcodePayStore::SEVEN)
        ->and($storeBarcode->payStore()->label())->toBe('7-11');
});

test('PaymentResult → 解析物流付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '訂單資料建立成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => '-',
            'PaymentType' => 'CVSCOM',
            'StoreCode' => '019666',
            'StoreType' => '全家',
            'StoreName' => '全家台灣大道店',
            'TradeType' => '1',
            'StoreAddr' => '台中市中區台灣大道一段531號',
            'CVSCOMName' => 'Lucas Yang',
            'CVSCOMPhone' => '0900111222',
            'LgsType' => 'C2C',
            'LgsNo' => '-',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $lgs = $result->lgs();

    expect($result->paymentType())->toBe(PaymentType::CVSCOM);
    expect($result->hasLgs())->toBeTrue();
    expect($lgs->storeCode())->toBe('019666')
        ->and($lgs->storeType())->toBe('全家')
        ->and($lgs->storeName())->toBe('全家台灣大道店')
        ->and($lgs->storeAddr())->toBe('台中市中區台灣大道一段531號')
        ->and($lgs->tradeType())->toBe(LgsTradeType::PAY_ON_PICKUP)
        ->and($lgs->cvscomName())->toBe('Lucas Yang')
        ->and($lgs->cvscomPhone())->toBe('0900111222')
        ->and($lgs->lgsType())->toBe(LgsType::C2C)
        ->and($lgs->lgsNo())->toBe('-');
});

test('PaymentResult → 解析 ezPay 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '訂單資料建立成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => '-',
            'ChannelID' => 'ALIPAY',
            'ChannelNo' => 'NO0000000001',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'Version' => '2.0',
    ]);

    $ezPay = $result->ezPay();

    expect($ezPay->isEzPay())->toBeTrue();
    expect($result->hasEzPay())->toBeTrue();
    expect($result->hasCredit())->toBeFalse();
    expect($ezPay->channelId())->toBe(EzPayChannel::ALIPAY)
        ->and($ezPay->channelId()?->label())->toBe('支付寶')
        ->and($ezPay->channelNo())->toBe('NO0000000001');
});

test('PaymentResult → 解析玉山 Wallet 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '訂單資料建立成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => '-',
            'PaymentType' => 'ESUNWALLET',
            'PayAmt' => 120,
            'RedDisAmt' => 0,
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $esunWallet = $result->esunWallet();

    expect($result->paymentType())->toBe(PaymentType::ESUNWALLET);
    expect($result->hasEsunWallet())->toBeTrue();
    expect($esunWallet->payAmt())->toBe(120)
        ->and($esunWallet->redDisAmt())->toBe(0);
});

test('PaymentResult → 解析台灣 Pay 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '訂單資料建立成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => '-',
            'PaymentType' => 'TAIWANPAY',
            'PayAmt' => 120,
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $taiwanPay = $result->taiwanPay();

    expect($result->paymentType())->toBe(PaymentType::TAIWANPAY);
    expect($result->hasTaiwanPay())->toBeTrue();
    expect($taiwanPay->payAmt())->toBe(120);
});

test('PaymentResult → 解析 BitoPay 付款', function () {
    $tradeData = [
        'Status' => 'SUCCESS',
        'Message' => '付款成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'RespondType' => 'JSON',
            'IP' => '127.0.0.1',
            'EscrowBank' => '-',
            'PaymentType' => 'BITOPAY',
            'PayAmt' => 120,
            'CryptoCurrency' => 'USDT',
            'CryptoAmount' => '3.75',
            'CryptoRate' => '32.0',
        ],
    ];

    $result = new PaymentResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => $tradeData,
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);

    $bitoPay = $result->bitoPay();

    expect($result->paymentType())->toBe(PaymentType::BITOPAY);
    expect($result->hasBitoPay())->toBeTrue();
    expect($bitoPay->payAmt())->toBe(120);
    expect($bitoPay->cryptoCurrency())->toBe(CryptoCurrency::USDT);
    expect($bitoPay->cryptoCurrency()->label())->toBe('泰達幣');
    expect($bitoPay->cryptoAmount())->toBe('3.75');
    expect($bitoPay->cryptoRate())->toBe('32.0');
});
