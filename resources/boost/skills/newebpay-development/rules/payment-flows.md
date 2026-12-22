# 付款流程

## MPG 一次性付款

MPG 付款會回傳一個自動送出的 HTML form，瀏覽器隨後 POST 至藍新付款頁。Route 必須直接回傳 `submit()` 的結果，不要期待它會回傳 JSON 或交易結果。

```php
use Ycs77\NewebPay\Facades\NewebPay;

Route::post('/pay', function () {
    return NewebPay::payment()
        ->withOrder('Order'.time())
        ->withAmount(120)
        ->withItemDescription('我的商品')
        ->withEmail('customer@example.com')
        ->withCredit()
        ->withReturnUrl('/pay/callback')
        ->withNotifyUrl('/pay/notify')
        ->submit();
});
```

付款方式預設全數關閉，必須以 `withCredit()`、`withAtmTransfer()`、`withWebAtm()`、`withLinePay()`、`withCvsCode()` 或其他對應 `with…()` 方法明確開啟。信用卡分期、銀行與物流選項使用套件提供的 Enum。

### 3D 安全驗證

- 呼叫 `with3DSecure(bool $enabled = true)` 可要求該筆交易使用 3D 安全驗證（商店已開通 Passkey 時優先使用 Passkey，不適用時改用一般 3D 驗證）。
- 未呼叫或傳入 `false` 時，依藍新商店後台設定決定（並非強制關閉 3D 驗證）；呼叫時不會自動啟用 `withCredit()`。
- 啟用時請一併設定 `withReturnUrl()` 與 `withNotifyUrl()`，或於藍新後台設定 API 應用 URL。

### 信用卡記憶卡號及信箱

- 呼叫 `withCreditRemember($identifier)` 讓付款人選擇是否記憶卡號。同一商店的同一付款人應沿用相同的 `TokenTerm`，不同商店不可共用。限 20 個字元以內，可用英文字母、數字、`.`、`_`、`@`、`-`。
- `withEmail()` 只設定通知信箱。付款頁須有 `TokenTerm` 且允許修改信箱（預設），付款人才能一併勾選記憶信箱。交易成功後，藍新會記住付款頁最後使用的信箱。
- `disableEmailModify()` 會隱藏記憶信箱選項，不影響記憶卡號或已記憶的信箱。
- 第二個參數 `$demand` 使用 `CreditRememberDemand`，預設必填到期日與安全碼。銀聯卡及美國運通卡僅支援 `EXPIRATION_DATE_AND_CVC` 和 `CVC`。

### 電子支付 QR Code

- LINE Pay、玉山 Wallet、台灣 Pay 預設依裝置選擇：行動裝置開啟對應 App，桌面瀏覽器顯示 QR Code。
- 呼叫 `withWalletQRCode()` 可讓所有裝置固定顯示 QR Code。付款方式仍須以 `withLinePay()`、`withEsunWallet()` 或 `withTaiwanPay()` 另行啟用。

### TWQR

- 呼叫 `withTwqr(bool $enabled = true, ?int $lifetime = null)` 啟用或關閉 TWQR／簡單付電子錢包支付。
- `lifetime` 為 QR Code 有效秒數，未指定時由藍新預設為 300 秒，最長 31 天（2,678,400 秒）；關閉時不送出 `TWQR` 與 `TWQR_LifeTime`。

### ATM 轉帳銀行

- 使用 `withAtmBank()` 指定單一 `AtmBank` Enum 或陣列（如 `[AtmBank::BOT, AtmBank::HNCB]`）；WebATM 與 ATM 轉帳共用此設定，無法分開指定，未設定時預設顯示全部支援銀行。
- `AtmBank::KGI`（凱基銀行）僅支援 ATM 轉帳，不支援 WebATM。

### 智慧 ATM 2.0

- 搭配 `withAtmTransfer()` 呼叫 `withAtmSource(AtmSourceType $type, ?string $bankId = null, ?string $accountNo = null)`。
- `KGI_FIXED`／`KGI_EDITABLE` 僅支援凱基且匯款帳號必填；`ALL_FIXED`／`ALL_EDITABLE` 支援台銀、華南、凱基，僅選擇凱基時顯示匯款帳號；`NONE` 關閉並清除匯款資料。
- `*_FIXED` 必傳 `bankId` 與 `accountNo`（不可修改）；`*_EDITABLE` 選填，有帶值會預填於付款頁（可修改）。
- 商店已開通「繳費帳號必填設定」時，必填且僅能使用 `KGI_FIXED` 或 `KGI_EDITABLE`。

### 訂單細項

- 啟用 AFTEE 先享後付、大哥付你分期時，必須提供訂單細項。
- 單筆用 `withItem(name: '商品', amount: 100, type: ItemType::PRODUCT, orderNo: 'Item001')`；批次用 `withItems()`，每筆陣列使用相同鍵名，皆為追加。`ItemType` 位於 `Ycs77\NewebPay\Enums`。
- `amount` 可正可負，加總須等於 `withAmount()` 的訂單總金額；同一訂單內的品項 `orderNo` 不得重複。
- 仍需設定 `withAmount()` 與 `withItemDescription()`；品項直接傳原始資料，JSON 與加密由套件處理。
- LINE Pay 加贈點數活動：提供 `linePayActiveCode`，搭配 `linePayActiveAmount`（定率銷售金額）或 `linePayActiveQuantity`（定額組合數量）。兩者預設為 `0`，設定活動時恰好一個大於 `0`，另一個維持 `0`。

### AFTEE 先享後付

- 呼叫 `withAftee(bool $enabled = true, AfteeInst|array $inst = AfteeInst::NONE, int|DateTimeInterface|null $expireTime = null)` 啟用；啟用時必須透過 `withItem()` 或 `withItems()` 提供訂單細項（套件不預先驗證，由藍新檢查）。
- `inst` 接受 `AfteeInst` 或其陣列（分期需另外申請）；預設 `AfteeInst::NONE` 為一般支付。
- `expireTime` 建議使用 `Carbon::now()->addMinutes(...)`（亦支援 `DateTimeInterface` 或整數分鐘數），有效範圍為 1～24 小時；不要使用 `withExpireTime()`。

### 大哥付你分期（OPPAY）與 BNPL 請款方式

- 呼叫 `withOppay(bool $enabled = true, OppayFeePayer $feePayer = OppayFeePayer::CONSUMER)` 啟用；啟用時必須透過 `withItem()` 或 `withItems()` 提供訂單細項（套件不預先驗證，由藍新檢查）。
- `feePayer` 預設為 `OppayFeePayer::CONSUMER`（消費者負擔手續費），亦可設為 `OppayFeePayer::MERCHANT`（商店負擔手續費）；傳入 `false` 時不送出 `OPPAY`。
- 呼叫 `withBNPLCapture(BNPLCaptureMode $mode)` 指定 BNPL 共用請款方式（`DEFAULT` 依商店後台設定、`AUTO` 自動請款、`MANUAL` 手動請款），同時適用於 AFTEE 與 OPPAY。

## callback 與 notify

- 即時付款完成後可導回 `ReturnURL`；ATM、超商等非即時付款以 `NotifyURL` 通知。
- 同時設定兩者時，callback 只處理使用者看到的成功或失敗畫面。
- 訂單付款、履約與定期授權等業務邏輯放在 notify，避免使用者重複返回時重複處理。

```php
use Illuminate\Http\Request;
use Ycs77\NewebPay\Facades\NewebPay;

Route::post('/pay/callback', function (Request $request) {
    $result = NewebPay::result($request);

    return redirect('/pay')->with(
        $result->isSuccess() ? 'success' : 'error',
        $result->isSuccess() ? '付款成功' : $result->message(),
    );
});

Route::post('/pay/notify', function (Request $request) {
    $result = NewebPay::result($request);

    if ($result->isFail()) {
        return;
    }

    // 依 $result->orderNo() 與 $result->tradeNo() 更新應用程式訂單。
});
```

## 外部 POST 路由

藍新不會帶 Laravel CSRF token。由藍新 POST 的 callback、notify、customer 與定期定額 callback／notify 路由，都必須排除 CSRF：

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->preventRequestForgery(except: [
        '/pay/callback',
        '/pay/notify',
        '/pay/customer',
        '/pay/period/callback',
        '/pay/period/notify',
    ]);
})
```

## 其他付款操作

查詢、信用卡操作、電子錢包退款與 BNPL 請退款會直接取得 Result：

| 操作 | 使用方式 |
| --- | --- |
| 取消授權 | `NewebPay::creditCard()->reverse()->…->send()` |
| 請款 | `NewebPay::creditCard()->capture()->…->send()` |
| 取消請款 | `NewebPay::creditCard()->capture()->reverse()->…->send()` |
| 信用卡退款 | `NewebPay::creditCard()->refund()->…->send()` |
| 取消退款 | `NewebPay::creditCard()->refund()->reverse()->…->send()` |
| 電子錢包退款（TWQR） | `NewebPay::eWallet()->refund()->withTwqr()->…->send()` |
| BNPL 請款（AFTEE、OPPAY） | `NewebPay::bnpl()->capture()->withAftee()->…->send()` 或 `withOppay()` |
| BNPL 取消交易／退款（AFTEE、OPPAY） | `NewebPay::bnpl()->refund()->withAftee()->…->send()` 或 `withOppay()` |

```php
$result = NewebPay::query()
    ->withOrder('Order001')
    ->withAmount(1050)
    ->get();

$refund = NewebPay::creditCard()
    ->refund()
    ->withOrder('Order001')
    ->withAmount(1050)
    ->send();

$eWalletRefund = NewebPay::eWallet()
    ->refund()
    ->withTwqr()
    ->withOrder('Order001')
    ->withAmount(100)
    ->send();

$bnplCapture = NewebPay::bnpl()
    ->capture()
    ->withAftee()
    ->withOrder('Order001')
    ->withAmount(1050)
    ->send();

$bnplRefund = NewebPay::bnpl()
    ->refund()
    ->withAftee()
    ->withOrder('Order001')
    ->withAmount(1050)
    ->withReason('消費者申請退款')
    ->send();
```

信用卡操作可用商店訂單編號或藍新交易序號查找交易，但兩者只能擇一。電子錢包退款目前僅支援 TWQR（須呼叫 `withTwqr()`），僅接受商店訂單編號，支援多次部分退款且一經發動無法取消。BNPL 請款與取消交易／退款支援 AFTEE（`withAftee()`）與大哥付你分期（`withOppay()`），僅接受商店訂單編號；取消與退款共用 `refund()`（須提供 `withReason()`），並透過 `refundType()`（`BNPLRefundType::CANCEL` 或 `BNPLRefundType::REFUND`）區分實際結果。定期定額建立同樣回傳付款表單；設定週期與期數後再 `submit()`。
