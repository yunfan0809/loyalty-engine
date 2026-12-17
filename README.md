# Loyalty Engine ｜ 紅利交易帳本

[線上操作](https://yunfan0809.github.io/loyalty-engine/) · [OpenAPI 契約](openapi.json) · [CI 與部署紀錄](https://github.com/yunfan0809/loyalty-engine/actions)

**Vue 3 · TypeScript · Laravel 12 · PHP 8.3 · Sanctum · MySQL 8 · Redis**

一張訂單用了 100 點，退貨卻只拿回 40 點。這個帳本記住每一批扣點來源，讓客服能解釋差額，也能安全處理重複請求。

1. 第 5 天用預設值結帳。210 元減 30 元優惠券，再扣 A 批 60 點與 B 批 40 點，實付 80 元。
2. 按「重送原訂單」，餘額仍為 80 點。選第 10 天全額退貨，A 已失效，只有 B 的 40 點回到帳戶，總額為 120 點。
3. 重設後改用 180 點，可看到零元結帳。改到第 16 天退貨，C 批的 50 點也已生效。

## 兩種執行方式

公開展示由 [TypeScript 模擬器](web/src/model.ts) 在瀏覽器計算，重新整理會清空。Docker 版使用相同的 [Vue 介面](web/src/App.vue)，透過 HTTP 連到獨立 API，資料存於本機 Docker volume。兩種版本均使用虛構範例。

需要 Docker Compose v2 與可連線下載映像檔的環境。進入專案根目錄執行下列指令，開啟 [本機介面](http://127.0.0.1:8811/)。

```sh
git clone https://github.com/yunfan0809/loyalty-engine.git
cd loyalty-engine
docker compose up --build --wait --wait-timeout 210
```

```mermaid
flowchart LR
  Vue --> Nginx -->|/api| API
  API --> MySQL
  API --> Redis
```

Nginx 只綁定本機 8811，將 /api 轉送到 api:8080。先 POST /api/session 取得 token，再帶 Authorization: Bearer <token> 及 Accept: application/json。工作階段採用 Sanctum，四小時到期。重設會建立新工作階段，原有資料仍保留在資料庫。示範帳號及預設密碼只適用本機，請勿對外發布 Compose 服務。

## 帳本與一致性

[Wallet.php](api/app/Wallet.php) 接收快照與命令，回傳新快照。[HTTP 層](api/routes/api.php) 驗證輸入，開啟 MySQL 交易，先鎖定 users 的會員列，再讀寫 wallets。即使首次交易還沒有錢包列，同一會員的寫入也會依序執行。Redis 用於工作階段建立端點的限流，點數真相保留在 MySQL。

| 批次 | 生效日（含） | 失效日（不含） | 初始點數 |
|---|---:|---:|---:|
| A | 1 | 10 | 60 |
| B | 1 | 30 | 120 |
| C | 15 | 40 | 50 |

每點折 1 元，金額和點數都用整數。先套用優惠券，再按失效日排序分攤。超過可折抵額、餘額不足或交易時間倒退都拒絕整筆命令。退貨只做整單點數沖回，不操作金流或優惠券。重複退貨沿用第一次的結果。

| API | 契約 |
|---|---|
| GET /api/wallet | 讀取 day、lots 和 orders。尚無交易時 orders 可為空陣列 |
| POST /api/orders | pay 或 refund，回傳最新錢包。格式錯誤 422，規則衝突 409 |

```json
{"action":"pay","id":"T1","day":5,"price":210,"coupon":30,"points":100}
```
```json
{"action":"refund","id":"T1","day":10}
```

同一會員以訂單號作為冪等鍵。相同付款內容重送會回傳目前快照，同號改金額則拒絕。wallets.user_id 是主鍵，state JSON 保存 lots 和每張訂單的 request、cash、used、refund。這種快照讓規則容易測試，但每次寫入需重寫整個錢包。正式長期帳務建議拆分批次表、訂單表、不可變分錄和唯一約束，另行設計部分退貨及對帳。

## 驗證重點

[PHPUnit](api/tests/Feature/WalletTest.php) 涵蓋 0 至 180 點 × 第 5 至 40 天共 6,516 個組合，包含失效日邊界、零元、冪等和餘額不足。HTTP 整合測試以四個同時發出的同號請求檢查資料庫最終狀態，並驗證不同帳戶隔離。

## 測試、部署與排查

```sh
sh check.sh
docker compose ps
docker compose logs --tail 50 api
docker compose down
```

[check.sh](check.sh) 建置容器，建置前端時執行 [Vitest](web/src/model.test.ts)、vue-tsc 和 Vite，接著執行後端測試及 [HTTP 整合測試](smoke.mjs)。成功時最後輸出 PASS。Docker 可能重用已通過測試的建置快取，可用 docker compose build --no-cache web 強制重跑。測試使用新的示範工作階段，不清空資料庫。停止服務會保留 volume。

若出現 502，先看 api 和 db 日誌，確認資料庫初始化完成。若工作階段失效，按右上角重設。更新前端或後端後請重建容器。修改範例規則時，同步修改兩套實作與相對應的測試。

[GitHub Actions](.github/workflows/verify.yml) 在 PR 和 main 執行檢查，通過後僅從 main 以 Vite demo 模式建置並發布 web/dist。自行 fork 時請在 Settings → Pages 將來源選為 GitHub Actions。部署不會上傳資料庫、後端環境變數或容器。
