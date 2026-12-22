# 安裝、設定與 CSRF

## 安裝與環境變數

```bash
composer require ycs77/laravel-newebpay
php artisan vendor:publish --tag=newebpay-config
```

商店代號、HashKey 與 HashIV 只放在 `.env` 或部署平台的機密管理中（不要把真實金鑰寫進程式碼、測試、快照或日誌）：

```ini
NEWEBPAY_ENV=test               # test（測試環境）或 production（正式環境）
NEWEBPAY_MERCHANT_ID=...
NEWEBPAY_MERCHANT_HASH_KEY=...
NEWEBPAY_MERCHANT_HASH_IV=...
```

## `config/newebpay.php`

| 設定鍵 | 用途 |
| --- | --- |
| `lang` | 藍新付款頁預設語系（`LangType`） |
| `with_session_id` | 在使用者返回的 `ReturnURL` 與 `CustomerURL` 帶入 Session 恢復參數 |
| `timeout` | 套件呼叫藍新後端 HTTP API 的逾時秒數 |

## 網址解析規則

`withReturnUrl()`、`withNotifyUrl()`、`withCustomerUrl()` 與 `withClientBackUrl()` 皆支援相對路徑（自動以 `config('app.url')` 補全）與完整 URL（保持原值）。藍新僅接受 port 80 或 443。

## 排除 CSRF 驗證

藍新 POST 回傳不會攜帶 Laravel CSRF token，接收藍新回傳的 POST 端點（callback／notify／customer 等）須排除 CSRF（建立付款的表單路由如 `/pay` 維持正常 CSRF 保護）。請依專案的 Laravel 版本與既有 Middleware 寫法設定：

| Laravel 版本 | 設定位置與方式 |
| --- | --- |
| 9、10 | `app/Http/Middleware/VerifyCsrfToken.php` 的 `$except` 屬性 |
| 11、12 | `bootstrap/app.php` 的 `$middleware->validateCsrfTokens(except: [...])` |
| 13 | `bootstrap/app.php` 的 `$middleware->preventRequestForgery(except: [...])` |

需排除的常見回傳路徑範例：

```php
[
    '/pay/callback',
    '/pay/notify',
    '/pay/customer',
    '/pay/period/callback',
    '/pay/period/notify',
]
```

## 測試環境信用卡號（`NEWEBPAY_ENV=test`）

- `4000-2211-1111-1111`：一次付清＋分期付款
- `4003-5511-1111-1111`：紅利折抵
- `3760-000000-00006`：美國運通卡
- 有效月年與背面末三碼可任意填寫；銀聯卡不開放測試。
