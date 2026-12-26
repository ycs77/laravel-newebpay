<?php

namespace Ycs77\NewebPay\Builders\Trade;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Ycs77\NewebPay\Builders\Builder;
use Ycs77\NewebPay\Contracts\HttpTransporter;
use Ycs77\NewebPay\Crypto\Crypto;
use Ycs77\NewebPay\Enums\AfteeInst;
use Ycs77\NewebPay\Enums\AtmBank;
use Ycs77\NewebPay\Enums\AtmSourceType;
use Ycs77\NewebPay\Enums\BNPLCaptureMode;
use Ycs77\NewebPay\Enums\CreditInst;
use Ycs77\NewebPay\Enums\CreditRememberDemand;
use Ycs77\NewebPay\Enums\CVSCOM;
use Ycs77\NewebPay\Enums\ItemType;
use Ycs77\NewebPay\Enums\LangType;
use Ycs77\NewebPay\Enums\LgsType;
use Ycs77\NewebPay\Enums\NTCBLocate;
use Ycs77\NewebPay\Enums\OppayFeePayer;
use Ycs77\NewebPay\Enums\WalletDisplayMode;
use Ycs77\NewebPay\Factory;
use Ycs77\NewebPay\Options\Trade\MPGOptions;
use Ycs77\NewebPay\Url\PrependAppUrl;
use Ycs77\NewebPay\Url\WithSessionIdKey;

final class MPGBuilder extends Builder
{
    private MPGOptions $options;

    public function __construct(
        Factory $factory,
        Crypto $crypto,
        HttpTransporter $httpTransporter,
        private readonly WithSessionIdKey $withSessionIdKey,
        private readonly PrependAppUrl $prependAppUrl,
        array $config
    ) {
        parent::__construct($factory, $crypto, $httpTransporter, $config);
    }

    protected function boot(): void
    {
        $this->crypto->setHashKey($this->config['hash_key']);
        $this->crypto->setHashIv($this->config['hash_iv']);

        $this->options = new MPGOptions;
        $this->options->merchantId = $this->config['merchant_id'];

        $this->endpoint = '/MPG/mpg_gateway';

        if ($lang = $this->config['lang']) {
            $this->withLang($lang);
        }
    }

    public function options(): MPGOptions
    {
        return $this->options;
    }

    /**
     * 語系
     *
     * 預設值為繁體中文。
     */
    public function withLang(LangType $lang): self
    {
        $this->options->lang = $lang;

        return $this;
    }

    /**
     * 商店自訂訂單編號
     *
     * @param  string  $orderNo  商店自訂訂單編號，限英、數字、_ 格式。同一商店中此編號不可重覆。
     */
    public function withOrder(string $orderNo): self
    {
        $this->options->orderNo = $orderNo;

        return $this;
    }

    /**
     * 訂單金額
     */
    public function withAmount(int $amount): self
    {
        $this->options->amount = $amount;

        return $this;
    }

    /**
     * 商品資訊
     *
     * @param  string  $description  商品資訊，限制長度為 50 字元。
     */
    public function withItemDescription(string $description): self
    {
        $this->options->itemDescription = $description;

        return $this;
    }

    /**
     * 新增單筆品項
     *
     * 啟用 AFTEE 先享後付、大哥付你分期時必須提供訂單品項。
     *
     * @throws InvalidArgumentException
     */
    public function withItem(
        string $name,
        int $amount,
        ItemType $type,
        string $orderNo,
        ?string $linePayActiveCode = null,
        int $linePayActiveAmount = 0,
        int $linePayActiveQuantity = 0,
    ): self {
        if (trim($name) === '' || trim($orderNo) === '') {
            throw new InvalidArgumentException('訂單品項名稱與品項編號皆為必填。');
        }

        if ($linePayActiveAmount < 0 || $linePayActiveQuantity < 0) {
            throw new InvalidArgumentException('LINE Pay 活動金額與數量不可小於 0。');
        }

        if ($linePayActiveAmount > 0 && $linePayActiveQuantity > 0) {
            throw new InvalidArgumentException('LINE Pay 活動金額與數量不可同時大於 0。');
        }

        $hasActivity = $linePayActiveCode !== null && $linePayActiveCode !== '';
        if ($hasActivity !== ($linePayActiveAmount > 0 || $linePayActiveQuantity > 0)) {
            throw new InvalidArgumentException('LINE Pay 活動代碼與大於 0 的活動金額或數量必須一併提供。');
        }

        $item = [
            'ItemName' => $name,
            'ItemAmt' => $amount,
            'ItemType' => $type->value,
            'ItemOrderNo' => $orderNo,
        ];

        if ($hasActivity) {
            $item['LinepayActiveCode'] = $linePayActiveCode;
            $item['LinepayActiveAmount'] = $linePayActiveAmount;
            $item['LinepayActiveQuantity'] = $linePayActiveQuantity;
        }

        $this->options->items[] = $item;

        return $this;
    }

    /**
     * 批次新增訂單品項
     *
     * @param  array<int, array{
     *     name: string,
     *     amount: int,
     *     type: ItemType,
     *     orderNo: string,
     *     linePayActiveCode?: string|null,
     *     linePayActiveAmount?: int,
     *     linePayActiveQuantity?: int
     * }>  $items
     */
    public function withItems(array $items): self
    {
        foreach ($items as $item) {
            if (array_diff_key(['name' => true, 'orderNo' => true], $item)) {
                throw new InvalidArgumentException('訂單品項名稱與品項編號皆為必填。');
            }

            $this->withItem(
                name: $item['name'],
                amount: $item['amount'],
                type: $item['type'],
                orderNo: $item['orderNo'],
                linePayActiveCode: $item['linePayActiveCode'] ?? null,
                linePayActiveAmount: $item['linePayActiveAmount'] ?? 0,
                linePayActiveQuantity: $item['linePayActiveQuantity'] ?? 0,
            );
        }

        return $this;
    }

    /**
     * 交易秒數限制
     *
     * - **0**: 不限制 (預設值)
     * - 秒數下限為 60 秒，當秒數介於 1~59 秒時，會以 60 秒計算。
     * - 秒數上限為 900 秒，當超過 900 秒時，會 以 900 秒計算。
     */
    public function withTradeLimit(int $limit): self
    {
        $this->options->tradeLimit = $limit;

        return $this;
    }

    /**
     * 繳費有效期限
     *
     * 僅適用於非即時支付 (超商代碼、超商條碼、超商取貨付款、以及 ATM)。
     *
     * 預設值為 7 天，上限為 180 天。
     *
     * 可輸入天數或日期字串。
     */
    public function withExpireDate(int|string|DateTimeInterface $date): self
    {
        $this->options->expireDate = $date;

        return $this;
    }

    /**
     * 繳費截止時間
     *
     * 僅適用於超商代碼繳費、凱基銀行 (ATM)，搭配繳費有效期限使用。
     *
     * 預設值為 23:59:59。
     *
     * 可輸入分鐘數、時間字串 (H:i:s)。
     *
     * - 超商代碼繳費須保留至少 1 小時，避免付款人來不及於期限內付款。
     * - 凱基銀行 (ATM) 須保留至少 5 分鐘。
     */
    public function withExpireTime(int|string|DateTimeInterface $time): self
    {
        $this->options->expireTime = $time;

        return $this;
    }

    /**
     * 付款完成後導向頁面
     *
     * 僅接受 port 80 或 443。
     */
    public function withReturnUrl(string $url): self
    {
        $this->options->returnURL = $this->withSessionIdKey->handle(
            $this->prependAppUrl->handle($url)
        );

        return $this;
    }

    /**
     * 付款完成後的通知連結
     *
     * 以幕後方式回傳給商店相關支付結果資料
     *
     * 僅接受 port 80 或 443。
     */
    public function withNotifyUrl(string $url): self
    {
        $this->options->notifyURL = $this->prependAppUrl->handle($url);

        return $this;
    }

    /**
     * 商店取號網址
     *
     * 如果未設定，則會顯示取號結果在藍新金流頁面。
     */
    public function withCustomerUrl(string $url): self
    {
        $this->options->customerURL = $this->withSessionIdKey->handle(
            $this->prependAppUrl->handle($url)
        );

        return $this;
    }

    /**
     * 付款時點擊「返回按鈕」的網址
     *
     * 當交易中平台會出現返回鈕，使消費者依以此參數網址返回商店指定的頁面。
     */
    public function withClientBackUrl(string $url): self
    {
        $this->options->clientBackURL = $this->prependAppUrl->handle($url);

        return $this;
    }

    /**
     * 付款人電子信箱
     *
     * 藍新會在交易或付款完成時寄送通知至此信箱。
     * 若付款人勾選記憶信箱且交易成功，藍新會記住付款頁最後使用的信箱。
     */
    public function withEmail(string $email): self
    {
        $this->options->email = $email;

        return $this;
    }

    /**
     * 禁止付款人修改電子信箱，並隱藏記憶信箱選項。
     * 不影響記憶卡號功能，也不會變更已記憶的信箱。
     */
    public function disableEmailModify(): self
    {
        $this->options->emailModify = false;

        return $this;
    }

    /**
     * 商店備註
     *
     * 商店備註限制長度為 300 字。
     *
     * 若有輸入此參數，將會於 MPG 頁面呈現商店備註內容。
     */
    public function withOrderComment(string $comment): self
    {
        $this->options->orderComment = $comment;

        return $this;
    }

    /**
     * 信用卡支付
     *
     * @param  bool  $enabled  是否啟用信用卡一次付清
     * @param  bool  $red  是否啟用紅利
     * @param  CreditInst|list<CreditInst>  $inst  分期設定，使用陣列可開啟多種分期，例如：`[CreditInst::P3, CreditInst::P6]`
     *
     * @throws InvalidArgumentException
     */
    public function withCredit(bool $enabled = true, bool $red = false, CreditInst|array $inst = CreditInst::NONE): self
    {
        if (is_array($inst) && count($inst) > 1) {
            if (in_array(CreditInst::ALL, $inst, true)) {
                throw new InvalidArgumentException('啟用全部分期時不可同時指定其他分期期別');
            }

            if (in_array(CreditInst::NONE, $inst, true)) {
                throw new InvalidArgumentException('不啟用分期時不可同時指定其他分期期別');
            }
        }

        $this->options->credit = $enabled;
        $this->options->creditRed = $red;
        $this->options->creditInstallment = $inst;

        return $this;
    }

    /**
     * 3D 安全驗證
     *
     * 若商店已開通 Passkey，將優先使用 Passkey 驗證，
     * 不適用時則改用一般 3D 驗證。
     *
     * 請一併設定 ReturnURL 及 NotifyURL。
     *
     * @param  bool  $enabled  是否要求使用 3D 驗證，設為 false 時依商店設定判斷
     */
    public function with3DSecure(bool $enabled = true): self
    {
        $this->options->threeDSecure = $enabled;

        return $this;
    }

    /**
     * 信用卡記憶卡號及信箱
     *
     * 付款人可在付款頁選擇是否記憶卡號。若未呼叫 `disableEmailModify()`，也可一併記憶信箱。
     *
     * @param  string  $identifier  付款人識別碼，例如會員編號或 Email。最多 20 個字元，限英文字母、數字、「.」、「_」、「@」、「-」。
     * @param  CreditRememberDemand|null  $demand  指定付款人信用卡快速結帳必填欄位設定
     */
    public function withCreditRemember(string $identifier, ?CreditRememberDemand $demand = null): self
    {
        $this->options->creditRememberIdentifier = $identifier;
        $this->options->creditRememberDemand = $demand;

        return $this;
    }

    /**
     * WebATM 支付
     */
    public function withWebAtm(bool $enabled = true): self
    {
        $this->options->webAtm = $enabled;

        return $this;
    }

    /**
     * ATM 轉帳
     */
    public function withAtmTransfer(bool $enabled = true): self
    {
        $this->options->atmTransfer = $enabled;

        return $this;
    }

    /**
     * 轉帳銀行
     *
     * WebATM 與 ATM 轉帳可供付款人選擇轉帳銀行，將顯示於 MPG 頁上。為共用此參數值，無法個別分開指定。
     *
     * 使用陣列指定 1 個以上的銀行，例如：`[AtmBank::BOT, AtmBank::HNCB]`。
     *
     * 若未設定此參數，則預設會顯示所有銀行選項。
     *
     * @param  AtmBank|list<AtmBank>  $bank  轉帳銀行
     *
     * @throws InvalidArgumentException
     */
    public function withAtmBank(AtmBank|array $bank): self
    {
        if (is_array($bank) && count($bank) > 1 && in_array(AtmBank::ALL, $bank, true)) {
            throw new InvalidArgumentException('顯示所有銀行時不可同時指定其他轉帳銀行。');
        }

        $this->options->bank = $bank;

        return $this;
    }

    /**
     * 智慧 ATM 2.0：設定付款人的匯款銀行代碼與帳號。
     *
     * 固定帳號（KGI_FIXED、ALL_FIXED）須提供銀行代碼與帳號，可修改的模式則可分別預填。
     * 選擇 NONE 會關閉並清除匯款資料。
     *
     * @throws InvalidArgumentException
     */
    public function withAtmSource(AtmSourceType $type, ?string $bankId = null, ?string $accountNo = null): self
    {
        if (($type === AtmSourceType::KGI_FIXED || $type === AtmSourceType::ALL_FIXED) &&
            (trim($bankId ?? '') === '' || trim($accountNo ?? '') === '')
        ) {
            throw new InvalidArgumentException('指定固定匯款帳號時，銀行代碼與帳號皆為必填。');
        }

        $this->options->sourceType = $type;
        $this->options->sourceBankId = $type === AtmSourceType::NONE ? null : $bankId;
        $this->options->sourceAccountNo = $type === AtmSourceType::NONE ? null : $accountNo;

        return $this;
    }

    /**
     * 信用卡 國民旅遊卡
     *
     * @param  NTCBLocate  $locate  旅遊地區，可使用地區請參考 `\Ycs77\NewebPay\Enums\NTCBLocate` 類別
     * @param  string  $startDate  國民旅遊卡起始日期
     * @param  string  $endDate  國民旅遊卡結束日期
     */
    public function withNationalTravelCard(NTCBLocate $locate, string $startDate, string $endDate): self
    {
        $this->options->nationalTravelCard = true;
        $this->options->nationalTravelCardLocate = $locate;
        $this->options->nationalTravelCardStartDate = $startDate;
        $this->options->nationalTravelCardEndDate = $endDate;

        return $this;
    }

    /**
     * Apple Pay
     */
    public function withApplePay(bool $enabled = true): self
    {
        $this->options->applePay = $enabled;

        return $this;
    }

    /**
     * Google Pay
     */
    public function withGooglePay(bool $enabled = true): self
    {
        $this->options->googlePay = $enabled;

        return $this;
    }

    /**
     * Samsung Pay
     */
    public function withSamsungPay(bool $enabled = true): self
    {
        $this->options->samsungPay = $enabled;

        return $this;
    }

    /**
     * LINE Pay
     *
     * @param  bool  $enabled  是否啟用 LINE Pay 支付
     * @param  string|null  $imageUrl  產品圖檔連結網址。此連結的圖檔將顯示於 LINE Pay 付款前的產品圖片區，
     *                                 若無產品圖檔連結網址，會使用藍新系統預設圖檔。圖片尺寸建議使用 84*84 像素。
     */
    public function withLinePay(bool $enabled = true, ?string $imageUrl = null): self
    {
        $this->options->linePay = $enabled;
        $this->options->linePayImageUrl = $imageUrl;

        return $this;
    }

    /**
     * TWQR／簡單付電子錢包支付
     *
     * @param  int|null  $lifetime  QR Code 有效秒數，預設為 300 秒，最長 31 天（2678400 秒）。
     */
    public function withTwqr(bool $enabled = true, ?int $lifetime = null): self
    {
        $this->options->twqr = $enabled;
        $this->options->twqrLifetime = $lifetime;

        return $this;
    }

    /**
     * 銀聯卡支付
     */
    public function withUnionPay(bool $enabled = true): self
    {
        $this->options->unionPay = $enabled;

        return $this;
    }

    /**
     * 美國運通卡
     */
    public function withAmericanExpress(bool $enabled = true): self
    {
        $this->options->americanExpress = $enabled;

        return $this;
    }

    /**
     * 玉山 Wallet
     */
    public function withEsunWallet(bool $enabled = true): self
    {
        $this->options->esunWallet = $enabled;

        return $this;
    }

    /**
     * 台灣 Pay
     */
    public function withTaiwanPay(bool $enabled = true): self
    {
        $this->options->taiwanPay = $enabled;

        return $this;
    }

    /**
     * 固定顯示電子支付 QR Code
     *
     * 適用於 LINE Pay、玉山 Wallet、台灣 Pay，不會啟用這些付款方式。
     * 設為 false 時依裝置自動選擇：行動裝置開啟對應 App，桌面瀏覽器顯示 QR Code。
     */
    public function withWalletQRCode(): self
    {
        $this->options->walletDisplayMode = WalletDisplayMode::QR_CODE;

        return $this;
    }

    /**
     * BitoPro
     *
     * 支援泰達幣（USDT）、USD Coin（USDC）
     *
     * 當該筆訂單金額小於 100 元或超過 49,999 元時，
     * 即使此參數設定為啟用，MPG 付款頁面仍不會顯示此支付方式選項。
     */
    public function withBitoPro(bool $enabled = true): self
    {
        $this->options->bitoPro = $enabled;

        return $this;
    }

    /**
     * 簡單付微信支付
     */
    public function withEzPayWeChat(bool $enabled = true): self
    {
        $this->options->ezPayWeChat = $enabled;

        return $this;
    }

    /**
     * 簡單付支付寶
     */
    public function withEzPayAlipay(bool $enabled = true): self
    {
        $this->options->ezPayAlipay = $enabled;

        return $this;
    }

    /**
     * 超商代碼繳費支付
     */
    public function withCvsCode(bool $enabled = true): self
    {
        $this->options->cvsCode = $enabled;

        return $this;
    }

    /**
     * 條碼繳費支付
     */
    public function withBarcode(bool $enabled = true): self
    {
        $this->options->barcode = $enabled;

        return $this;
    }

    /**
     * AFTEE 先享後付
     *
     * 啟用 AFTEE 先享後付時，必須透過 `withItem()` 或 `withItems()` 提供訂單細項。
     *
     * @param  bool  $enabled  是否啟用 AFTEE 支付
     * @param  AfteeInst|list<AfteeInst>  $inst  分期設定（需另外申請），使用陣列可開啟多種分期，例如：`[AfteeInst::P3, AfteeInst::P6]`
     * @param  int|DateTimeInterface|null  $expireTime  交易有效時間，建議使用 `Carbon::now()->addMinutes(...)`（亦支援整數分鐘數或 `DateTimeInterface`），有效範圍為 1～24 小時
     *
     * @throws InvalidArgumentException
     */
    public function withAftee(
        bool $enabled = true,
        AfteeInst|array $inst = AfteeInst::NONE,
        int|DateTimeInterface|null $expireTime = null,
    ): self {
        if (is_array($inst) && count($inst) > 1 &&
            (in_array(AfteeInst::ALL, $inst, true) || in_array(AfteeInst::NONE, $inst, true))
        ) {
            throw new InvalidArgumentException('AFTEE 啟用全部分期或不啟用分期時，不可同時指定其他分期期別。');
        }

        $this->options->aftee = $enabled;
        $this->options->afteeInstallment = $inst;
        $this->options->afteeExpireTime = $expireTime;

        return $this;
    }

    /**
     * 大哥付你分期（OPPAY）
     *
     * 啟用大哥付你分期時，必須透過 `withItem()` 或 `withItems()` 提供訂單細項。
     *
     * @param  bool  $enabled  是否啟用大哥付你分期支付
     * @param  OppayFeePayer  $feePayer  手續費負擔方，預設為消費者負擔（`OppayFeePayer::CONSUMER`）
     */
    public function withOppay(
        bool $enabled = true,
        OppayFeePayer $feePayer = OppayFeePayer::CONSUMER,
    ): self {
        $this->options->oppay = $enabled ? $feePayer : null;

        return $this;
    }

    /**
     * BNPL 請款方式
     *
     * 適用於 AFTEE 先享後付與大哥付你分期，API 設定優先於商店後台設定。
     */
    public function withBNPLCapture(BNPLCaptureMode $mode): self
    {
        $this->options->bnplCapture = $mode;

        return $this;
    }

    /**
     * 物流搭配付款方式
     */
    public function withLogisticsPayment(CVSCOM $cvscom): self
    {
        $this->options->cvscom = $cvscom;

        return $this;
    }

    /**
     * 物流型態
     *
     * 預設值情況說明：
     * 1. 系統優先啟用［B2C 大宗寄倉］。
     * 2. 若商店設定中未啟用［B2C 大宗寄倉］，則系統將會啟用［C2C 店到店］。
     * 3. 若商店設定中，［B2C 大宗寄倉］與［C2C 店到店］皆未啟用，則支付頁面中將不會出現物流選項。
     */
    public function withLogisticsType(LgsType $lgsType): self
    {
        $this->options->lgsType = $lgsType;

        return $this;
    }

    public function submit(): Response
    {
        return $this->sendFormRedirectRequest();
    }
}
