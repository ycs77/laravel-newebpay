# 回傳結果、Callback／Notify 與例外處理

## 解析藍新 POST 回傳

直接將 Laravel `Request` 傳入對應解析方法，套件會自動處理雜湊驗證與 AES 解密：

| 藍新 POST 來源 | 解析方法 |
| --- | --- |
| MPG `ReturnURL` / `NotifyURL` | `NewebPay::result($request)` |
| MPG `CustomerURL`（ATM／超商取號） | `NewebPay::customer($request)` |
| 定期定額 `ReturnURL` | `NewebPay::periodResult($request)` |
| 定期定額 `NotifyURL`（每期授權通知） | `NewebPay::periodNotify($request)` |

### ReturnURL 與 NotifyURL 觸發時機與建議用途

- **即時支付**（信用卡、電子錢包、BNPL、WebATM）：付款完成後可跳轉回 `ReturnURL`，也會發送幕後通知至 `NotifyURL`。
- **非即時支付**（ATM、超商代碼／條碼／取貨付款）：消費者在藍新完成取號後才至實體通路繳費，付款完成只會透過 `NotifyURL` 通知。
- 一般建議 `ReturnURL` 用於顯示結果畫面或導頁給使用者，`NotifyURL` 用於背景處理訂單狀態更新；實際分工可依啟用的付款方式與專案需求自行調整。

### 雜湊驗證與交易狀態可信來源

- `NewebPay::result()` 與 `NewebPay::customer()` 會先檢查 `TradeInfo` / `TradeSha` 型別並驗證 `TradeSha`，缺少、非字串或驗證不符時拋出 `DecryptException`。
- `status()`、`isSuccess()`、`isFail()` 與 `$result->toArray()['Status']` 一律以解密後的 `TradeInfo.Status` 為準，不依賴未受雜湊保護的外層 POST `Status`。

## 讀取 Result 資料

一律先以 `$result->isSuccess()` 或 `$result->isFail()` 判斷結果（失敗時以 `$result->status()` 與 `$result->message()` 取得代碼與原因）。

`PaymentResult` 常用欄位：`orderNo()`、`tradeNo()`、`merchantID()`、`amount()`（`int`）、`paymentType()`（`PaymentType`）、`payTime()`（`?Carbon`）、`ip()`、`escrowBank()`。

### 依付款方式讀取細節

讀取特定付款方式的細節物件前，先呼叫對應的 `has*()` 判斷：

- `PaymentResult`：`hasCredit()` -> `credit()`、`hasAtm()` -> `atm()`、`hasStoreCode()` -> `storeCode()`、`hasStoreBarcode()` -> `storeBarcode()`、`hasLgs()` -> `lgs()`、`hasEzPay()` -> `ezPay()`、`hasEsunWallet()` -> `esunWallet()`、`hasTaiwanPay()` -> `taiwanPay()`、`hasBitoPay()` -> `bitoPay()`、`hasBNPL()` -> `BNPL()`。
  - `CreditResult` 包含 `cardBank()`（`?string`，發卡行）、`authBank()`（`AuthBank`）、`paymentMethod()`（`CreditPaymentMethod`）及分期／紅利／DCC 欄位。
- `CustomerResult`：`expireDate()` 只表示繳費截止日期（`?Carbon`，時間固定為 `00:00:00`），實際截止時間另讀 `expireTime()`（`?Carbon`，`His`），搭配 `hasAtm()`、`hasStoreCode()`、`hasStoreBarcode()`、`hasLgs()`。
- `QueryResult`：
  - `isSuccess()` 代表**查詢 API 請求成功**，不代表該筆交易已付款；請以 `tradeStatus()`（`TradeStatus` Enum，例如 `$result->tradeStatus() === TradeStatus::PAID`）判斷實際付款狀態。
  - 常用欄位：`createTime()`、`payTime()`、`fundTime()`（預計撥款日，`?Carbon`，時間固定為 `00:00:00`），搭配：
  - `hasCredit()` -> `credit()`
  - `hasPaymentStatus()` -> `paymentStatus()`：`expireDate()` 以 `Y-m-d H:i:s` 解析為 `Carbon`；另含智慧 ATM 2.0 的 `sourceBankId()`、`sourceAccountNo()`。
  - `hasLgs()` -> `lgs()`
  - `hasDigitalWallet()` -> `digitalWallet()`：涵蓋 `LINEPAY`、`ESUNWALLET`、`TAIWANPAY`、`TWQR`、`EZPALIPAY`、`EZPWECHAT`。`backBalance()` 回傳 `?int`（LINE Pay 不支援，回傳 `null`）；`paymentMethod()` 已將藍新查詢回傳的 `EZALIPAY`／`EZWECHAT` 映射為 `PaymentType::EZPALIPAY`／`EZPWECHAT`。
  - `hasBNPL()` -> `BNPL()`：請退款狀態使用 `BNPLCaptureStatus` 與 `BNPLRefundStatus`。
- 定期定額 Result（日期與時間 getter 皆回傳 `Carbon` / `?Carbon`）：
  - `Period\CreateResult`（`periodResult()`）：不授權模式（模式 3）建立時不會回傳刷卡欄位，`authTime()`、`tradeNo()`、`cardNo()`、`authCode()`、`respondCode()`、`authBank()`、`paymentMethod()` 皆為可空。
  - `Period\NotifyResult`（`periodNotify()`）：`orderNo()` 讀原始商店訂單編號（`MerchantOrderNo`），`periodOrderNo()` 讀每期自訂單號（`OrderNo`，如 `Order001_2`），`respondCode()` 讀銀行回應碼（`'00'` 代表成功）；`authBank()` 為可空。
  - `Period\QueryResult`（`period()->query()->send()`）：`isSuccess()` 僅代表**查詢 API 請求成功**，請以 `periodStatus()`（`PeriodQueryStatus` Enum：`PENDING`、`ACTIVE`、`FAILED`、`TERMINATED`、`EXPIRED`、`SUSPENDED`）判斷委託單狀態。
  - `Period\AlterResult`（`period()->alter()->send()`）：未異動欄位可為 `null`；`notifyUrl()` 在藍新回傳 `"-"` 時轉為 `null`。

### Enum 取值規則

Enum getter 以 `->value` 取得原始代碼，以 `->label()` 取得繁體中文名稱（如 `$result->paymentType()->label()`）。必要欄位遇到未知代碼會拋出 `ValueError`；可選的 `EzPayResult::channelId()` 缺值回傳 `null`（顯示名稱用 `channelId()?->label()`）。

## 例外處理

| 例外類別 | 觸發時機 | 常用方法 |
| --- | --- | --- |
| `NewebPayException` | 後端 HTTP API、或 `periodResult()`／`periodNotify()` 回傳非成功狀態 | `getApiStatus()`、`getApiMessage()`、`context()` |
| `DecryptException` | `TradeSha`／`HashData` 驗證失敗、輸入型別異常或 AES 解密失敗 | 標準例外訊息 |
| `InvalidCheckCodeException` | 查詢或信用卡 API 回應的 `CheckCode` 驗證失敗 | 標準例外訊息 |

```php
use Ycs77\NewebPay\Exceptions\NewebPayException;

try {
    $result = NewebPay::query()->withOrder('Order001')->withAmount(1050)->get();
} catch (NewebPayException $e) {
    logger()->error($e->getMessage(), $e->context());
    $status = $e->getApiStatus();
    $message = $e->getApiMessage();
}
```
