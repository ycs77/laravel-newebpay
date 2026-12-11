<?php

use Ycs77\NewebPay\Enums\AuthBank;
use Ycs77\NewebPay\Enums\BNPLCaptureStatus;
use Ycs77\NewebPay\Enums\BNPLRefundStatus;
use Ycs77\NewebPay\Enums\CaptureStatus;
use Ycs77\NewebPay\Enums\CreditPaymentMethod;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\OrderStatus;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Enums\RefundStatus;
use Ycs77\NewebPay\Enums\TradeStatus;
use Ycs77\NewebPay\Results\Trade\QueryResult;

test('QueryResult → 解析付款查詢', function () {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'TradeStatus' => '1',
            'PaymentType' => 'CREDIT',
            'CreateTime' => '2023-01-01 00:00:00',
            'PayTime' => '2023-01-01 00:00:00',
            'CheckCode' => '123456789',
            'FundTime' => '2023-01-01',
            'RespondCode' => '00',
            'Auth' => '222111',
            'ECI' => '',
            'CloseAmt' => 120,
            'CloseStatus' => 0,
            'BackBalance' => 120,
            'BackStatus' => 0,
            'RespondMsg' => '授權測試',
            'Inst' => 0,
            'InstFirst' => 0,
            'InstEach' => 0,
            'PaymentMethod' => 'CREDIT',
            'Card6No' => '400022',
            'Card4No' => '1111',
            'AuthBank' => 'CTBC',
        ],
    ];

    $result = new QueryResult($data);

    expect($result->status())->toBe('SUCCESS')
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->isFail())->toBeFalse()
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->amount())->toBe(120)
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->orderNo())->toBe('1686759318')
        ->and($result->tradeStatus())->toBe(TradeStatus::PAID)
        ->and($result->paymentType())->toBe(PaymentType::CREDIT)
        ->and($result->hasCredit())->toBeTrue()
        ->and($result->createTime()->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00')
        ->and($result->payTime()?->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00');
});

test('QueryResult → 解析信用卡付款查詢', function () {
    $data = [
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'Amt' => 120,
            'TradeNo' => '23061500000000000',
            'MerchantOrderNo' => '1686759318',
            'TradeStatus' => '1',
            'PaymentType' => 'CREDIT',
            'CreateTime' => '2023-01-01 00:00:00',
            'PayTime' => '2023-01-01 00:00:00',
            'CheckCode' => '123456789',
            'FundTime' => '2023-01-01',
            'RespondCode' => '00',
            'Auth' => '222111',
            'ECI' => '',
            'CloseAmt' => 120,
            'CloseStatus' => 0,
            'BackBalance' => 120,
            'BackStatus' => 0,
            'RespondMsg' => '授權測試',
            'Inst' => 0,
            'InstFirst' => 0,
            'InstEach' => 0,
            'PaymentMethod' => 'CREDIT',
            'Card6No' => '400022',
            'Card4No' => '1111',
            'AuthBank' => 'CTBC',
        ],
    ];

    $result = new QueryResult($data);

    $credit = $result->credit();

    expect($result->hasCredit())->toBeTrue();
    expect($credit->respondCode())->toBe('00')
        ->and($credit->auth())->toBe('222111')
        ->and($credit->ECI())->toBe('')
        ->and($credit->closeAmt())->toBe(120)
        ->and($credit->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($credit->backBalance())->toBe(120)
        ->and($credit->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($credit->respondMsg())->toBe('授權測試')
        ->and($credit->inst())->toBe(0)
        ->and($credit->instFirst())->toBe(0)
        ->and($credit->instEach())->toBe(0)
        ->and($credit->paymentMethod())->toBe(CreditPaymentMethod::CREDIT)
        ->and($credit->card6No())->toBe('400022')
        ->and($credit->card4No())->toBe('1111')
        ->and($credit->authBank())->toBe(AuthBank::CTBC)
        ->and($credit->authBank()->label())->toBe('中國信託銀行');
});

test('QueryResult → 解析 ATM 付款狀態查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::VACC->value,
            'PayInfo' => '(822)12345678901234',
            'ExpireDate' => '2023-01-02 23:59:59',
            'OrderStatus' => 0,
        ],
    ]);

    $paymentStatus = $result->paymentStatus();

    expect($result->paymentType())->toBe(PaymentType::VACC);
    expect($result->hasPaymentStatus())->toBeTrue();
    expect($paymentStatus->payInfo())->toBe('(822)12345678901234')
        ->and($paymentStatus->expireDate())->toBe('2023-01-02 23:59:59')
        ->and($paymentStatus->orderStatus())->toBe(OrderStatus::UNPAID);
});

test('QueryResult → 解析超商物流查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::CVSCOM->value,
            'StoreCode' => '019666',
            'StoreName' => '全家台灣大道店',
            'StoreType' => '全家',
            'LgsNo' => 'LGS23061500000001',
            'LgsType' => LgsType::C2C->value,
        ],
    ]);

    $lgs = $result->lgs();

    expect($result->paymentType())->toBe(PaymentType::CVSCOM);
    expect($result->hasLgs())->toBeTrue();
    expect($lgs->storeCode())->toBe('019666')
        ->and($lgs->storeName())->toBe('全家台灣大道店')
        ->and($lgs->storeType())->toBe('全家')
        ->and($lgs->lgsNo())->toBe('LGS23061500000001')
        ->and($lgs->lgsType())->toBe(LgsType::C2C);
});

test('QueryResult → 解析 LINE Pay 電子錢包查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::LINEPAY->value,
            'RespondCode' => '00',
            'CloseAmt' => 120,
            'CloseStatus' => '0',
            'BackStatus' => '0',
            'RespondMsg' => '交易成功',
            'PaymentMethod' => PaymentType::LINEPAY->value,
            'AuthBank' => 'Linepay',
        ],
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe(PaymentType::LINEPAY);
    expect($result->hasDigitalWallet())->toBeTrue();
    expect($digitalWallet->respondCode())->toBe('00')
        ->and($digitalWallet->closeAmt())->toBe(120)
        ->and($digitalWallet->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($digitalWallet->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($digitalWallet->respondMsg())->toBe('交易成功')
        ->and($digitalWallet->paymentMethod())->toBe(PaymentType::LINEPAY)
        ->and($digitalWallet->paymentMethod()->label())->toBe('LINE Pay 付款')
        ->and($digitalWallet->authBank())->toBe(AuthBank::LINEPAY)
        ->and($digitalWallet->authBank()->label())->toBe('LINE Pay');
});

test('QueryResult → 解析玉山 Wallet 電子錢包查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::ESUNWALLET->value,
            'RespondCode' => '00',
            'CloseAmt' => 120,
            'CloseStatus' => '0',
            'BackBalance' => 120,
            'BackStatus' => '0',
            'RespondMsg' => '交易成功',
            'PaymentMethod' => PaymentType::ESUNWALLET->value,
            'AuthBank' => 'Esun',
        ],
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe(PaymentType::ESUNWALLET);
    expect($result->hasDigitalWallet())->toBeTrue();
    expect($digitalWallet->respondCode())->toBe('00')
        ->and($digitalWallet->closeAmt())->toBe(120)
        ->and($digitalWallet->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($digitalWallet->backBalance())->toBe(120)
        ->and($digitalWallet->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($digitalWallet->respondMsg())->toBe('交易成功')
        ->and($digitalWallet->paymentMethod())->toBe(PaymentType::ESUNWALLET)
        ->and($digitalWallet->paymentMethod()->label())->toBe('玉山 Wallet')
        ->and($digitalWallet->authBank())->toBe(AuthBank::ESUN)
        ->and($digitalWallet->authBank()->label())->toBe('玉山銀行');
});

test('QueryResult → 解析台灣 Pay 電子錢包查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::TAIWANPAY->value,
            'RespondCode' => '00',
            'CloseAmt' => 120,
            'CloseStatus' => '0',
            'BackBalance' => 120,
            'BackStatus' => '0',
            'RespondMsg' => '交易成功',
            'PaymentMethod' => PaymentType::TAIWANPAY->value,
            'AuthBank' => 'Esun',
        ],
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe(PaymentType::TAIWANPAY);
    expect($result->hasDigitalWallet())->toBeTrue();
    expect($digitalWallet->respondCode())->toBe('00')
        ->and($digitalWallet->closeAmt())->toBe(120)
        ->and($digitalWallet->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($digitalWallet->backBalance())->toBe(120)
        ->and($digitalWallet->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($digitalWallet->respondMsg())->toBe('交易成功')
        ->and($digitalWallet->paymentMethod())->toBe(PaymentType::TAIWANPAY)
        ->and($digitalWallet->paymentMethod()->label())->toBe('台灣 Pay')
        ->and($digitalWallet->authBank())->toBe(AuthBank::ESUN)
        ->and($digitalWallet->authBank()->label())->toBe('玉山銀行');
});

test('QueryResult → 解析 AFTEE 先買後付查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::AFTEE->value,
            'RespondCode' => '00',
            'RespondMsg' => '交易成功',
            'CloseAmt' => 120,
            'CloseStatus' => '0',
            'BackBalance' => 120,
            'BackStatus' => '0',
            'Inst' => 0,
            'PaymentMethod' => PaymentType::AFTEE->value,
        ],
    ]);

    $bnpl = $result->BNPL();

    expect($result->paymentType())->toBe(PaymentType::AFTEE);
    expect($result->hasBNPL())->toBeTrue();
    expect($bnpl->respondCode())->toBe('00')
        ->and($bnpl->respondMsg())->toBe('交易成功')
        ->and($bnpl->closeAmt())->toBe(120)
        ->and($bnpl->closeStatus())->toBe(BNPLCaptureStatus::NOT_CAPTURED)
        ->and($bnpl->backBalance())->toBe(120)
        ->and($bnpl->backStatus())->toBe(BNPLRefundStatus::NOT_REFUNDED)
        ->and($bnpl->inst())->toBe(0)
        ->and($bnpl->paymentMethod())->toBe(PaymentType::AFTEE)
        ->and($bnpl->paymentMethod()->label())->toBe('AFTEE 先享後付');
});

test('QueryResult → 解析大哥付你分期查詢', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::OPPAY->value,
            'RespondCode' => null,
            'RespondMsg' => '交易成功',
            'CloseAmt' => null,
            'CloseStatus' => '2',
            'BackBalance' => 80,
            'BackStatus' => '3',
            'Inst' => 3,
            'PaymentMethod' => PaymentType::OPPAY->value,
        ],
    ]);

    $bnpl = $result->BNPL();

    expect($result->paymentType())->toBe(PaymentType::OPPAY);
    expect($result->hasBNPL())->toBeTrue();
    expect($bnpl->respondCode())->toBeNull()
        ->and($bnpl->closeAmt())->toBeNull()
        ->and($bnpl->closeStatus())->toBe(BNPLCaptureStatus::COMPLETED)
        ->and($bnpl->backBalance())->toBe(80)
        ->and($bnpl->backStatus())->toBe(BNPLRefundStatus::COMPLETED)
        ->and($bnpl->inst())->toBe(3)
        ->and($bnpl->paymentMethod())->toBe(PaymentType::OPPAY)
        ->and($bnpl->paymentMethod()->label())->toBe('大哥付你分期');
});

test('QueryResult → 判斷信用卡付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::CREDIT->value,
        ],
    ]);

    expect($result->hasCredit())->toBeTrue()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 ATM 付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::VACC->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 WebATM 付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::WEBATM->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷超商條碼付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::BARCODE->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷超商代碼付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::CVS->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 LINE Pay 付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::LINEPAY->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷玉山 Wallet 付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::ESUNWALLET->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷台灣 Pay 付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::TAIWANPAY->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷超商物流付款詳細資訊', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'PaymentType' => PaymentType::CVSCOM->value,
        ],
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeTrue()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 缺少付款方式時不符合任何詳細資訊類型', function () {
    $result = new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
    ]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});
