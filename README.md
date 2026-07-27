# LSY 其仙值 WordPress 遷移專案

將 lsylsy.com 從舊站（BeTheme + WooCommerce 2.6.8）遷移至 Cloudways 新站（Astra 主題 + 最新 WooCommerce）的工具集與文件。

---

## 目錄結構

```
lsy-migration-project/
├── .env.example                         # 憑證範本（複製為 .env 後填值）
├── documentation/
│   └── lsy-migration-handoff.md        # 完整交接文件（伺服器資訊、待辦事項）
├── scripts/
│   ├── deploy.sh                        # 一鍵部署主題至伺服器
│   ├── open-remote.sh                   # 以 VS Code Remote 開啟遠端主題目錄
│   ├── install-hooks.sh                 # 安裝 pre-commit hook（clone 後執行一次）
│   ├── python/
│   │   ├── config.py                    # 從 .env 讀取憑證，供其他腳本 import
│   │   ├── deploy_theme.py              # SFTP 部署 + 硬編碼／template 檢查
│   │   ├── sftp_uploader.py             # 批次上傳媒體圖片至伺服器
│   │   ├── media_uploader.py            # 上傳媒體至新站
│   │   ├── migrate_static_pages.py      # 靜態頁面遷移
│   │   ├── post_importer.py             # 匯入文章至新站
│   │   ├── new_best_importer.py         # 匯入新品 / 暢銷商品
│   │   └── promotion_importer.py        # 匯入活動頁商品
│   └── _archive-migration/              # 舊站爬蟲（已停用，僅供追溯）
└── wordpress-theme-customizations/
    ├── astra-child/
    │   ├── page-home-v2.php             # 首頁模板（現役）
    │   ├── page-story.php               # 品牌故事頁面
    │   ├── page-new-products.php        # 新品上市頁面
    │   ├── page-best-sellers.php        # 銷售排行頁面
    │   ├── page-promotion.php           # 熱銷活動頁面
    │   └── category-new.php             # 最新消息分類頁
    ├── mu-plugins/
    │   └── lsy-woocommerce.php          # WooCommerce 客製化（必載外掛）
    └── _archive/                        # 已汰換模板（page-home、page-best-sold）
```

> `data/`（CSV 匯出、媒體備份，約 548 MB）與腳本產物僅存於本機，已加入 `.gitignore`。

---

## 初次設定

```bash
# 1. 安裝相依套件
pip install paramiko requests beautifulsoup4 httpx

# 2. 建立憑證檔（不會進版控）
cp .env.example .env
#    編輯 .env 填入 WP_USER / WP_APP_PASS / SFTP_USER / SFTP_PASS

# 3. 安裝 pre-commit hook
bash scripts/install-hooks.sh
```

**憑證一律放 `.env`**，程式透過 `scripts/python/config.py` 讀取。
任何憑證都不得寫進進版控的檔案 —— pre-commit hook 會擋下。

---

## 部署

```bash
# 部署單一檔案
./scripts/deploy.sh page-home-v2.php

# 部署整個 astra-child/ + mu-plugins/
./scripts/deploy.sh

# 略過硬編碼檢查（不建議）
python3 scripts/python/deploy_theme.py --force
```

腳本會透過 SFTP 直接上傳至：
- 主題：`/applications/unwzdypjxt/public_html/wp-content/themes/astra/`
- MU Plugins：`/applications/unwzdypjxt/public_html/wp-content/mu-plugins/`

### 部署時的兩道檢查

| 時機 | 檢查 | 說明 |
|------|------|------|
| 上傳前 | 硬編碼網域 | 發現絕對站台網址即中止，回報檔名與行號 |
| 上傳後 | template 對照 | 比對線上頁面實際使用的模板，標出孤兒檔與檔名不符 |

> 圖片路徑務必使用 `<?php echo esc_url( $base_url ); ?>/…`，
> 不可寫死網域 —— 換網域後絕對網址會變成跨網域轉址，Safari 拒絕跟隨，圖片全掛。

---

## 腳本說明

### 媒體上傳

1. **`sftp_uploader.py`** — 透過 SFTP 批次上傳圖片至新伺服器
2. **`media_uploader.py`** — 以 REST API 上傳媒體至新站
3. WordPress 後台使用 **Media Sync** 外掛完成媒體庫註冊

### 內容匯入

- **`migrate_static_pages.py`** — 遷移靜態頁面內容
- **`post_importer.py`** — 匯入文章至新站
- **`new_best_importer.py`** — 匯入新品上市 / 銷售排行商品
- **`promotion_importer.py`** — 匯入熱銷活動頁商品

> 舊站 `www.lsylsy.com` 已停用，當初用於抓取來源資料的爬蟲
> （`woo_scraper.py`、`post_scraper.py` 等）移至 `scripts/_archive-migration/`，
> 不再維護，其中的舊站登入憑證已清空。

---

## WordPress 主題模板

| 檔案 | Template Name | 對應頁面 | 狀態 |
|------|--------------|---------|------|
| `page-home-v2.php` | LSY Boutique Homepage v2 | `/homepage/` | ✅ 現役 |
| `page-story.php` | LSY Brand Story | `/story/` | ✅ |
| `page-new-products.php` | LSY New Products | `/new-products/` | ✅ |
| `page-best-sellers.php` | LSY Best Sellers | `/best-sellers/` | ✅ |
| `page-promotion.php` | LSY Promotion | `/promotion/` | ✅ |
| `category-new.php` | — | 最新消息分類覆寫 | ✅ |

> ⚠️ **模板檔名必須與頁面「範本」設定一致。**
> 曾發生 `/best-sellers/` 實際使用 `page-best-sold.php`，
> 而修改都落在同名相似的 `page-best-sellers.php` 上，導致三輪修改全部無效。
> 已汰換的模板移至 `_archive/`，避免再次誤選；部署腳本也會自動比對。

---

## page-home-v2.php 設計規格

### 頁面區塊結構（由上至下）

| 順序 | 區塊 | 背景 | 說明 |
|------|------|------|------|
| 1 | 頂部黑色區域 | `#2a2520` | Logo + 會員連結 |
| 2 | 公告跑馬燈 | `#2a2520` | 6 則品牌訊息循環，hover 暫停 |
| 3 | 白色導覽列（Sticky）| `#ffffff` | Mega Menu + 購物車，捲動後固定 |
| 4 | Hero 輪播 | `#2a2520` | 3 張輪播，Ken Burns 效果，第一張 LCP 優化 |
| 5 | 品牌 USP | `#faf8f5` | 四欄：台灣品牌／天然植萃／顧問服務／免運 |
| 6 | 產品三欄 | `#2a2520` | 靜態圖卡，hover 展開 CTA |
| 7 | EVENT 活動 | `#2a2520` | 二欄活動圖 + 查看全部按鈕 |
| 8 | 顧客評價 | `#faf8f5` | 三欄結構保留，**暫隱藏**（待補真實評價）|
| 9 | 影片區塊 | `#2a2520` | YouTube Facade 延遲載入 |
| 10 | Footer | `#2a2520` | 社群、連結欄、服務時間 |
| — | 浮動聯絡鈕 | fixed | Email / FB / Phone / LINE |
| — | 捲動進度條 | fixed | 頂部金色進度條 |

### 字型
| 用途 | 字型 | 備註 |
|------|------|------|
| 全站基礎 | DM Sans + Noto Sans TC | `add_action('wp_head')` 載入，2026-06 換新 |
| 舊版（已棄用）| Noto Sans TC + Tinos | serif 風格，已移除 |

### 色票
| 用途 | 色碼 |
|------|------|
| 品牌金（全站統一）| `#c8a96e` |
| 深色背景 | `#2a2520` |
| 淺色背景 | `#faf8f5` |
| 卡片中文 | `#f0e8d8`（暖白）|
| 卡片白字 | `#ffffff` |

### RWD 斷點
| 斷點 | 行為 |
|------|------|
| > 1024px | 產品三欄、桌機導覽列 |
| ≤ 1024px | 產品兩欄，第三張全寬 |
| ≤ 768px | 產品單欄、行動導覽列、評價單欄、EVENT 單欄 |
| ≤ 480px | Logo / 選單 / 卡片文字 / 影片 / Footer 全部縮小 ✅ |

### 首頁產品區圖片
| 卡片 | 圖片路徑 | 最後更新 |
|------|---------|---------|
| 保養（賦活精純安瓶） | `/2026/06/安瓶-2026.png` | 2026-06 |
| 彩妝系列 | `/2026/06/彩妝系列-2026.png` | 2026-06 |
| 暢銷（基礎三部曲） | `/2026/06/基礎三部曲-2026.jpg` | 2026-06 |

### SEO / 無障礙
| 項目 | 狀態 | 說明 |
|------|------|------|
| Schema JSON-LD | ✅ | Organization + WebSite，頁尾 `<script>` 注入 |
| Hero LCP 優化 | ✅ | 第一張輪播圖 `loading="eager" fetchpriority="high"` |
| Google Fonts | ✅ | `add_action('wp_head')` preconnect，非 CSS @import |
| aria-label | ✅ | 產品卡 × 3 + 活動卡 × 2 補齊 |

### 已知限制 / 待辦
| 項目 | 優先 | 說明 |
|------|------|------|
| 更換憑證 | 🔴 | Cloudways SSH 與 WP 應用程式密碼曾以明文進版控，換完需同步更新 `.env` |
| 伺服器殘留死檔 | 🟡 | 主機上仍有 `page-best-sold.php`、`page-home.php`，會出現在後台範本選單 |
| 顧客評價 | 🟢 | 結構保留，`display:none` 隱藏，待補真實評價後開啟 |
| 促銷圖片素材 | 🟢 | 舊圖視覺語言不搭，目前以 overlay 遮蓋，待換新素材 |
| 圖片改用 attachment ID | 🟢 | 現為 `$base_url` + 寫死檔名；改 `wp_get_attachment_image($id)` 可免改 code 換圖 |
| WooCommerce 動態商品列 | 🟢 | 首頁尚無熱銷 / 新品動態 loop，需另開發 |
| 品牌故事 teaser | 🟢 | 首頁無連結至 `/story/` 的品牌文字區塊 |
| 會員資料遷移 | 🟢 | 122 筆使用者，舊站已停用需確認來源是否仍可取得 |

---

## 重要注意事項

### 開發

- **圖片路徑**：一律用 `<?php echo esc_url( $base_url ); ?>/…`，不可寫死網域
- **模板檔名**：新增頁面時確認 WordPress 後台「範本」選的就是你要改的檔案
- **憑證**：只放 `.env`，絕不寫進程式碼或文件

### 部署

- **Breeze 快取**：修改模板後需 Purge All Cache，否則 `x-cache: HIT` 會持續供舊 HTML
  - 驗證是否為快取問題：網址加 `?bust=123` 繞過，比對輸出差異
- **WooCommerce Coming Soon**：`woocommerce_coming_soon` 必須設為 `no`，否則前台全被攔截
- **WP_DEBUG**：目前為 `true`，上線前務必關閉

### 除錯

改了程式卻**完全沒反應**時，先確認改動有無進入執行路徑，而不是繼續改：

1. 資源本身正常嗎？`curl -I <網址>`
2. 伺服器上的檔案更新了嗎？直接讀遠端內容比對
3. **這個頁面真的用這個檔案嗎？**查後台「範本」設定
4. 快取？看 `x-cache` 標頭，用 `?bust=` 繞過
5. 環境差異？換瀏覽器對照（Safari 比 Chrome 嚴格，通常 Safari 才在說實話）

---

詳細伺服器資訊與待辦事項請參閱 [documentation/lsy-migration-handoff.md](documentation/lsy-migration-handoff.md)
