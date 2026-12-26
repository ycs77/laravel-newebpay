# 回傳結果、Callback／Notify 與例外處理

## 解析藍新 POST 回傳

將 Laravel `Request` 傳入對應解析方法。套件負責 AES 解密，MPG 另驗證 `TradeSha`：

| 藍新 POST 來源 | 解析方法 |
| --- | --- |
| MPG `ReturnURL` / `NotifyURL` | `NewebPay::result($request)` |
| MPG `CustomerURL`（ATM／超商取號） | `NewebPay::customer($request)` |
| 定期定額 `ReturnURL` | `NewebPay::periodResult($request)` |
| 定期定額 `NotifyURL`（建立委託或每期授權） | `NewebPay::periodNotify($request)` |
| CAU 信用卡更新通知（尚未經藍新實測） | `NewebPay::periodCardUpdateNotify($request)` |

### ReturnURL 與 NotifyURL 觸發時機與建議用途

- **即時支付**（信用卡、電子錢包、BNPL、WebATM）：付款完成後可跳轉回 `ReturnURL`（玉山 Wallet 及台灣 Pay 不支援導頁），並會發送幕後通知至 `NotifyURL`。
- **非即時支付**（ATM、超商代碼／條碼／取貨付款）：消費者在藍新完成取號後才至實體通路繳費，付款完成只會透過 `NotifyURL` 通知。
- **交易結果以 `NotifyURL` 為準**：`ReturnURL` 屬於前景導頁，可能因消費者關閉瀏覽器或網路中斷而未送達，不可只憑 `ReturnURL` 判定交易成立；`NotifyURL` 由藍新在背景發送並具備重試機制，用於處理訂單狀態更新與帳務，`ReturnURL` 僅用於顯示結果畫面或導頁給使用者。
- `ReturnURL` 與 `NotifyURL` 不可設成相同網址，否則即時支付會重複收到兩次通知而造成誤判。

### 雜湊驗證與交易狀態可信來源

- `NewebPay::result()` 與 `NewebPay::customer()` 會先檢查 `TradeInfo` / `TradeSha` 型別並驗證 `TradeSha`，缺少、非字串或驗證不符時拋出 `DecryptException`。
- `status()`、`isSuccess()`、`isFail()` 與 `$result->toArray()['Status']` 一律以解密後的 `TradeInfo.Status` 為準，不依賴未受雜湊保護的外層 POST `Status`。

## 讀取 Result 資料

先以 `$result->isSuccess()` 判斷是否成功。信用卡取消授權的 `ReverseResult` 若 `isPending()` 為真（`TRA20001`），代表金融機構批次處理中，`isSuccess()` 與 `isFail()` 都是 `false`。稍後查詢交易狀態，不要直接重送。

`PaymentResult` 常用欄位：`orderNo()`、`tradeNo()`、`merchantID()`、`amount()`（`int`）、`paymentType()`（`PaymentType`）、`payTime()`（`?Carbon`）、`ip()`、`escrowBank()`。

### 依付款方式讀取細節

讀取特定付款方式的細節物件前，先呼叫對應的 `has*()` 判斷：

- `PaymentResult`：`hasCredit()` -> `credit()`、`hasAtm()` -> `atm()`、`hasStoreCode()` -> `storeCode()`、`hasStoreBarcode()` -> `storeBarcode()`、`hasLgs()` -> `lgs()`、`hasEzPay()` -> `ezPay()`、`hasEsunWallet()` -> `esunWallet()`、`hasTaiwanPay()` -> `taiwanPay()`、`hasBitoPro()` -> `bitoPro()`、`hasBNPL()` -> `BNPL()`。
  - `CreditResult` 包含 `cardBank()`（`?string`，發卡行）、`authBank()`（`AuthBank`）、`paymentMethod()`（`CreditPaymentMethod`）及分期／紅利／DCC 欄位。
  - `BNPLResult` 包含 `inst()`、`payAmt()` 與 `tradeStatus()`（`TradeStatus` Enum：`UNPAID` 未付款、`PAID` 付款成功、`FAILED` 付款失敗）。BNPL 交易轉人工審核時，`ReturnURL` 會回傳 `SUCCESS`（`isSuccess()` 為 `true`）但尚未付款，必須以 `tradeStatus()` 判斷實際狀態；`NotifyURL` 不會發送待付款通知，需等審核完成後才會通知結果。
- `CustomerResult`：`expireDate()` 只表示繳費截止日期（`?Carbon`，時間固定為 `00:00:00`），實際截止時間另讀 `expireTime()`（`?Carbon`，支援 `H:i:s` 與 `His`），搭配 `hasAtm()`、`hasStoreCode()`、`hasStoreBarcode()`、`hasLgs()`。
- `QueryResult`：
  - `isSuccess()` 代表**查詢 API 請求成功**，不代表該筆交易已付款；請以 `tradeStatus()`（`TradeStatus` Enum，例如 `$result->tradeStatus() === TradeStatus::PAID`）判斷實際付款狀態。
  - 常用欄位：`createTime()`、`payTime()`、`fundTime()`（預計撥款日，`?Carbon`，時間固定為 `00:00:00`），搭配：
  - `hasCredit()` -> `credit()`：收單行可能是 `AuthBank::KGI`（凱基銀行）。退款進度讀 `backStatus()`，即使全額退款完成，`tradeStatus()` 仍可能是 `PAID`。
  - `hasPaymentStatus()` -> `paymentStatus()`：`expireDate()` 以 `Y-m-d H:i:s` 解析為 `Carbon`；另含智慧 ATM 2.0 的 `sourceBankId()`、`sourceAccountNo()`。
  - `hasLgs()` -> `lgs()`
  - `hasDigitalWallet()` -> `digitalWallet()`：涵蓋 `LINEPAY`、`ESUNWALLET`、`TAIWANPAY`、`TWQR`、`EZPALIPAY`、`EZPWECHAT`。`backBalance()` 回傳 `?int`（LINE Pay 不支援，回傳 `null`）；`paymentMethod()` 已將藍新查詢回傳的 `EZALIPAY`／`EZWECHAT` 映射為 `PaymentType::EZPALIPAY`／`EZPWECHAT`。
  - `hasBNPL()` -> `BNPL()`：請退款狀態使用 `BNPLCaptureStatus` 與 `BNPLRefundStatus`。
    - `inst()`（`PaymentResult` 與 `QueryResult` 皆同）：AFTEE 一般支付（預設 `AfteeInst::NONE`）或 OPPAY 消費者負擔手續費（預設 `OppayFeePayer::CONSUMER`）時固定回傳 `0`（即使消費者在 OPPAY 選了分期）；僅 AFTEE 啟用分期或 OPPAY 設為 `OppayFeePayer::MERCHANT` 時回傳實際期數（一次付清為 `0`）。
    - `BNPL\RefundResult::refundType()` 在請款前取消與請款後退完餘額時都可能回傳 `BNPLRefundType::CANCEL`，改以 `QueryResult` 區分：請款前取消為 `TradeStatus::CANCELED` 搭配 `BNPLCaptureStatus::NOT_CAPTURED`；請款後退款仍為 `TradeStatus::PAID` 搭配 `BNPLCaptureStatus::COMPLETED`。
    - 部分退款完成時 `backStatus()` 即為 `BNPLRefundStatus::COMPLETED`，確認是否已全額退完時同時檢查 `backBalance() === 0`。
- 定期定額 Result（日期與時間 getter 皆回傳 `Carbon` / `?Carbon`）：
  - `periodNotify()` 先用 `instanceof CreateResult` 區分建立委託與每期授權。建立結果也可能從 `ReturnURL` 收到，避免重複處理。每期通知先判斷 `isFail()`，失敗時讀 `status()` 和 `message()`，不要假設有授權碼。
  - `Period\CreateResult`：不授權模式（模式 3）建立時不會回傳刷卡欄位，`authTime()`、`tradeNo()`、`cardNo()`、`authCode()`、`respondCode()`、`authBank()`、`paymentMethod()` 皆為可空。
  - `Period\NotifyResult`：`orderNo()` 讀原始商店訂單編號（`MerchantOrderNo`），`periodOrderNo()` 讀每期自訂單號（`OrderNo`），`respondCode()` 讀銀行回應碼（`'00'` 與 `'0000'` 都代表刷卡成功）。授權失敗時可能只收到部分欄位，所有 `Result` 欄位的 getter 都可回傳 `null`。日期用 `?->`，金額及期數用 `=== null` 區分缺值與零。
  - `Period\QueryResult`（`period()->query()->send()`）：`isSuccess()` 僅代表**查詢 API 請求成功**，請以 `periodStatus()`（`PeriodQueryStatus` Enum：`PENDING`、`ACTIVE`、`FAILED`、`TERMINATED`、`EXPIRED`、`SUSPENDED`）判斷委託單狀態。
  - `Period\AlterResult`（`period()->alter()->send()`）：`periodAmount()`、`newNextAmount()` 與 `notifyUrl()` 將未修改的 `"-"` 轉為 `null`。`creditExpiredAt()` 可能仍是修改前的到期年月。
  - `Period\CardUpdateNotifyResult`（`periodCardUpdateNotify($request)`，**尚未經藍新實測**）：由申請 CAU 時登記的固定網址接收，並非 `withNotifyUrl()`。目前依定期定額通知慣例推測從 POST `Period` 解密並核對商店代號、將 `scheduleDates` 視為逗號分隔日期；向藍新確認傳輸格式、來源驗證與回覆要求前，不可據此異動正式訂閱。此結果沒有 `isSuccess()`，僅 `cardStatus() === PeriodCardStatus::ACTIVE` 代表可正常扣款，`CARD_NOT_ALLOWED` 或未知狀態（`null`）皆不可當作續卡成功（中文名稱讀 `cardStatus()?->label()`）。`creditExpiredAt()` 與 `nextAuthDate()` 皆可為 `null`；`scheduleDates()` 回傳日期陣列，原始字串見 `result()['scheduleDates']`。

### Enum 取值規則

Enum getter 以 `->value` 取得原始代碼，以 `->label()` 取得繁體中文名稱（如 `$result->paymentType()->label()`）。必要欄位遇到未知代碼會拋出 `ValueError`；可選的 `EzPayResult::channelId()` 缺值回傳 `null`（顯示名稱用 `channelId()?->label()`）。

## 例外處理

| 例外類別 | 觸發時機 | 常用方法 |
| --- | --- | --- |
| `InvalidArgumentException` | 送出前發現品項、分期選項、委託週期或退款原因不符規格 | `getMessage()` |
| `NewebPayException` | 幕後 API 錯誤、建立委託失敗或未加密的定期定額錯誤（僅供診斷，不能據以更新訂單） | `getApiStatus()`、`getApiMessage()`、`context()` |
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
