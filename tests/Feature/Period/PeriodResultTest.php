<?php

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Results\Period\CreateResult;
use Ycs77\NewebPay\Results\Period\NotifyResult;

use function Pest\Laravel\partialMock;

test('定期定額委託 → 解析沒有 AuthTime 的委託建立結果', function (string $method) {
    $crypto = partialMock(Crypto::class);
    $crypto->allows('decryptByAES')->andReturn([
        'Status' => 'SUCCESS',
        'Message' => '委託建立成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'MerchantOrderNo' => 'Order001',
            'PeriodType' => 'M',
            'AuthTimes' => 6,
            'DateArray' => '2020-02-01,2020-03-01,2020-04-01,2020-05-01,2020-06-01,2020-07-01',
            'PeriodAmt' => 1050,
            'PeriodNo' => '20200101000000001',
        ],
    ]);

    $result = NewebPay::$method(Request::create('/callback', 'POST', [
        'Period' => 'encrypted_period_data',
    ]));

    expect($result)->toBeInstanceOf(CreateResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('20200101000000001')
        ->and($result->periodAmount())->toBe(1050)
        ->and($result->authTime())->toBeNull()
        ->and($result->authTimes())->toBe(6)
        ->and($result->dateArray()[0])->toBe('2020-02-01');
})->with(['periodResult', 'periodNotify']);

test('定期定額委託 → 解析委託通知回傳資料', function () {
    $crypto = partialMock(Crypto::class);
    $crypto->allows('decryptByAES')->andReturn([
        'Status' => 'SUCCESS',
        'Message' => '授權成功',
        'Result' => [
            'RespondCode' => '00',
            'MerchantID' => 'TestMerchantID1234',
            'MerchantOrderNo' => 'Order001',
            'OrderNo' => 'Order001_1',
            'TradeNo' => '20200101000000001',
            'AuthDate' => '2020-01-01 00:00:00',
            'TotalTimes' => 6,
            'AlreadyTimes' => 1,
            'AuthAmt' => 1050,
            'AuthCode' => '123456',
            'AuthBank' => 'CTBC',
            'NextAuthDate' => '2020-02-01',
            'PeriodNo' => '20200101000000001',
        ],
    ]);

    $result = NewebPay::periodNotify(Request::create('/callback', 'POST', [
        'Period' => 'encrypted_period_data',
    ]));

    expect($result)->toBeInstanceOf(NotifyResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodOrderNo())->toBe('Order001_1')
        ->and($result->respondCode())->toBe('00')
        ->and($result->authAmount())->toBe(1050)
        ->and($result->periodNo())->toBe('20200101000000001');
});

test('定期定額委託 → 保留授權失敗時的部分通知資料', function () {
    $details = [
        'MerchantOrderNo' => 'Order001',
        'OrderNo' => 'Order001_2',
        'RespondCode' => '05',
        'AlreadyTimes' => 2,
    ];
    partialMock(Crypto::class)->allows('decryptByAES')->andReturn([
        'Status' => 'PER10001',
        'Message' => '授權失敗',
        'Result' => $details,
    ]);

    $result = NewebPay::periodNotify(Request::create('/callback', 'POST', [
        'Period' => 'encrypted_period_data',
    ]));

    expect($result)->toBeInstanceOf(NotifyResult::class)
        ->and($result->isFail())->toBeTrue()
        ->and($result->status())->toBe('PER10001')
        ->and($result->message())->toBe('授權失敗')
        ->and($result->result())->toBe($details)
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodOrderNo())->toBe('Order001_2')
        ->and($result->respondCode())->toBe('05')
        ->and($result->alreadyTimes())->toBe(2)
        ->and($result->merchantID())->toBeNull()
        ->and($result->tradeNo())->toBeNull()
        ->and($result->periodNo())->toBeNull()
        ->and($result->authDate())->toBeNull()
        ->and($result->nextAuthDate())->toBeNull()
        ->and($result->authCode())->toBeNull()
        ->and($result->authAmount())->toBeNull()
        ->and($result->totalTimes())->toBeNull();
});

test('定期定額委託 → 缺少 Period 時保留明文錯誤代碼與訊息', function (string $method) {
    partialMock(Crypto::class)->shouldNotReceive('decryptByAES');

    $request = Request::create('/callback', 'POST', [
        'Status' => 'PER10045',
        'Message' => '委託建立失敗',
        'Result' => '',
    ]);

    expect(fn () => NewebPay::$method($request))->toThrow(function (NewebPayException $e) {
        expect($e->getApiStatus())->toBe('PER10045')
            ->and($e->getApiMessage())->toBe('委託建立失敗');
    });
})->with(['periodResult', 'periodNotify']);

test('定期定額委託 → 兩種回傳都拒絕明文成功', function (string $method) {
    partialMock(Crypto::class)->shouldNotReceive('decryptByAES');

    NewebPay::$method(Request::create('/callback', 'POST', [
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'Result' => ['OrderNo' => 'Order001_1'],
    ]));
})->with(['periodResult', 'periodNotify'])->throws(DecryptException::class);

test('定期定額委託 → 拒絕缺少或無效的 Period', function (array $data) {
    partialMock(Crypto::class)->shouldNotReceive('decryptByAES');

    NewebPay::periodResult(Request::create('/callback', 'POST', $data));
})->with([
    '缺少資料' => [[]],
    '明文錯誤格式不符' => [['Status' => ['PER10045'], 'Message' => '錯誤']],
    'Period 非字串' => [['Period' => ['Status' => 'SUCCESS']]],
    'Period 空字串' => [['Period' => '']],
])->throws(DecryptException::class);

test('定期定額委託 → 拒絕解密後格式錯誤的資料', function (array $period) {
    partialMock(Crypto::class)->allows('decryptByAES')->andReturn($period);

    NewebPay::periodNotify(Request::create('/callback', 'POST', [
        'Period' => 'encrypted_period_data',
    ]));
})->with([
    '缺少狀態' => [['Message' => '成功', 'Result' => []]],
    'Result 非陣列' => [['Status' => 'SUCCESS', 'Message' => '成功', 'Result' => '']],
    '無法辨識通知類型' => [[
        'Status' => 'SUCCESS',
        'Message' => '成功',
        'Result' => ['MerchantID' => 'TestMerchantID1234', 'MerchantOrderNo' => 'Order001', 'PeriodNo' => '001'],
    ]],
])->throws(DecryptException::class);

test('定期定額委託 → 解密後的錯誤沒有每期授權資料時仍拋出例外', function (array $details) {
    partialMock(Crypto::class)->allows('decryptByAES')->andReturn([
        'Status' => 'PER10045',
        'Message' => '委託建立失敗',
        'Result' => $details,
    ]);

    NewebPay::periodNotify(Request::create('/callback', 'POST', [
        'Period' => 'encrypted_period_data',
    ]));
})->with([
    '空資料' => [[]],
    '只有委託資料' => [['MerchantOrderNo' => 'Order001']],
])->throws(NewebPayException::class, 'PER10045');
