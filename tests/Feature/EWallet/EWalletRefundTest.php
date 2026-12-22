<?php

use Carbon\Carbon;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PaymentType;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\EWallet\RefundOptions;
use Ycs77\NewebPay\Options\Options;
use Ycs77\NewebPay\Resources\EWallet;
use Ycs77\NewebPay\Results\EWallet\RefundResult;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $this->decryptedData = [
        'TradeNo' => '21053116112052752',
        'BankMessage' => '',
        'BankCode' => '',
        'MerchantOrderNo' => 'Order001',
        'RefundAmount' => '100',
        'RefundDate' => '2025-01-01 12:34:56',
    ];

    $this->responseData = [
        'Status' => '1000',
        'Message' => '退款申請完成',
        'EncryptData' => 'encrypted_response_data',
        'HashData' => 'hashed_response_data',
        'UID' => 'TestMerchantID1234',
        'Version' => '1.0',
        'Encoding' => '',
    ];

    $this->expectedOptionsData = [
        'UID_' => 'TestMerchantID1234',
        'Version_' => '1.0',
        'EncryptData_' => [
            'MerchantOrderNo' => 'Order001',
            'Amount' => 100,
            'TimeStamp' => Carbon::now()->timestamp,
            'PaymentType' => 'TWQR',
        ],
        'RespondType_' => 'JSON',
    ];
});

test('電子錢包退款 → TWQR 成功退款', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_response_data')
            ->andReturn('hashed_response_data');
        $mock->shouldReceive('decryptByAES')
            ->with('encrypted_response_data')
            ->andReturn($this->decryptedData);
    });
    Http::fake(['*' => Http::response($this->responseData)]);

    $result = NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(100)
        ->onPreparedOptions(function (Options $options) {
            expect($options->toArray())->toBe($this->expectedOptionsData);
        })
        ->send();

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://ccore.newebpay.com/API/EWallet/refund'
            && $request['UID_'] === 'TestMerchantID1234'
            && $request['Version_'] === '1.0'
            && $request['EncryptData_'] === 'encrypted_request_data'
            && $request['HashData_'] === 'hashed_request_data'
            && $request['RespondType_'] === 'JSON';
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->status())->toBe('1000')
        ->and($result->message())->toBe('退款申請完成')
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->tradeNo())->toBe('21053116112052752')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->amount())->toBe(100)
        ->and($result->refundDate())->toEqual(Carbon::create(2025, 1, 1, 12, 34, 56))
        ->and($result->bankCode())->toBe('')
        ->and($result->bankMessage())->toBe('');
});

test('電子錢包退款 → TWQR 部分退款及多次退款', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_response_data')
            ->andReturn('hashed_response_data');
        $mock->shouldReceive('decryptByAES')
            ->with('encrypted_response_data')
            ->andReturn(
                array_merge($this->decryptedData, ['RefundAmount' => '40']),
                array_merge($this->decryptedData, ['RefundAmount' => '60']),
            );
    });
    Http::fake(['*' => Http::response($this->responseData)]);

    $firstResult = NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(40)
        ->send();

    $secondResult = NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(60)
        ->send();

    expect($firstResult->amount())->toBe(40)
        ->and($secondResult->amount())->toBe(60);
});

test('電子錢包退款 → 退款失敗時拋出 NewebPayException', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
    });
    Http::fake(['*' => Http::response([
        'Status' => 'TRA10001',
        'Message' => '查無此交易',
    ])]);

    NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(100)
        ->send();
})->throws(NewebPayException::class, 'NewebPay API 回應錯誤 (Code: TRA10001)：「查無此交易」');

test('電子錢包退款 → 回應雜湊驗證失敗時拋出 DecryptException', function () {
    partialMock(Crypto::class, function ($mock) {
        $mock->shouldReceive('encryptJsonByAES')->andReturn('encrypted_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_request_data')
            ->andReturn('hashed_request_data');
        $mock->shouldReceive('hashBySHA')
            ->with('encrypted_response_data')
            ->andReturn('expected_hash_data');
    });
    Http::fake(['*' => Http::response($this->responseData)]);

    NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(100)
        ->send();
})->throws(DecryptException::class, '雜湊驗證錯誤');

test('電子錢包退款 → 模擬退款交易', function () {
    NewebPay::fake([
        RefundResult::make(array_merge($this->responseData, [
            'EncryptData' => $this->decryptedData,
        ])),
    ]);

    $result = NewebPay::eWallet()
        ->refund()
        ->withTwqr()
        ->withOrder('Order001')
        ->withAmount(100)
        ->send();

    NewebPay::assertSent(EWallet::class, 'refund', function (RefundOptions $options) {
        return $options->paymentType === PaymentType::TWQR
            && $options->orderNo === 'Order001'
            && $options->amount === 100;
    });

    expect($result)->toBeInstanceOf(RefundResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->uid())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->tradeNo())->toBe('21053116112052752')
        ->and($result->amount())->toBe(100);
});

test('電子錢包退款 → 支援指定各種電子錢包付款方式', function (string $method, PaymentType $paymentType) {
    NewebPay::fake([
        RefundResult::make(array_merge($this->responseData, [
            'EncryptData' => $this->decryptedData,
        ])),
    ]);

    NewebPay::eWallet()
        ->refund()
        ->{$method}()
        ->withOrder('Order001')
        ->withAmount(100)
        ->send();

    NewebPay::assertSent(EWallet::class, 'refund', function (RefundOptions $options) use ($paymentType) {
        return $options->paymentType === $paymentType
            && $options->toArray()['EncryptData_']['PaymentType'] === $paymentType->value;
    });
})->with([
    '玉山 Wallet' => ['withEsunWallet', PaymentType::ESUNWALLET],
    'LINE Pay' => ['withLinePay', PaymentType::LINEPAY],
    '台灣 Pay' => ['withTaiwanPay', PaymentType::TAIWANPAY],
    'TWQR' => ['withTwqr', PaymentType::TWQR],
    '支付寶' => ['withEzPayAlipay', PaymentType::EZPALIPAY],
    '微信支付' => ['withEzPayWeChat', PaymentType::EZPWECHAT],
]);
