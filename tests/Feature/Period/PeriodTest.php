<?php

use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PeriodQueryStatus;
use Ycs77\NewebPay\Enums\PeriodStatus;
use Ycs77\NewebPay\Exceptions\NewebPayException;
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\Period\AlterOptions;
use Ycs77\NewebPay\Options\Period\AlterStatusOptions;
use Ycs77\NewebPay\Options\Period\QueryOptions;
use Ycs77\NewebPay\Resources\Period;
use Ycs77\NewebPay\Results\Period\AlterResult;
use Ycs77\NewebPay\Results\Period\AlterStatusResult;
use Ycs77\NewebPay\Results\Period\QueryResult;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    $this->alterStatusResponse = [
        'Status' => 'SUCCESS',
        'Message' => '修改成功',
        'Result' => [
            'MerOrderNo' => 'Order001',
            'PeriodNo' => '20200101000000001',
            'AlterType' => 'terminate',
            'NewNextTime' => '2020-02-01',
        ],
    ];

    $this->alterResponse = [
        'Status' => 'SUCCESS',
        'Message' => '修改成功',
        'Result' => [
            'MerOrderNo' => 'Order001',
            'PeriodNo' => '20200101000000001',
            'AlterAmt' => 1000,
            'PeriodType' => 'D',
            'PeriodPoint' => '3',
            'NewNextAmt' => 1000,
            'NewNextTime' => '2020-02-04',
            'PeriodTimes' => 10,
            'ExtDay' => '',
            'NotifyURL' => '-',
        ],
    ];

    $this->queryResponse = [
        'status' => 'SUCCESS',
        'message' => '查詢成功',
        'result' => [
            'MerchantID' => 'TestMerchantID1234',
            'MerchantOrderNo' => 'Order001',
            'PeriodNo' => '20200101000000001',
            'PeriodAmt' => 1000,
            'PeriodType' => 'M',
            'PeriodPoint' => '05',
            'CreateDate' => '2023-11-15',
            'Status' => 1,
            'TotalTimes' => '12',
            'AlreadyTimes' => '3',
            'NextAuthDate' => '2024-02-05',
        ],
    ];
});

test('定期定額委託 → 成功建立委託', function () {
    $crypto = partialMock(Crypto::class);
    $crypto->allows('encryptByAES')->andReturn('encrypted_data');

    $response = NewebPay::period()
        ->create()
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withItemDescription('測試商品')
        ->withEmail('customer@example.com')
        ->everyFewDays(2)
        ->times(3)
        ->submit();

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->content())->toContain('action="https://ccore.newebpay.com/MPG/period"')
        ->and($response->content())->toContain('name="MerchantID_" value="TestMerchantID1234"')
        ->and($response->content())->toContain('name="PostData_" value="encrypted_data"');
});

test('定期定額委託 → 成功修改委託狀態', function () {
    Http::fake([
        '*' => Http::response([
            'period' => 'encrypted_period_data',
        ], 200),
    ]);

    $crypto = partialMock(Crypto::class);
    $crypto->allows('encryptByAES')->andReturn('encrypted_data');
    $crypto->allows('decryptByAES')->andReturn($this->alterStatusResponse);

    $result = NewebPay::period()
        ->alterStatus()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->terminate();

    expect($result)->toBeInstanceOf(AlterStatusResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodStatus())->toBe(PeriodStatus::TERMINATE);
});

test('定期定額委託 → 成功修改委託內容', function () {
    Http::fake([
        '*' => Http::response([
            'period' => 'encrypted_period_data',
        ], 200),
    ]);

    $crypto = partialMock(Crypto::class);
    $crypto->allows('encryptByAES')->andReturn('encrypted_data');
    $crypto->allows('decryptByAES')->andReturn($this->alterResponse);

    $result = NewebPay::period()
        ->alter()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->withAmount(1000)
        ->everyFewDays(3)
        ->times(10)
        ->send();

    expect($result)->toBeInstanceOf(AlterResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodAmount())->toBe(1000);
});

test('定期定額委託 → 模擬修改委託金額', function () {
    NewebPay::fake([AlterResult::make(['period' => $this->alterResponse])]);

    $result = NewebPay::period()
        ->alter()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->withAmount(1000)
        ->everyFewDays(3)
        ->times(10)
        ->send();

    NewebPay::assertSent(Period::class, 'alter', function (AlterOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->alterAmt === 1000;
    });

    expect($result)->toBeInstanceOf(AlterResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodAmount())->toBe(1000);
});

test('定期定額委託 → 模擬暫停委託', function () {
    $this->alterStatusResponse['Result']['AlterType'] = 'suspend';

    NewebPay::fake([AlterStatusResult::make(['period' => $this->alterStatusResponse])]);

    $result = NewebPay::period()
        ->alterStatus()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->suspend();

    NewebPay::assertSent(Period::class, 'alterStatus', function (AlterStatusOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->alterType === PeriodStatus::SUSPEND;
    });

    expect($result)->toBeInstanceOf(AlterStatusResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodStatus())->toBe(PeriodStatus::SUSPEND);
});

test('定期定額委託 → 模擬終止委託', function () {
    NewebPay::fake([AlterStatusResult::make(['period' => $this->alterStatusResponse])]);

    $result = NewebPay::period()
        ->alterStatus()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->terminate();

    NewebPay::assertSent(Period::class, 'alterStatus', function (AlterStatusOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->alterType === PeriodStatus::TERMINATE;
    });

    expect($result)->toBeInstanceOf(AlterStatusResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodStatus())->toBe(PeriodStatus::TERMINATE);
});

test('定期定額委託 → 模擬恢復委託', function () {
    $this->alterStatusResponse['Result']['AlterType'] = 'restart';

    NewebPay::fake([AlterStatusResult::make(['period' => $this->alterStatusResponse])]);

    $result = NewebPay::period()
        ->alterStatus()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->resume();

    NewebPay::assertSent(Period::class, 'alterStatus', function (AlterStatusOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->alterType === PeriodStatus::RESTART;
    });

    expect($result)->toBeInstanceOf(AlterStatusResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodStatus())->toBe(PeriodStatus::RESTART);
});

test('定期定額委託 → 成功查詢委託單', function () {
    Http::fake([
        'https://ccore.newebpay.com/MPG/period/query' => Http::response([
            'period' => 'encrypted_period_data',
        ], 200),
    ]);

    $crypto = partialMock(Crypto::class);
    $crypto->allows('encryptByAES')->andReturn('encrypted_data');
    $crypto->allows('decryptByAES')->andReturn($this->queryResponse);

    $result = NewebPay::period()
        ->query()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->send();

    Http::assertSent(fn (HttpClientRequest $request) => $request->method() === 'POST'
        && $request->url() === 'https://ccore.newebpay.com/MPG/period/query'
        && $request['MerchantID_'] === 'TestMerchantID1234'
        && $request['PostData_'] === 'encrypted_data'
    );

    expect($result)->toBeInstanceOf(QueryResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodStatus())->toBe(PeriodQueryStatus::ACTIVE);
});

test('定期定額委託 → 查詢失敗時拋出藍新回傳的錯誤', function (array $response) {
    Http::fake([
        '*' => Http::response(['period' => 'encrypted_period_data']),
    ]);

    $crypto = partialMock(Crypto::class);
    $crypto->allows('encryptByAES')->andReturn('encrypted_data');
    $crypto->allows('decryptByAES')->andReturn($response);

    NewebPay::period()
        ->query()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->send();
})->with([
    [['Status' => 'PER10067', 'Message' => '查無此委託單', 'Result' => []]],
    [['status' => 'PER10067', 'message' => '查無此委託單']],
    [['status' => 'PER10067', 'Message' => '查無此委託單']],
])->throws(NewebPayException::class, 'NewebPay API 回應錯誤 (Code: PER10067)：「查無此委託單」');

test('定期定額委託 → 模擬查詢委託單', function () {
    NewebPay::fake([QueryResult::make(['period' => $this->queryResponse])]);

    $result = NewebPay::period()
        ->query()
        ->withOrder('Order001')
        ->withPeriod('20200101000000001')
        ->send();

    NewebPay::assertSent(Period::class, 'query', function (QueryOptions $options) {
        return $options->orderNo === 'Order001'
            && $options->periodNo === '20200101000000001';
    });

    expect($result)->toBeInstanceOf(QueryResult::class)
        ->and($result->isSuccess())->toBeTrue()
        ->and($result->periodStatus())->toBe(PeriodQueryStatus::ACTIVE);
});
