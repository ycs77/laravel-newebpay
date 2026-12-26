<?php

use Carbon\Carbon;
use Ycs77\NewebPay\Builders\Trade\MPGBuilder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\AfteeInst;
use Ycs77\NewebPay\Enums\AtmBank;
use Ycs77\NewebPay\Enums\AtmSourceType;
use Ycs77\NewebPay\Enums\BNPLCaptureMode;
use Ycs77\NewebPay\Enums\CreditInst;
use Ycs77\NewebPay\Enums\CVSCOM;
use Ycs77\NewebPay\Enums\ItemType;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\NTCBLocate;
use Ycs77\NewebPay\Enums\OppayFeePayer;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Url\PrependAppUrl;
use Ycs77\NewebPay\Url\WithSessionIdKey;

beforeEach(function () {
    Carbon::setTestNow('2025-01-01 00:00:00');

    $config = [
        'merchant_id' => 'TestMerchantID1234',
        'hash_key' => 'TestHashKey123456789',
        'hash_iv' => '17ef14e533ed1c18',
        'lang' => LangType::ZH_TW,
    ];

    $withSessionIdKey = mock(WithSessionIdKey::class);
    $withSessionIdKey->allows('handle')->andReturnArg(0);

    $prependAppUrl = mock(PrependAppUrl::class);
    $prependAppUrl->allows('handle')->andReturnArg(0);

    $crypto = mock(Crypto::class);
    $crypto->allows('setHashKey');
    $crypto->allows('setHashIv');

    $this->builder = new MPGBuilder(mock(Factory::class), $crypto, mock(HttpTransporter::class), $withSessionIdKey, $prependAppUrl, $config);
});

test('MPGBuilder → 預設不指定付款方式', function () {
    $expectedTradeInfoData = [
        'MerchantID' => 'TestMerchantID1234',
        'RespondType' => 'JSON',
        'TimeStamp' => Carbon::now()->timestamp,
        'Version' => '2.3',
        'LangType' => 'zh-tw',
        'MerchantOrderNo' => 'Order001',
        'Amt' => 1050,
        'ItemDesc' => '測試商品',
        'ReturnURL' => 'http://localhost/pay/callback',
        'NotifyURL' => 'http://localhost/pay/notify',
        'CustomerURL' => 'http://localhost/pay/customer',
        'Email' => 'customer@example.com',
    ];

    $options = $this->builder
        ->withOrder('Order001')
        ->withAmount(1050)
        ->withItemDescription('測試商品')
        ->withEmail('customer@example.com')
        ->withReturnUrl('http://localhost/pay/callback')
        ->withNotifyUrl('http://localhost/pay/notify')
        ->withCustomerUrl('http://localhost/pay/customer')
        ->options();

    expect($options->toArray()['TradeInfo'])->toBe($expectedTradeInfoData);
});

test('MPGBuilder → 以天數設定繳費期限時不指定截止時間', function () {
    $options = $this->builder->withExpireDate(14)->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('ExpireDate', '20250115')
        ->not->toHaveKey('ExpireTime');
});

test('MPGBuilder → 可指定繳費截止日期', function () {
    $options = $this->builder->withExpireDate('2025-02-01')->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('ExpireDate', '20250201');
});

test('MPGBuilder → 繳費截止時間跨日時會更新繳費日期', function () {
    Carbon::setTestNow('2025-01-01 23:50:00');

    $options = $this->builder->withExpireTime(30)->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('ExpireDate', '20250102')
        ->toHaveKey('ExpireTime', '002000');
});

test('MPGBuilder → 可同時指定繳費期限與截止時間', function () {
    Carbon::setTestNow('2025-01-01 10:25:30');

    $options = $this->builder
        ->withExpireDate(14)
        ->withExpireTime(30)
        ->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('ExpireDate', '20250115')
        ->toHaveKey('ExpireTime', '105530');
});

test('MPGBuilder → 可指定繳費截止時間', function () {
    $options = $this->builder->withExpireTime('18:30:00')->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('ExpireTime', '183000');
});

test('MPGBuilder → 可混合設定繳費日期與截止時間', function (string $now, int|string|DateTimeInterface $date, int|string|DateTimeInterface $time, string $expectedDate, string $expectedTime) {
    Carbon::setTestNow($now);

    $options = $this->builder
        ->withExpireDate($date)
        ->withExpireTime($time)
        ->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('ExpireDate', $expectedDate)
        ->toHaveKey('ExpireTime', $expectedTime);
})->with([
    '天數搭配時間字串' => ['2025-01-01 10:25:30', 7, '18:30:00', '20250108', '183000'],
    '日期字串搭配分鐘數' => ['2025-01-01 10:25:30', '2025-02-01', 60, '20250201', '112530'],
    '日期字串搭配分鐘數跨日' => ['2025-01-01 23:50:00', '2025-01-01', 30, '20250102', '002000'],
    'DateTimeInterface 搭配分鐘數跨日' => ['2025-01-01 10:00:00', Carbon::create(2025, 1, 15, 23, 50, 0), 30, '20250116', '002000'],
    '天數搭配 DateTimeInterface 時間' => ['2025-01-01 10:00:00', 7, Carbon::create(2025, 1, 1, 18, 30, 0), '20250108', '183000'],
]);

test('MPGBuilder → 信用卡預設不啟用紅利與分期', function () {
    $options = $this->builder->withCredit()->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('CREDIT', 1)
        ->not->toHaveKey('CreditRed')
        ->not->toHaveKey('InstFlag');
});

test('MPGBuilder → 信用卡啟用紅利交易', function () {
    $options = $this->builder->withCredit(red: true)->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('CREDIT', 1)
        ->toHaveKey('CreditRed', 1);
});

test('MPGBuilder → 信用卡可指定單一期數', function () {
    $options = $this->builder->withCredit(inst: CreditInst::P3)->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('CREDIT', 1)
        ->toHaveKey('InstFlag', '3');
});

test('MPGBuilder → 信用卡可指定多種分期期數', function () {
    $options = $this->builder->withCredit(inst: [CreditInst::P3, CreditInst::P6, CreditInst::P12])->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('CREDIT', 1)
        ->toHaveKey('InstFlag', '3,6,12');
});

test('MPGBuilder → 信用卡紅利與分期同時設定', function () {
    $options = $this->builder->withCredit(red: true, inst: [CreditInst::P3, CreditInst::P6, CreditInst::P30])->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('CREDIT', 1)
        ->toHaveKey('CreditRed', 1)
        ->toHaveKey('InstFlag', '3,6,30');
});

test('MPGBuilder → 信用卡可不啟用一次付清而獨立設定紅利與分期', function (bool $red, CreditInst|array $inst, array $expected, array $unexpected) {
    $options = $this->builder->withCredit(enabled: false, red: $red, inst: $inst)->options();
    $tradeInfo = $options->toArray()['TradeInfo'];

    foreach ($expected as $key => $value) {
        expect($tradeInfo)->toHaveKey($key, $value);
    }

    foreach ($unexpected as $key) {
        expect($tradeInfo)->not->toHaveKey($key);
    }
})->with([
    '僅啟用紅利' => [true, CreditInst::NONE, ['CreditRed' => 1], ['CREDIT', 'InstFlag']],
    '僅啟用分期' => [false, CreditInst::P30, ['InstFlag' => '30'], ['CREDIT', 'CreditRed']],
    '同時啟用紅利與分期' => [true, CreditInst::P30, ['CreditRed' => 1, 'InstFlag' => '30'], ['CREDIT']],
    '單一元素 NONE 陣列不輸出分期' => [false, [CreditInst::NONE], [], ['CREDIT', 'CreditRed', 'InstFlag']],
]);

test('MPGBuilder → 信用卡特殊分期值不可與其他期別混用', function (array $inst) {
    $this->builder->withCredit(inst: $inst);
})->with([
    '全部分期混用' => [[CreditInst::ALL, CreditInst::P3]],
    '不啟用分期混用' => [[CreditInst::NONE, CreditInst::P3]],
])->throws(InvalidArgumentException::class);

test('MPGBuilder → 啟用 3D 安全驗證', function () {
    $options = $this->builder->with3DSecure()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('P3D', 1);
});

test('MPGBuilder → 信用卡記憶卡號', function () {
    $options = $this->builder
        ->withCredit()
        ->withCreditRemember('john@example.com')
        ->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('TokenTerm', 'john@example.com');
    expect($options->toArray()['TradeInfo'])->not->toHaveKey('TokenTermDemand'); // 藍新預設為 1
});

test('MPGBuilder → 啟用 WebATM', function () {
    $options = $this->builder->withWebAtm()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('WEBATM', 1);
});

test('MPGBuilder → 啟用 ATM 轉帳', function () {
    $options = $this->builder->withAtmTransfer()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('VACC', 1);
});

test('MPGBuilder → 可指定一家轉帳銀行', function () {
    $options = $this->builder
        ->withAtmTransfer()
        ->withAtmBank(AtmBank::BOT)
        ->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('BankType', 'BOT');
});

test('MPGBuilder → 可指定多家轉帳銀行', function () {
    $options = $this->builder
        ->withAtmTransfer()
        ->withAtmBank([AtmBank::BOT, AtmBank::HNCB])
        ->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('BankType', 'BOT,HNCB');
});

test('MPGBuilder → 顯示所有轉帳銀行時不傳 BankType', function (AtmBank|array $bank) {
    $options = $this->builder->withAtmTransfer()->withAtmBank($bank)->options();

    expect($options->toArray()['TradeInfo'])->not->toHaveKey('BankType');
})->with([[AtmBank::ALL], [[AtmBank::ALL]]]);

test('MPGBuilder → 顯示所有轉帳銀行時不可指定個別銀行', function () {
    $this->builder->withAtmBank([AtmBank::BOT, AtmBank::ALL]);
})->throws(InvalidArgumentException::class);

test('MPGBuilder → 智慧 ATM 2.0 固定匯款帳號', function (AtmSourceType $type, int $value) {
    $options = $this->builder
        ->withAtmTransfer()
        ->withAtmSource($type, '004', '012345678901')
        ->options();

    $tradeInfo = $options->toArray()['TradeInfo'];
    expect($tradeInfo['SourceType'])->toBe($value);
    expect($tradeInfo['SourceBankId'])->toBe('004');
    expect($tradeInfo['SourceAccountNo'])->toBe('012345678901');
    expect($tradeInfo)->not->toHaveKey('BankType');
})->with([[AtmSourceType::KGI_FIXED, 1], [AtmSourceType::ALL_FIXED, 3]]);

test('MPGBuilder → 智慧 ATM 2.0 固定匯款帳號不可缺少銀行代碼或帳號', function (AtmSourceType $type, ?string $bankId, ?string $accountNo) {
    $this->builder->withAtmSource($type, $bankId, $accountNo);
})->with([
    [AtmSourceType::KGI_FIXED, null, '012345678901'],
    [AtmSourceType::KGI_FIXED, '004', ' '],
    [AtmSourceType::ALL_FIXED, '', '012345678901'],
    [AtmSourceType::ALL_FIXED, '004', null],
])->throws(InvalidArgumentException::class);

test('MPGBuilder → 智慧 ATM 2.0 付款人自行輸入', function () {
    $options = $this->builder
        ->withAtmTransfer()
        ->withAtmSource(AtmSourceType::KGI_EDITABLE)
        ->options();

    $tradeInfo = $options->toArray()['TradeInfo'];
    expect($tradeInfo['SourceType'])->toBe(2);
    expect($tradeInfo)->not->toHaveKey('SourceBankId');
    expect($tradeInfo)->not->toHaveKey('SourceAccountNo');
});

test('MPGBuilder → 智慧 ATM 2.0 預填可修改的匯款資料並保留轉帳銀行設定', function () {
    $options = $this->builder
        ->withAtmTransfer()
        ->withAtmBank([AtmBank::BOT, AtmBank::KGI])
        ->withAtmSource(AtmSourceType::ALL_EDITABLE, '004', '012345678901')
        ->options();

    $tradeInfo = $options->toArray()['TradeInfo'];
    expect($tradeInfo['SourceType'])->toBe(4);
    expect($tradeInfo['SourceBankId'])->toBe('004');
    expect($tradeInfo['SourceAccountNo'])->toBe('012345678901');
    expect($tradeInfo['BankType'])->toBe('BOT,KGI');
});

test('MPGBuilder → 啟用國民旅遊卡', function () {
    $options = $this->builder->withNationalTravelCard(NTCBLocate::HSINCHU_CITY, '2020-01-01', '2020-01-01')->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('NTCB', 1)
        ->toHaveKey('NTCBLocate', '005')
        ->toHaveKey('NTCBStartDate', '2020-01-01')
        ->toHaveKey('NTCBEndDate', '2020-01-01');
});

test('MPGBuilder → 啟用 Apple Pay', function () {
    $options = $this->builder->withApplePay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('APPLEPAY', 1);
});

test('MPGBuilder → 啟用 Google Pay', function () {
    $options = $this->builder->withGooglePay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('ANDROIDPAY', 1);
});

test('MPGBuilder → 啟用 Samsung Pay', function () {
    $options = $this->builder->withSamsungPay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('SAMSUNGPAY', 1);
});

test('MPGBuilder → LINE Pay 可指定商品圖片', function () {
    $options = $this->builder->withLinePay(imageUrl: 'http://example.com/your-image-url')->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('LINEPAY', 1)
        ->toHaveKey('ImageUrl', 'http://example.com/your-image-url');
});

test('MPGBuilder → LINE Pay 未指定商品圖片時不傳圖片網址', function () {
    $options = $this->builder->withLinePay()->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('LINEPAY', 1)
        ->not->toHaveKey('ImageUrl');
});

test('MPGBuilder → 啟用 TWQR 時預設不指定有效秒數', function () {
    $options = $this->builder->withTwqr()->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('TWQR', 1)
        ->not->toHaveKey('TWQR_LifeTime');
});

test('MPGBuilder → TWQR 可指定 QR Code 有效秒數', function (int $lifetime) {
    $options = $this->builder->withTwqr(lifetime: $lifetime)->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('TWQR', 1)
        ->toHaveKey('TWQR_LifeTime', $lifetime);
})->with([600, 86400, 2678400, 2678401]);

test('MPGBuilder → 啟用銀聯卡', function () {
    $options = $this->builder->withUnionPay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('UNIONPAY', 1);
});

test('MPGBuilder → 啟用美國運通卡', function () {
    $options = $this->builder->withAmericanExpress()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('CREDITAE', 1);
});

test('MPGBuilder → 啟用玉山 Wallet', function () {
    $options = $this->builder->withEsunWallet()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('ESUNWALLET', 1);
});

test('MPGBuilder → 啟用台灣 Pay', function () {
    $options = $this->builder->withTaiwanPay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('TAIWANPAY', 1);
});

test('MPGBuilder → 電子支付 QR Code 模式', function () {
    $options = $this->builder->withWalletQRCode()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('WalletDisplayMode', 1);
});

test('MPGBuilder → 啟用 BitoPro', function () {
    $options = $this->builder->withBitoPro()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('BITOPRO', 1);
});

test('MPGBuilder → 啟用簡單付微信支付', function () {
    $options = $this->builder->withEzPayWeChat()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('EZPWECHAT', 1);
});

test('MPGBuilder → 啟用簡單付支付寶', function () {
    $options = $this->builder->withEzPayAlipay()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('EZPALIPAY', 1);
});

test('MPGBuilder → 啟用超商代碼繳費', function () {
    $options = $this->builder->withCvsCode()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('CVS', 1);
});

test('MPGBuilder → 啟用條碼繳費', function () {
    $options = $this->builder->withBarcode()->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('BARCODE', 1);
});

test('MPGBuilder → 啟用 AFTEE 先享後付與分期設定', function () {
    $options = $this->builder
        ->withAftee(inst: [AfteeInst::P3, AfteeInst::P6], expireTime: 120)
        ->withItem('測試商品', 100, ItemType::PRODUCT, 'Item001')
        ->withAmount(100)
        ->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('AFTEE', 2)
        ->toHaveKey('AFTEE_Inst', '3,6')
        ->toHaveKey('AFTEE_ExpireTime', '2025-01-01 02:00:00');
});

test('MPGBuilder → AFTEE 不啟用分期時不傳期別', function () {
    $options = $this->builder
        ->withAmount(100)
        ->withItem('測試商品', 100, ItemType::PRODUCT, 'Item001')
        ->withAftee(inst: [AfteeInst::NONE])
        ->options();

    expect($options->toArray()['TradeInfo'])
        ->toHaveKey('AFTEE', 1)
        ->not->toHaveKey('AFTEE_Inst');
});

test('MPGBuilder → AFTEE 特殊分期值不可與其他期別混用', function (array $inst) {
    $this->builder->withAftee(inst: $inst);
})->with([
    '全部分期混用' => [[AfteeInst::ALL, AfteeInst::P3]],
    '不啟用分期混用' => [[AfteeInst::P6, AfteeInst::NONE]],
])->throws(InvalidArgumentException::class);

test('MPGBuilder → 啟用與停用大哥付你分期', function () {
    $consumerOptions = $this->builder
        ->withAmount(100)
        ->withItem('測試商品', 100, ItemType::PRODUCT, 'Item001')
        ->withOppay()
        ->options();
    expect($consumerOptions->toArray()['TradeInfo'])->toHaveKey('OPPAY', 1);

    $merchantOptions = $this->builder->withOppay(feePayer: OppayFeePayer::MERCHANT)->options();
    expect($merchantOptions->toArray()['TradeInfo'])->toHaveKey('OPPAY', 2);

    $disabledOptions = $this->builder->withOppay(false)->options();
    expect($disabledOptions->toArray()['TradeInfo'])->not->toHaveKey('OPPAY');
});

test('MPGBuilder → 設定 BNPL 請款方式', function () {
    $defaultOptions = $this->builder->withBNPLCapture(BNPLCaptureMode::DEFAULT)->options();
    expect($defaultOptions->toArray()['TradeInfo'])->toHaveKey('BNPL_Capture', 0);

    $manualOptions = $this->builder->withBNPLCapture(BNPLCaptureMode::MANUAL)->options();
    expect($manualOptions->toArray()['TradeInfo'])->toHaveKey('BNPL_Capture', 2);
});

test('MPGBuilder → 啟用超商取貨付款', function () {
    $options = $this->builder->withLogisticsPayment(CVSCOM::PAY)->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('CVSCOM', 2);
});

test('MPGBuilder → 啟用 B2C 超商大宗寄倉', function () {
    $options = $this->builder->withLogisticsType(LgsType::B2C)->options();

    expect($options->toArray()['TradeInfo'])->toHaveKey('LgsType', 'B2C');
});

test('MPGBuilder → 訂單品項名稱與編號皆為必填', function (string $name, string $orderNo) {
    $this->builder->withItem($name, 100, ItemType::PRODUCT, $orderNo);
})->with([
    [' ', 'Item001'],
    ['測試商品', ''],
])->throws(InvalidArgumentException::class);

test('MPGBuilder → 批次新增品項不可缺少名稱或編號', function (string $missing) {
    $item = ['name' => '商品', 'amount' => 100, 'type' => ItemType::PRODUCT, 'orderNo' => 'Item001'];
    unset($item[$missing]);

    $this->builder->withItems([$item]);
})->with(['name', 'orderNo'])->throws(InvalidArgumentException::class, '訂單品項名稱與品項編號皆為必填');

test('MPGBuilder → 單筆與批次新增的訂單品項編號不可重複', function () {
    $this->builder
        ->withAmount(150)
        ->withItem('商品 A', 100, ItemType::PRODUCT, 'Item001')
        ->withItems([
            ['name' => '商品 B', 'amount' => 50, 'type' => ItemType::PRODUCT, 'orderNo' => 'Item001'],
        ])
        ->options()->toArray();
})->throws(InvalidArgumentException::class, 'ItemOrderNo');

test('MPGBuilder → 訂單品項金額總和須符合訂單金額', function () {
    $this->builder
        ->withItem('商品 A', 100, ItemType::PRODUCT, 'Item001')
        ->withItem('商品 B', 50, ItemType::PRODUCT, 'Item002')
        ->withAmount(100)
        ->options()->toArray();
})->throws(InvalidArgumentException::class, 'Amt');

test('MPGBuilder → LINE Pay 訂單可同時包含一般商品、定率與定額活動商品', function () {
    $options = $this->builder
        ->withAmount(300)
        ->withLinePay()
        ->withItem('一般商品', 100, ItemType::PRODUCT, 'Item001')
        ->withItem('定率商品', 100, ItemType::PRODUCT, 'Item002', linePayActiveCode: 'Campaign001', linePayActiveAmount: 100)
        ->withItems([
            [
                'name' => '定額商品',
                'amount' => 100,
                'type' => ItemType::PRODUCT,
                'orderNo' => 'Item003',
                'linePayActiveCode' => 'Campaign002',
                'linePayActiveQuantity' => 2,
            ],
        ])
        ->options();

    expect(json_decode($options->toArray()['TradeInfo']['OrderDetail'], true, 512, JSON_THROW_ON_ERROR))->toBe([
        ['ItemName' => '一般商品', 'ItemAmt' => 100, 'ItemType' => 1, 'ItemOrderNo' => 'Item001'],
        [
            'ItemName' => '定率商品', 'ItemAmt' => 100, 'ItemType' => 1, 'ItemOrderNo' => 'Item002',
            'LinepayActiveCode' => 'Campaign001', 'LinepayActiveAmount' => 100, 'LinepayActiveQuantity' => 0,
        ],
        [
            'ItemName' => '定額商品', 'ItemAmt' => 100, 'ItemType' => 1, 'ItemOrderNo' => 'Item003',
            'LinepayActiveCode' => 'Campaign002', 'LinepayActiveAmount' => 0, 'LinepayActiveQuantity' => 2,
        ],
    ]);
});
