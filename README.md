# LSY 其仙值 WordPress 遷移專案

將 lsylsy.com 從舊站（BeTheme + WooCommerce 2.6.8）遷移至 Cloudways 新站（Astra 主題 + 最新 WooCommerce）的工具集與文件。

---

## 目錄結構

```
lsy-migration-project/
├── documentation/
│   └── lsy-migration-handoff.md        # 完整交接文件（伺服器資訊、待辦事項）
├── scripts/
│   ├── deploy.sh                        # 一鍵部署主題至伺服器
│   ├── open-remote.sh                   # 開啟遠端網站
│   └── python/
│       ├── deploy_theme.py              # SFTP 部署 astra-child/ 與 mu-plugins/
│       ├── sftp_uploader.py             # 批次上傳媒體圖片至伺服器
│       ├── media_scraper.py             # 從舊站下載媒體圖片
│       ├── media_uploader.py            # 上傳媒體至新站
│       ├── product_scraper.py           # 從舊站爬取商品資料
│       ├── woo_scraper.py               # 透過 WooCommerce API 抓取商品
│       ├── csv_domain_fixer.py          # 修正 CSV 內的舊站網域
│       ├── fix_csv_slug.py              # 修正商品 Slug 與圖片 URL
│       ├── migrate_static_pages.py      # 靜態頁面遷移
│       ├── post_scraper.py              # 爬取舊站文章
│       ├── post_importer.py             # 匯入文章至新站
│       ├── new_best_importer.py         # 匯入新品 / 暢銷商品
│       └── promotion_importer.py        # 匯入活動頁商品
└── wordpress-theme-customizations/
    ├── astra-child/
    │   ├── page-home.php                # 首頁模板 v1（LSY Boutique Homepage）
    │   ├── page-home-v2.php             # 首頁模板 v2（現役）
    │   ├── page-story.php               # 品牌故事頁面
    │   ├── page-new-products.php        # 新品上市頁面
    │   ├── page-best-sellers.php        # 銷售排行頁面
    │   ├── page-promotion.php           # 熱銷活動頁面
    │   └── category-new.php             # 最新消息分類頁
    └── mu-plugins/
        └── lsy-woocommerce.php          # WooCommerce 客製化（必載外掛）
```

> `data/` 資料夾（CSV 匯出、媒體備份）僅存於本機，已加入 `.gitignore`。

---

## 環境需求

```bash
pip install paramiko requests beautifulsoup4
```

---

## 部署

```bash
# 部署單一檔案
./scripts/deploy.sh page-home-v2.php

# 部署整個 astra-child/ + mu-plugins/
./scripts/deploy.sh
```

腳本會透過 SFTP 直接上傳至：
- 主題：`/applications/unwzdypjxt/public_html/wp-content/themes/astra/`
- MU Plugins：`/applications/unwzdypjxt/public_html/wp-content/mu-plugins/`

---

## 腳本說明

### 商品資料處理流程

1. **`product_scraper.py`** — 從舊站爬取商品資料
2. **`woo_scraper.py`** — 透過 WooCommerce API 抓取商品
3. **`csv_domain_fixer.py`** — 將 CSV 內的舊站網域替換為新站
4. **`fix_csv_slug.py`** — 修正 Slug 格式與圖片 URL（去除縮圖後綴）
5. 將修正後的 CSV 匯入 WooCommerce（選「**更新現有商品**」）

### 媒體上傳流程

1. **`media_scraper.py`** — 從舊站下載所有媒體圖片至本機
2. **`sftp_uploader.py`** — 透過 SFTP 批次上傳至新伺服器
3. WordPress 後台使用 **Media Sync** 外掛完成媒體庫註冊

### 文章 / 頁面遷移

- **`post_scraper.py`** + **`post_importer.py`** — 爬取並匯入舊站文章
- **`migrate_static_pages.py`** — 遷移靜態頁面內容
- **`new_best_importer.py`** — 匯入新品上市 / 銷售排行商品
- **`promotion_importer.py`** — 匯入熱銷活動頁商品

---

## WordPress 主題模板

| 檔案 | Template Name | 用途 | 狀態 |
|------|--------------|------|------|
| `page-home.php` | LSY Boutique Homepage | 首頁 v1 | 舊版備用 |
| `page-home-v2.php` | LSY Boutique Homepage v2 | 首頁 v2（現役） | ✅ 現役 |
| `page-story.php` | LSY Brand Story | 品牌故事頁面 | ✅ |
| `page-new-products.php` | LSY New Products | 新品上市 | ✅ |
| `page-best-sellers.php` | LSY Best Sellers | 銷售排行 | ✅ |
| `page-promotion.php` | LSY Promotion | 熱銷活動 | ✅ |
| `category-new.php` | — | 最新消息分類覆寫 | ✅ |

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
| 項目 | 說明 |
|------|------|
| 顧客評價 | 結構保留，`display:none` 隱藏，待補真實評價後開啟 |
| EVENT 圖片畫質 | 目前 160×89px（縮圖），需換 1200×600px 以上新圖 |
| WooCommerce 動態商品列 | 首頁尚無熱銷 / 新品動態 loop，需另開發 |
| 品牌故事 teaser | 首頁無連結至 `/story/` 的品牌文字區塊 |

---

## 重要注意事項

- **WooCommerce Coming Soon**：`woocommerce_coming_soon` 必須設為 `no`，否則前台全被攔截
- **Breeze 快取**：修改模板後需 Purge All Cache
- **WP_DEBUG**：目前為 `true`，上線前務必關閉
- 詳細伺服器資訊與待辦事項請參閱 [documentation/lsy-migration-handoff.md](documentation/lsy-migration-handoff.md)
