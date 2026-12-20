# AGENTS.md

## 功能變更

- 建立或調整功能時，同步更新對應的測試、`README.md` 與 `resources/boost/skills/newebpay-development/SKILL.md`。

## 文件

- `README.md`：只保留最簡基本範例與必要說明，並維持既有風格。
- `resources/boost/skills/newebpay-development/SKILL.md`：精簡記錄給 Agent 開發用的重點說明。

## 測試

- 每個功能寫 1–2 個涵蓋核心用法的測試即可，僅在必要時新增。
- `src/Crypto` 本身不新增測試；相依 `Crypto` 的功能測試一律以 mock 模擬。
- 完成變更後執行 `composer test` 通過全部檢查。
