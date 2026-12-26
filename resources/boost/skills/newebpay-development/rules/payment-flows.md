# 付款流程與後端 API 操作

金額一律使用整數（`int`），所有 Enum 皆位於 `Ycs77\NewebPay\Enums`。

## 1. MPG 一次性付款（`submit()`）

`NewebPay::payment()->…->submit()` 會回傳自動送出的 HTML 表單 `Response`，讓瀏覽器 POST 跳轉至藍新付款頁，請由路由或 Controller 直接回傳。

```php
use Ycs77\NewebPay\Facades\NewebPay;

Route::post('/pay', function () {
    return NewebPay::payment()
        ->withOrder('Order001') // 示範用，實際串接時請使用商店內唯一的訂單編號
        ->withAmount(120)
        ->withItemDescription('商品名稱')
        ->withEmail('customer@example.com')
        ->withCredit()
        ->withReturnUrl('/pay/callback')
        ->withNotifyUrl('/pay/notify')
        ->submit();
});
```

未以 API 指定任何付款方式時，藍新會依商店後台設定顯示付款方式；若要限定本次交易可使用的付款方式，透過對應的 `with*()` 方法指定。

### 信用卡與相關功能

- `withCredit(bool $enabled = true, bool $red = false, CreditInst|array $inst = CreditInst::NONE)`：
  - `$enabled` 控制一次付清（`CREDIT`）、`$red` 控制紅利折抵（`CreditRed`）、`$inst` 控制分期（`InstFlag`），三者可獨立啟用（例如 `withCredit(enabled: false, inst: CreditInst::P3)` 只開 3 期分期、不開一次付清）。
  - `CreditInst` 選項：`NONE`、`ALL`、`P3`、`P6`、`P8`（限閘道商店）、`P12`、`P18`、`P24`、`P30`。
  - `inst` 可傳單一 `CreditInst` 或陣列；將 `CreditInst::ALL` 或 `CreditInst::NONE` 與其他期別混用會拋出 `InvalidArgumentException`。
- `with3DSecure(bool $enabled = true)`：要求使用 3D 安全驗證（商店已開通 Passkey 時優先使用 Passkey）。未呼叫或傳 `false` 時依藍新後台設定；呼叫此方法不會自動啟用 `withCredit()`。啟用時請同時設定 `ReturnURL` 與 `NotifyURL`。
- `withCreditRemember(string $identifier, ?CreditRememberDemand $demand = null)`：啟用記憶卡號（`TokenTerm`，最多 20 字元，限英數字及 `.`、`_`、`@`、`-`；同一商店同一付款人沿用相同識別碼，不同商店不可共用）。
  - 搭配 `withEmail()` 且未呼叫 `disableEmailModify()` 時，付款人可一併記憶信箱；呼叫 `disableEmailModify()` 只隱藏記憶信箱，不影響記憶卡號。
  - 商店已啟用 Passkey 且付款頁包含持卡人姓名與電話欄位時，付款人同意且交易成功後會一併記憶姓名與電話；後續使用相同 `TokenTerm` 交易且付款頁需填寫相關欄位時，會自動帶入部分遮罩後的資料。
  - `$demand` 預設 `EXPIRATION_DATE_AND_CVC`；銀聯卡與美國運通卡僅支援 `EXPIRATION_DATE_AND_CVC` 與 `CVC`。

### ATM／WebATM／智慧 ATM 2.0

- `withWebAtm()` / `withAtmTransfer()`：分別啟用 WebATM 與 ATM 轉帳。
- `withAtmBank(AtmBank|array $bank)`：WebATM 與 ATM 共用銀行清單（`BOT`、`HNCB`、`KGI`；`KGI` 僅支援 ATM 轉帳）。顯示所有銀行時省略此設定或單獨指定 `AtmBank::ALL`。
- `withAtmSource(AtmSourceType $type, ?string $bankId = null, ?string $accountNo = null)`：智慧 ATM 2.0（搭配 `withAtmTransfer()`）。
  - `KGI_FIXED`、`ALL_FIXED` 必傳非空的 `bankId` 與 `accountNo`（缺少會拋出 `InvalidArgumentException`）。
  - `KGI_EDITABLE`、`ALL_EDITABLE` 選填，有帶值會在付款頁預填並允許付款人修改。
  - `NONE` 關閉並清除匯款來源設定。
  - 已開通「繳費帳號必填設定」的商店，必用 `KGI_FIXED` 或 `KGI_EDITABLE`。

### 行動支付、電子錢包、加密貨幣與超商

- 行動支付與其他卡片：`withApplePay()`、`withGooglePay()`、`withSamsungPay()`、`withUnionPay()`、`withAmericanExpress()`、`withNationalTravelCard(NTCBLocate $locate, string $startDate, string $endDate)`。
- 電子錢包：`withLinePay(bool $enabled = true, ?string $imageUrl = null)`（`imageUrl` 支援 JPG/PNG，建議 84x84）、`withEsunWallet()`、`withTaiwanPay()`、`withTwqr(bool $enabled = true, ?int $lifetime = null)`（`lifetime` 單位秒，預設 300，上限 2,678,400）、`withEzPayWeChat()`、`withEzPayAlipay()`、`withBitoPro()`。
- `withWalletQRCode()`：讓 LINE Pay、玉山 Wallet、台灣 Pay 在所有裝置固定顯示 QR Code（各錢包仍須另行啟用）。
- 超商與物流：`withCvsCode()`、`withBarcode()`、`withLogisticsPayment(CVSCOM $cvscom)`、`withLogisticsType(LgsType $type)`。

### BNPL 與訂單細項（`OrderDetail`）

- `withItem(name, amount, type: ItemType, orderNo, linePayActiveCode?, linePayActiveAmount?, linePayActiveQuantity?)` / `withItems(array $items)`：追加品項。
  - 啟用 AFTEE 或 OPPAY 時必填訂單細項。
  - 各品項 `amount`（可正可負）加總須等於 `withAmount()`，同一訂單內 `orderNo` 不可重複；仍須呼叫 `withAmount()` 與 `withItemDescription()`。
  - LINE Pay 加贈點數活動：提供 `linePayActiveCode`，並於 `linePayActiveAmount`（定率銷售金額）或 `linePayActiveQuantity`（定額組合數量）中恰設一個大於 `0`。
- `withAftee(bool $enabled = true, AfteeInst|array $inst = AfteeInst::NONE, int|DateTimeInterface|null $expireTime = null)`：分期功能為申請制，商店僅開通一般支付時維持預設 `AfteeInst::NONE`；`NONE` 與 `ALL` 不可與其他期別混用。`expireTime` 支援分鐘數或 `DateTimeInterface`（有效範圍 1～24 小時），請使用此參數而非 `withExpireTime()`。
- `withOppay(bool $enabled = true, OppayFeePayer $feePayer = OppayFeePayer::CONSUMER)`：指定消費者或商店負擔手續費。
- `withBNPLCapture(BNPLCaptureMode $mode)`：AFTEE 與 OPPAY 共用的請款模式（`DEFAULT`、`AUTO`、`MANUAL`）。

### 繳費期限與其他選項

- `withExpireDate(int|string|DateTimeInterface $date)`（非即時支付，最長 180 天）與 `withExpireTime(int|string|DateTimeInterface $time)`（超商代碼須保留 >= 1 小時，凱基 ATM >= 5 分鐘，預設 `23:59:59`）：
  - 支援天數／分鐘數與日期時間字串或 `DateTimeInterface` 混合輸入；設定整數分鐘數跨日時會自動進位日期。
  - 傳入空字串 `''` 會正規化為 `null`（套用藍新預設值）。
- `withTradeLimit(int $limit)`（60～900 秒，`0` 不限制）、`withOrderComment(string $comment)`（最多 300 字）。

## 2. 後端 HTTP API 操作

以下方法會直接發送 HTTP 請求並回傳對應 `Result`（API 錯誤時拋出 `NewebPayException`）：

| 操作 | 呼叫方式 | 注意事項 |
| --- | --- | --- |
| 單筆交易查詢 | `NewebPay::query()->withOrder($no)->withAmount($amt)->get()` | 複合式商店加呼叫 `->forCompositeStore()` |
| 信用卡取消授權 | `NewebPay::creditCard()->reverse()->withOrder($no)\|withTrade($tradeNo)->withAmount($amt)->send()` | `withOrder()` 與 `withTrade()` 二擇一，不可同時設定 |
| 信用卡請款／取消請款 | `NewebPay::creditCard()->capture()->withOrder($no)\|withTrade($tradeNo)->withAmount($amt)[->reverse()]->send()` | 加上 `->reverse()` 為取消請款 |
| 信用卡退款／取消退款 | `NewebPay::creditCard()->refund()->withOrder($no)\|withTrade($tradeNo)->withAmount($amt)[->reverse()]->send()` | 加上 `->reverse()` 為取消退款 |
| 電子錢包退款 | `NewebPay::eWallet()->refund()->with<Wallet>()->withOrder($no)->withAmount($amt)->send()` | 僅用商店訂單編號，發動後無法取消（見下方 6 種錢包） |
| BNPL 請款 | `NewebPay::bnpl()->capture()->withAftee()\|withOppay()->withOrder($no)->withAmount($amt)->send()` | 限整筆請款，僅用商店訂單編號 |
| BNPL 取消交易／退款 | `NewebPay::bnpl()->refund()->withAftee()\|withOppay()->withOrder($no)->withAmount($amt)->withReason($reason)->send()` | 原因必填，最多 100 字。實際取消／退款狀態與可退餘額依[交易查詢結果](results-and-callbacks.md)判讀 |

### 電子錢包退款付款方式

在 `NewebPay::eWallet()->refund()` 上擇一呼叫：
- `withEsunWallet()`（`ESUNWALLET`）
- `withLinePay()`（`LINEPAY`）
- `withTaiwanPay()`（`TAIWANPAY`）——僅支援全額退款，退款金額須等於原訂單金額
- `withTwqr()`（`TWQR`）
- `withEzPayAlipay()`（`EZPALIPAY`）
- `withEzPayWeChat()`（`EZPWECHAT`）

## 3. 信用卡定期定額委託（`NewebPay::period()`）

- **建立委託**（透過 `submit()` 回傳自動送出 HTML 表單 `Response`）：設定 `withOrder()`、`withAmount()`、`withItemDescription()`、`withEmail()`、`withReturnUrl()`、`withNotifyUrl()`、擇一週期（`everyFewDays(2..999)`、`weekly(1..7)`、`monthly(1..31)`、`yearly($month, $day)`）、期數（`times(1..99)` 或已申請 CAU 服務時使用 `unlimitedTimes()` 送 `NE`），以及選用的授權起始方式（`startWithTenDollarAuth()`、`startWithImmediateAuth()` 或 `startWithoutAuth()`；`firstChargeAt($y, $m, $d)` 僅適用於 `everyFewDays()` 搭配 `startWithoutAuth()`）。設定 `yearly(2, 29)` 時，藍新會檢核當年度是否有 2/29（無則回傳 `PER10019`），建立成功後僅在有 2/29 的年份扣款，非閏年不會順延或提前。語系僅支援繁中（預設省略）與 `LangType::EN`（全站預設 `LangType::JP` 時會略過並改用繁中，明確呼叫 `withLang(LangType::JP)` 則拋出 `InvalidArgumentException`）；定期定額不支援銀聯卡。
- **CAU 續卡與停卡**：使用申請時登記的固定網址，不是 `withNotifyUrl()`。解析方式與實測限制見 `results-and-callbacks.md`。
- **查詢委託單**（HTTP API）：`NewebPay::period()->query()->withOrder($no)->withPeriod($periodNo)->send()`。
- **修改委託狀態**（HTTP API）：`NewebPay::period()->alterStatus()->withOrder($no)->withPeriod($periodNo)->terminate()|suspend()|resume()`；終止後不可再恢復。有指定首期授權日時，在授權日當天結束前僅能終止，隔日起才可暫停、啟用或修改內容。
- **修改委託內容**（HTTP API，Version 1.2）：`NewebPay::period()->alter()->withOrder($no)->withPeriod($periodNo)` 僅設定欲異動的欄位後呼叫 `->send()`，支援 `withAmount($amt)`、週期、`times($n)`、`creditExpiredAt($year, $month)`（四位西元年與月份，須搭配修改後的總期數 `times()`）與 `withNotifyUrl($url)`。暫停或終止中的委託不可修改內容。
