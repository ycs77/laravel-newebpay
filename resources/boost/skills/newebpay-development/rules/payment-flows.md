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

### 電子支付 QR Code

- LINE Pay、玉山 Wallet、台灣 Pay 預設依裝置選擇：行動裝置開啟對應 App，桌面瀏覽器顯示 QR Code。
- 呼叫 `withWalletQRCode()` 可讓所有裝置固定顯示 QR Code。付款方式仍須以 `withLinePay()`、`withEsunWallet()` 或 `withTaiwanPay()` 另行啟用。

### 訂單細項

- 啟用 AFTEE 先享後付、大哥付你分期時，必須提供訂單細項。
- 單筆用 `withItem(name: '商品', amount: 100, type: ItemType::PRODUCT, orderNo: 'Item001')`；批次用 `withItems()`，每筆陣列使用相同鍵名，皆為追加。`ItemType` 位於 `Ycs77\NewebPay\Enums`。
- `amount` 可正可負，加總須等於 `withAmount()` 的訂單總金額；同一訂單內的品項 `orderNo` 不得重複。
- 仍需設定 `withAmount()` 與 `withItemDescription()`；品項直接傳原始資料，JSON 與加密由套件處理。
- LINE Pay 加贈點數活動：提供 `linePayActiveCode`，搭配 `linePayActiveAmount`（定率銷售金額）或 `linePayActiveQuantity`（定額組合數量）。兩者預設為 `0`，設定活動時恰好一個大於 `0`，另一個維持 `0`。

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

查詢與信用卡操作會直接取得 Result：

| 操作 | 使用方式 |
| --- | --- |
| 取消授權 | `NewebPay::creditCard()->reverse()->…->send()` |
| 請款 | `NewebPay::creditCard()->capture()->…->send()` |
| 取消請款 | `NewebPay::creditCard()->capture()->reverse()->…->send()` |
| 退款 | `NewebPay::creditCard()->refund()->…->send()` |
| 取消退款 | `NewebPay::creditCard()->refund()->reverse()->…->send()` |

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
```

信用卡操作可用商店訂單編號或藍新交易序號查找交易，但兩者只能擇一。定期定額建立同樣回傳付款表單；設定週期與期數後再 `submit()`。
