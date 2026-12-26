# 金流流程測試

測試中一律使用測試商店設定與假資料，不要放入正式環境金鑰。

## 1. 模擬後端 HTTP API

以 `NewebPay::fake()` 傳入實際呼叫對應的 `Result` 類別，再以 `NewebPay::assertSent()` 驗證送出的選項：

```php
use Ycs77\NewebPay\Facades\NewebPay;
use Ycs77\NewebPay\Options\Trade\QueryOptions;
use Ycs77\NewebPay\Resources\PaymentQuery;
use Ycs77\NewebPay\Results\Trade\QueryResult;

NewebPay::fake([
    QueryResult::make([
        'Status' => 'SUCCESS',
        'Message' => '查詢成功',
        'Result' => [
            'MerchantID' => 'TestMerchantID',
            'MerchantOrderNo' => 'Order001',
            'TradeNo' => '23061500000000000',
            'Amt' => 1050,
            'TradeStatus' => '1',
            'PaymentType' => 'CREDIT',
        ],
    ]),
]);

$result = NewebPay::query()->withOrder('Order001')->withAmount(1050)->get();

NewebPay::assertSent(PaymentQuery::class, 'query', function (QueryOptions $options) {
    return $options->orderNo === 'Order001' && $options->amount === 1050;
});
```

### `assertSent()` 資源與動作對照表

| 功能 | Resource 類別（`Ycs77\NewebPay\Resources\*`） | Action | 對應 Result 類別（`Ycs77\NewebPay\Results\*`） |
| --- | --- | --- | --- |
| 單筆交易查詢 | `PaymentQuery::class` | `'query'` | `Trade\QueryResult` |
| 信用卡取消授權 | `CreditCard::class` | `'reverse'` | `CreditCard\ReverseResult` |
| 信用卡請款／取消請款 | `CreditCard::class` | `'capture'` | `CreditCard\CaptureResult` |
| 信用卡退款／取消退款 | `CreditCard::class` | `'refund'` | `CreditCard\RefundResult` |
| 電子錢包退款 | `EWallet::class` | `'refund'` | `EWallet\RefundResult` |
| BNPL 請款 | `BNPL::class` | `'capture'` | `BNPL\CaptureResult` |
| BNPL 取消交易／退款 | `BNPL::class` | `'refund'` | `BNPL\RefundResult` |
| 查詢定期定額委託 | `Period::class` | `'query'` | `Period\QueryResult` |
| 修改定期定額狀態 | `Period::class` | `'alterStatus'` | `Period\AlterStatusResult` |
| 修改定期定額內容 | `Period::class` | `'alter'` | `Period\AlterResult` |

## 2. 測試 HTML 表單付款（`submit()`）

MPG（`NewebPay::payment()->submit()`）與定期定額建立（`NewebPay::period()->create()->submit()`）只會產出跳轉表單、不會發送 HTTP 請求，不適用 `NewebPay::fake()`。測試應對付款路由發送請求，斷言回應包含藍新付款網址與加密欄位（`MerchantID`、`TradeInfo`、`TradeSha` 或 `PostData_`）。

## 3. 測試 Callback 與 Notify

建立包含加密 `TradeInfo` 與合法 `TradeSha` 的 POST 請求（或在單元測試中 mock `Crypto::hashBySHA()` 與 `decryptByAES()`），傳入對應路由或解析方法驗證解析結果與應用程式處理邏輯。

定期定額通知與 CAU 信用卡更新通知同樣屬於傳入請求，不走 `NewebPay::fake()`。測試 CAU 時可模擬 `Crypto::decryptByAES()` 回傳含 `Message`、`Result`（不含 `Status`）的資料，分別驗證續卡與停卡情境。
