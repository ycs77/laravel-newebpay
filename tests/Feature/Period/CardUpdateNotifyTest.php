<?php

use Illuminate\Http\Request;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\PeriodCardStatus;
use Ycs77\NewebPay\Exceptions\DecryptException;
use Ycs77\NewebPay\Facades\NewebPay;

use function Pest\Laravel\partialMock;

beforeEach(function () {
    $this->notification = [
        'Message' => '信用卡狀態更新',
        'Result' => [
            'MerchantID' => 'TestMerchantID1234',
            'MerchantOrderNo' => 'Order001',
            'PeriodNo' => 'P001',
            'cardStatus' => 'ACTIVE',
            'AlterType' => 'active',
            'AuthAmt' => 1050,
            'remainingTimes' => '2',
            'NextAuthDate' => '2027-01-15',
            'scheduleDates' => '2027-01-15,2027-02-15',
            'newExpiry' => '2027-02',
        ],
    ];
});

test('定期定額委託 → 解析不含 Status 的 CAU 續卡通知並保留原始排程', function () {
    partialMock(Crypto::class)->expects('decryptByAES')->with('encrypted_period_data')->andReturn($this->notification);

    $result = NewebPay::periodCardUpdateNotify(Request::create('/cau', 'POST', ['Period' => 'encrypted_period_data']));

    expect($result->cardStatus())->toBe(PeriodCardStatus::ACTIVE)
        ->and($result->cardStatus()?->label())->toBe('持卡人續卡，可正常扣款')
        ->and($result->message())->toBe('信用卡狀態更新')
        ->and($result->merchantID())->toBe('TestMerchantID1234')
        ->and($result->orderNo())->toBe('Order001')
        ->and($result->periodNo())->toBe('P001')
        ->and($result->alterType())->toBe('active')
        ->and($result->authAmount())->toBe(1050)
        ->and($result->remainingTimes())->toBe(2)
        ->and($result->creditExpiredAt()?->format('Y-m'))->toBe('2027-02')
        ->and($result->nextAuthDate()?->toDateString())->toBe('2027-01-15')
        ->and($result->scheduleDates())->toBe(['2027-01-15', '2027-02-15'])
        ->and($result->result()['scheduleDates'])->toBe('2027-01-15,2027-02-15');
});

test('定期定額委託 → CAU 停卡或未知狀態不能當作續卡', function (string $status, ?PeriodCardStatus $expected, ?string $expectedLabel, array $expiry) {
    unset($this->notification['Result']['newExpiry']);
    $this->notification['Result'] = $expiry + [
        'cardStatus' => $status,
        'AlterType' => 'terminate',
        'remainingTimes' => '0',
        'NextAuthDate' => '',
        'scheduleDates' => '',
    ] + $this->notification['Result'];
    partialMock(Crypto::class)->allows('decryptByAES')->andReturn($this->notification);

    $result = NewebPay::periodCardUpdateNotify(Request::create('/cau', 'POST', ['Period' => 'encrypted_period_data']));

    expect($result->cardStatus())->toBe($expected)
        ->and($result->cardStatus()?->label())->toBe($expectedLabel)
        ->and($result->creditExpiredAt())->toBeNull()
        ->and($result->remainingTimes())->toBe(0)
        ->and($result->nextAuthDate())->toBeNull()
        ->and($result->scheduleDates())->toBe([]);
})->with([
    '停卡（未提供效期）' => ['CARD_NOT_ALLOWED', PeriodCardStatus::CARD_NOT_ALLOWED, '發卡行／持卡人禁止，系統已停扣', []],
    '未知狀態（空效期）' => ['UNKNOWN', null, null, ['newExpiry' => '']],
]);

test('定期定額委託 → 拒絕其他商店或格式錯誤的 CAU 通知', function (array $invalid) {
    $this->notification['Result'] = $invalid + $this->notification['Result'];
    partialMock(Crypto::class)->allows('decryptByAES')->andReturn($this->notification);

    NewebPay::periodCardUpdateNotify(Request::create('/cau', 'POST', ['Period' => 'encrypted_period_data']));
})->with([
    '商店代號不符' => [['MerchantID' => 'OtherMerchant']],
    '缺少卡片狀態' => [['cardStatus' => null]],
    '剩餘期數非數字' => [['remainingTimes' => 'NE']],
    '效期月份無效' => [['newExpiry' => '2027-13']],
    '下次授權日無效' => [['NextAuthDate' => '2027-02-29']],
    '排程非字串' => [['scheduleDates' => []]],
])->throws(DecryptException::class);

test('定期定額委託 → CAU 缺少密文或解密失敗時不接受明文', function (bool $encrypted) {
    $data = $this->notification;
    $crypto = partialMock(Crypto::class);
    if ($encrypted) {
        $data['Period'] = 'invalid';
        $crypto->expects('decryptByAES')->andThrow(DecryptException::class);
    } else {
        $crypto->shouldNotReceive('decryptByAES');
    }

    NewebPay::periodCardUpdateNotify(Request::create('/cau', 'POST', $data));
})->with([
    '密文解密失敗' => [true],
    '缺少密文欄位' => [false],
])->throws(DecryptException::class);
