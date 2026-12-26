<?php

namespace Ycs77\NewebPay\Tests\Unit\Results\Trade;

use Carbon\Carbon;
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

function makeQueryResult(array $fields): QueryResult
{
    return new QueryResult([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => $fields,
    ]);
}

function makeCreditQueryResult(): QueryResult
{
    return makeQueryResult([
        'MerchantID' => 'TestMerchantID1234',
        'Amt' => 120,
        'TradeNo' => '23061500000000000',
        'MerchantOrderNo' => '1686759318',
        'TradeStatus' => '1',
        'PaymentType' => 'CREDIT',
        'CreateTime' => '2023-01-01 00:00:00',
        'PayTime' => '2023-01-01 00:00:00',
        'CheckCode' => '123456789',
        'FundTime' => '2023-01-03',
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
        'AuthBank' => 'KGI',
    ]);
}

function makeWalletQueryResult(PaymentType $type, array $fields): QueryResult
{
    return makeQueryResult([
        'PaymentType' => $type->value,
        'RespondCode' => '00',
        'CloseAmt' => 120,
        'CloseStatus' => '0',
        'BackStatus' => '0',
        'RespondMsg' => '交易成功',
        'PaymentMethod' => $type->value,
        ...$fields,
    ]);
}

test('QueryResult → 解析付款查詢', function () {
    Carbon::setTestNow('2025-01-01 15:30:45');

    $result = makeCreditQueryResult();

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
        ->and($result->payTime()?->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00')
        ->and($result->fundTime()?->format('Y-m-d H:i:s'))->toBe('2023-01-03 00:00:00');
});

test('QueryResult → 解析信用卡付款查詢', function () {
    $result = makeCreditQueryResult();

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
        ->and($credit->authBank())->toBe(AuthBank::KGI)
        ->and($credit->authBank()->label())->toBe('凱基銀行');
});

test('QueryResult → 解析 ATM 付款狀態查詢', function () {
    $result = makeQueryResult([
        'PaymentType' => PaymentType::VACC->value,
        'PayInfo' => '(822)12345678901234',
        'ExpireDate' => '2023-01-02 23:59:59',
        'OrderStatus' => 0,
    ]);

    $paymentStatus = $result->paymentStatus();

    expect($result->paymentType())->toBe(PaymentType::VACC);
    expect($result->hasPaymentStatus())->toBeTrue();
    expect($paymentStatus->payInfo())->toBe('(822)12345678901234')
        ->and($paymentStatus->expireDate()->format('Y-m-d H:i:s'))->toBe('2023-01-02 23:59:59')
        ->and($paymentStatus->sourceBankId())->toBeNull()
        ->and($paymentStatus->sourceAccountNo())->toBeNull()
        ->and($paymentStatus->orderStatus())->toBe(OrderStatus::UNPAID);
});

test('QueryResult → 解析智慧 ATM 2.0 指定轉帳來源查詢', function () {
    $result = makeQueryResult([
        'PaymentType' => PaymentType::VACC->value,
        'PayInfo' => '(809)12345678901234',
        'ExpireDate' => '2023-01-02 23:59:59',
        'SourceBankId' => '004',
        'SourceAccountNo' => '012345678901',
        'OrderStatus' => 0,
    ]);

    $paymentStatus = $result->paymentStatus();

    expect($paymentStatus->sourceBankId())->toBe('004')
        ->and($paymentStatus->sourceAccountNo())->toBe('012345678901');
});

test('QueryResult → 解析超商物流查詢', function () {
    $result = makeQueryResult([
        'PaymentType' => PaymentType::CVSCOM->value,
        'StoreCode' => '019666',
        'StoreName' => '全家台灣大道店',
        'StoreType' => '全家',
        'LgsNo' => 'LGS23061500000001',
        'LgsType' => LgsType::C2C->value,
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
    $result = makeWalletQueryResult(PaymentType::LINEPAY, [
        'AuthBank' => 'Linepay',
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe(PaymentType::LINEPAY);
    expect($result->hasDigitalWallet())->toBeTrue();
    expect($digitalWallet->respondCode())->toBe('00')
        ->and($digitalWallet->closeAmt())->toBe(120)
        ->and($digitalWallet->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($digitalWallet->backBalance())->toBeNull()
        ->and($digitalWallet->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($digitalWallet->respondMsg())->toBe('交易成功')
        ->and($digitalWallet->paymentMethod())->toBe(PaymentType::LINEPAY)
        ->and($digitalWallet->paymentMethod()->label())->toBe('LINE Pay 付款')
        ->and($digitalWallet->authBank())->toBe(AuthBank::LINEPAY)
        ->and($digitalWallet->authBank()->label())->toBe('LINE Pay');
});

test('QueryResult → 解析玉山 Wallet 電子錢包查詢', function () {
    $result = makeWalletQueryResult(PaymentType::ESUNWALLET, [
        'BackBalance' => 120,
        'AuthBank' => 'Esun',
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
    $result = makeWalletQueryResult(PaymentType::TAIWANPAY, [
        'BackBalance' => 120,
        'AuthBank' => 'Esun',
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

test('QueryResult → 解析 TWQR 電子錢包查詢', function () {
    $result = makeWalletQueryResult(PaymentType::TWQR, [
        'BackBalance' => 120,
        'AuthBank' => 'EZPAY',
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe(PaymentType::TWQR);
    expect($result->hasDigitalWallet())->toBeTrue();
    expect($digitalWallet->respondCode())->toBe('00')
        ->and($digitalWallet->closeAmt())->toBe(120)
        ->and($digitalWallet->closeStatus())->toBe(CaptureStatus::NOT_CAPTURED)
        ->and($digitalWallet->backBalance())->toBe(120)
        ->and($digitalWallet->backStatus())->toBe(RefundStatus::NOT_REFUNDED)
        ->and($digitalWallet->respondMsg())->toBe('交易成功')
        ->and($digitalWallet->paymentMethod())->toBe(PaymentType::TWQR)
        ->and($digitalWallet->paymentMethod()->label())->toBe('TWQR')
        ->and($digitalWallet->authBank())->toBe(AuthBank::EZPAY)
        ->and($digitalWallet->authBank()->label())->toBe('簡單行動支付');
});

test('QueryResult → 解析支付寶與微信支付電子錢包查詢', function (PaymentType $paymentType, string $paymentMethod) {
    $result = makeWalletQueryResult($paymentType, [
        'PaymentMethod' => $paymentMethod,
        'BackBalance' => 120,
        'AuthBank' => 'EZPAY',
    ]);

    $digitalWallet = $result->digitalWallet();

    expect($result->paymentType())->toBe($paymentType)
        ->and($result->hasDigitalWallet())->toBeTrue()
        ->and($digitalWallet->paymentMethod())->toBe($paymentType)
        ->and($digitalWallet->backBalance())->toBe(120)
        ->and($digitalWallet->authBank())->toBe(AuthBank::EZPAY);
})->with([
    '支付寶' => [PaymentType::EZPALIPAY, 'EZALIPAY'],
    '微信支付' => [PaymentType::EZPWECHAT, 'EZWECHAT'],
]);

test('QueryResult → 解析 BitoPro 付款查詢', function () {
    $result = makeQueryResult(['PaymentType' => 'BITOPRO']);

    expect($result->paymentType())->toBe(PaymentType::BITOPRO)
        ->and($result->paymentType()->label())->toBe('BitoPro')
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 解析 AFTEE 先買後付查詢', function () {
    $result = makeQueryResult([
        'PaymentType' => PaymentType::AFTEE->value,
        'RespondCode' => '00',
        'RespondMsg' => '交易成功',
        'CloseAmt' => 120,
        'CloseStatus' => '0',
        'BackBalance' => 120,
        'BackStatus' => '0',
        'Inst' => 0,
        'PaymentMethod' => PaymentType::AFTEE->value,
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
    $result = makeQueryResult([
        'PaymentType' => PaymentType::OPPAY->value,
        'RespondCode' => null,
        'RespondMsg' => '交易成功',
        'CloseAmt' => null,
        'CloseStatus' => '2',
        'BackBalance' => 80,
        'BackStatus' => '3',
        'Inst' => 3,
        'PaymentMethod' => PaymentType::OPPAY->value,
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

test('QueryResult → 區分 BNPL 請款前取消、部分退款與全額退款', function (
    PaymentType $paymentType,
    array $fields,
    TradeStatus $tradeStatus,
    BNPLCaptureStatus $closeStatus,
    BNPLRefundStatus $backStatus,
    int $balance,
) {
    $result = makeQueryResult([
        'PaymentType' => $paymentType->value,
        'PaymentMethod' => $paymentType->value,
        'Amt' => 1050,
        'Inst' => 0,
        ...$fields,
    ]);

    $bnpl = $result->BNPL();

    expect($result->tradeStatus())->toBe($tradeStatus)
        ->and($bnpl->closeStatus())->toBe($closeStatus)
        ->and($bnpl->backStatus())->toBe($backStatus)
        ->and($bnpl->backBalance())->toBe($balance)
        ->and($bnpl->inst())->toBe(0);
})->with([PaymentType::AFTEE, PaymentType::OPPAY])->with([
    '請款前取消' => [
        ['TradeStatus' => '3', 'CloseStatus' => '0', 'BackStatus' => 0, 'BackBalance' => 0],
        TradeStatus::CANCELED, BNPLCaptureStatus::NOT_CAPTURED, BNPLRefundStatus::NOT_REFUNDED, 0,
    ],
    '退回 400 元' => [
        ['TradeStatus' => '1', 'CloseStatus' => '2', 'BackStatus' => '3', 'BackBalance' => '650'],
        TradeStatus::PAID, BNPLCaptureStatus::COMPLETED, BNPLRefundStatus::COMPLETED, 650,
    ],
    '退完剩餘金額' => [
        ['TradeStatus' => '1', 'CloseStatus' => '2', 'BackStatus' => '3', 'BackBalance' => '0'],
        TradeStatus::PAID, BNPLCaptureStatus::COMPLETED, BNPLRefundStatus::COMPLETED, 0,
    ],
]);

test('QueryResult → 判斷信用卡付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::CREDIT->value]);

    expect($result->hasCredit())->toBeTrue()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 ATM 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::VACC->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 WebATM 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::WEBATM->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷超商條碼付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::BARCODE->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷超商代碼付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::CVS->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeFalse();
});

test('QueryResult → 判斷 LINE Pay 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::LINEPAY->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeTrue()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷玉山 Wallet 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::ESUNWALLET->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷台灣 Pay 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::TAIWANPAY->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷 TWQR 付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::TWQR->value]);

    expect($result->hasCredit())->toBeFalse()
        ->and($result->hasPaymentStatus())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->hasDigitalWallet())->toBeTrue();
});

test('QueryResult → 判斷超商物流付款詳細資訊', function () {
    $result = makeQueryResult(['PaymentType' => PaymentType::CVSCOM->value]);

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
