<?php

namespace Ycs77\NewebPay\Tests\Unit\Results\Trade;

use Carbon\Carbon;
use Ycs77\NewebPay\Enums\LgsTradeType;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Results\Trade\CustomerResult;

function makeCustomerResult(string $message, string $paymentType, array $fields): CustomerResult
{
    return new CustomerResult([
        'Status' => 'SUCCESS',
        'MerchantID' => 'TestMerchantID1234',
        'TradeInfo' => [
            'Status' => 'SUCCESS',
            'Message' => $message,
            'Result' => [
                'MerchantID' => 'TestMerchantID1234',
                'Amt' => 120,
                'TradeNo' => '23061500000000000',
                'MerchantOrderNo' => '1686763446',
                'PaymentType' => $paymentType,
                'RespondType' => 'JSON',
                ...$fields,
            ],
        ],
        'TradeSha' => 'TradeSha',
        'Version' => '2.0',
    ]);
}

function makeBarcodeCustomerResult(): CustomerResult
{
    return makeCustomerResult('條碼取號成功', 'BARCODE', [
        'ExpireDate' => '2023-01-01',
        'ExpireTime' => '235959',
        'Barcode_1' => 'TEST1',
        'Barcode_2' => 'TEST2',
        'Barcode_3' => 'TEST3',
    ]);
}

test('CustomerResult → 解析取號結果', function () {
    Carbon::setTestNow('2025-01-01 15:30:45');

    $result = makeBarcodeCustomerResult();

    expect($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->amount())->toBe(120)
        ->and($result->tradeNo())->toBe('23061500000000000')
        ->and($result->orderNo())->toBe('1686763446')
        ->and($result->paymentType())->toBe(PaymentType::BARCODE)
        ->and($result->hasStoreBarcode())->toBeTrue()
        ->and($result->hasAtm())->toBeFalse()
        ->and($result->hasStoreCode())->toBeFalse()
        ->and($result->hasLgs())->toBeFalse()
        ->and($result->expireDate()?->format('Y-m-d H:i:s'))->toBe('2023-01-01 00:00:00')
        ->and($result->expireTime()?->format('H:i:s'))->toBe('23:59:59');
});

test('CustomerResult → 解析 ATM 取號', function () {
    $result = makeCustomerResult('取號成功', 'VACC', [
        'ExpireDate' => '2023-01-01',
        'ExpireTime' => '235959',
        'BankCode' => '007',
        'CodeNo' => 'TestAccount12345',
    ]);

    $atm = $result->atm();

    expect($result->paymentType())->toBe(PaymentType::VACC);
    expect($result->hasAtm())->toBeTrue();
    expect($atm->bankCode())->toBe('007')
        ->and($atm->codeNo())->toBe('TestAccount12345');
});

test('CustomerResult → 解析代碼取號', function () {
    $result = makeCustomerResult('代碼取號成功', 'CVS', [
        'ExpireDate' => '2023-01-01',
        'ExpireTime' => '235959',
        'CodeNo' => 'TEST1234567890',
    ]);

    $storeCode = $result->storeCode();

    expect($result->paymentType())->toBe(PaymentType::CVS);
    expect($result->hasStoreCode())->toBeTrue();
    expect($storeCode->codeNo())->toBe('TEST1234567890');
});

test('CustomerResult → 解析條碼取號', function () {
    $result = makeBarcodeCustomerResult();

    $storeBarcode = $result->storeBarcode();

    expect($result->paymentType())->toBe(PaymentType::BARCODE);
    expect($result->hasStoreBarcode())->toBeTrue();
    expect($storeBarcode->barcode1())->toBe('TEST1')
        ->and($storeBarcode->barcode2())->toBe('TEST2')
        ->and($storeBarcode->barcode3())->toBe('TEST3');
});

test('CustomerResult → 解析物流取號', function () {
    $result = makeCustomerResult('條碼取號成功', 'CVSCOM', [
        'StoreCode' => '019666',
        'StoreName' => '全家台灣大道店',
        'TradeType' => '1',
        'StoreType' => '全家',
        'CVSCOMName' => 'Lucas Yang',
        'CVSCOMPhone' => '0900111222',
        'StoreAddr' => '台中市中區台灣大道一段531號',
        'LgsType' => 'C2C',
        'LgsNo' => '-',
    ]);

    $lgs = $result->lgs();

    expect($result->paymentType())->toBe(PaymentType::CVSCOM);
    expect($result->hasLgs())->toBeTrue();
    expect($lgs->storeCode())->toBe('019666')
        ->and($lgs->storeName())->toBe('全家台灣大道店')
        ->and($lgs->storeType())->toBe('全家')
        ->and($lgs->storeAddr())->toBe('台中市中區台灣大道一段531號')
        ->and($lgs->tradeType())->toBe(LgsTradeType::PAY_ON_PICKUP)
        ->and($lgs->cvscomName())->toBe('Lucas Yang')
        ->and($lgs->cvscomPhone())->toBe('0900111222')
        ->and($lgs->lgsNo())->toBe('-')
        ->and($lgs->lgsType())->toBe(LgsType::C2C);
});
