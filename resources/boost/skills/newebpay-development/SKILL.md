---
name: newebpay-development
description: Laravel 藍新金流（NewebPay）整合（ycs77/laravel-newebpay）。適用於設定與 CSRF 排除、MPG 一次性付款、callback／notify 與取號解析、交易查詢、信用卡取消授權／請款／退款、電子錢包退款、BNPL 請退款、信用卡定期定額委託，以及金流測試。
---

# Laravel NewebPay 整合

在 Laravel 應用程式中一律透過 `Ycs77\NewebPay\Facades\NewebPay` 呼叫藍新金流功能。

## 功能入口總覽

| 需求 | 呼叫方式 | 回傳型別 |
| --- | --- | --- |
| MPG 一次性付款 | `NewebPay::payment()->…->submit()` | 自動送出的 HTML 表單 `Response` |
| 解析 MPG 付款結果／通知 | `NewebPay::result($request)` | `PaymentResult` |
| 解析 ATM／超商取號結果 | `NewebPay::customer($request)` | `CustomerResult` |
| 單筆交易查詢 | `NewebPay::query()->…->get()` | `QueryResult` |
| 信用卡取消授權／請款／退款 | `NewebPay::creditCard()->reverse()\|capture()\|refund()->…->send()` | `ReverseResult` / `CaptureResult` / `RefundResult` |
| 電子錢包退款（6 種錢包） | `NewebPay::eWallet()->refund()->with<Wallet>()->…->send()` | `EWallet\RefundResult` |
| BNPL 請款／取消交易／退款（AFTEE、OPPAY） | `NewebPay::bnpl()->capture()\|refund()->withAftee()\|withOppay()->…->send()` | `BNPL\CaptureResult` / `BNPL\RefundResult` |
| 建立信用卡定期定額委託 | `NewebPay::period()->create()->…->submit()` | 自動送出的 HTML 表單 `Response` |
| 解析建立委託結果 | `NewebPay::periodResult($request)` | `CreateResult` |
| 解析定期定額幕後通知 | `NewebPay::periodNotify($request)` | `CreateResult` 或 `NotifyResult` |
| 解析 CAU 信用卡更新通知（尚未經藍新實測） | `NewebPay::periodCardUpdateNotify($request)` | `CardUpdateNotifyResult` |
| 查詢定期定額委託 | `NewebPay::period()->query()->withOrder($no)->withPeriod($periodNo)->send()` | `Period\QueryResult` |
| 修改定期定額狀態／內容 | `NewebPay::period()->alterStatus()->terminate()\|suspend()\|resume()` 或 `->alter()->…->send()` | `AlterStatusResult` / `AlterResult` |

## 規則索引

依目前要處理的情境載入對應檔案：

| 處理情境 | 讀取檔案 |
| --- | --- |
| 安裝、`.env`、`config/newebpay.php`、網址補全、CSRF 排除、測試卡號 | [`rules/configuration.md`](rules/configuration.md) |
| MPG 付款與各種付款方式、後端 HTTP API（查詢／信用卡／電子錢包／BNPL）、定期定額 | [`rules/payment-flows.md`](rules/payment-flows.md) |
| 解析 callback／notify／取號／定期定額回傳、`Result` 取值、Enum、例外處理 | [`rules/results-and-callbacks.md`](rules/results-and-callbacks.md) |
| 使用 `NewebPay::fake()`、`assertSent()`、表單與 callback／notify 測試 | [`rules/testing.md`](rules/testing.md) |

## 整合步驟與完成標準

1. 開始撰寫程式碼前，先讀取上方索引中符合本次需求的規則檔案。
2. 實作結帳或 API 呼叫時，金額一律傳入整數（`int`），依需求呼叫對應的 `with*()` 方法，並使用 `Ycs77\NewebPay\Enums\*` 提供的 Enum。
3. 交易結果以 `NotifyURL` 處理、`ReturnURL` 用於顯示結果，並將接收藍新 POST 回傳的端點排除 CSRF 驗證。
4. 若需要撰寫測試，可依流程採用對應方式驗證：
   - `submit()` 路由：確認回應包含藍新表單與加密欄位。
   - 後端 HTTP API：以 `NewebPay::fake()` 與 `NewebPay::assertSent()` 驗證。
   - Callback／Notify：傳入測試 `Request` 確認能正確解析回傳資料。
