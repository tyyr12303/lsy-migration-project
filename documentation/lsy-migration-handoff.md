# LSY 其仙值 WordPress 遷移專案交接文件

## 專案概述

將 lsylsy.com（舊站：BeTheme + WooCommerce 2.6.8）遷移至 Cloudways 新站（Astra 主題 + 最新 WooCommerce）。

---

## 伺服器資訊

| 項目 | 值 |
|------|-----|
| 正式網址 | https://lsylsy.com |
| 主機 IP | 174.138.21.194 |
| SSH/SFTP User | 見 `.env` 的 `SFTP_USER` |
| SSH/SFTP Pass | 見 `.env` 的 `SFTP_PASS` |
| SSH WordPress 路徑 | /home/1618806.cloudwaysapps.com/unwzdypjxt/public_html |
| SFTP 上傳路徑 | /applications/unwzdypjxt/public_html/wp-content/uploads |

> ⚠️ SSH 路徑與 SFTP 路徑不同，這是 Cloudways 的特性。
>
> 🔑 憑證一律存放於專案根目錄的 `.env`（已列入 `.gitignore`），
> 切勿寫入任何進版控的檔案。範本見 `.env.example`。

---

## 已完成任務

### 1. 媒體圖片上傳 ✅
- 腳本：`/Users/gyuan/Desktop/sftp_uploader.py`
- 671 張圖片透過 SFTP 上傳至新伺服器
- 使用 paramiko 套件（v4.0.0）
- 上傳後在 WordPress 後台用 **Media Sync** 外掛完成媒體庫註冊

### 2. WooCommerce 商品 CSV 修正 ✅
- 原始檔：`/Users/gyuan/Desktop/lsy_products_export.csv`（51 筆商品）
- 修正腳本：`/Users/gyuan/Desktop/fix_csv_slug.py`
- 修正內容：
  - Slug 規則：有 SKU → `sku.lower()`；無 SKU + slug ≥5 字 → 保留；無 SKU + slug 短 → `product-{slug}-{index}`
  - 圖片 URL 去除 `-500x500` 縮圖後綴（regex: `-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp|svg))`）
  - 去除 `-scaled` 後綴
- 輸出：`/Users/gyuan/Desktop/lsy_products_fixed.csv`
- **尚需確認**：lsy_products_fixed.csv 是否已重新匯入 WooCommerce（選「更新現有商品」）

### 3. 首頁模板 ✅
- 檔案：`/Users/gyuan/Desktop/page-home.php`
- 已上傳至：`/home/1618806.cloudwaysapps.com/unwzdypjxt/public_html/wp-content/themes/astra/page-home.php`
- Template Name: `LSY Boutique Homepage`
- WordPress 後台頁面 ID 2833（slug: homepage）已套用此範本
- `_wp_page_template` meta = `page-home.php` ✅

### 4. 首頁模板排除障礙過程（重要記錄）

模板長時間無法渲染，排查過程：

| 問題 | 原因 | 解決方式 |
|------|------|---------|
| 模板不顯示 | **WooCommerce Coming Soon 模式**攔截所有前台請求 | `wp option update woocommerce_coming_soon "no"` |
| Breeze 快取舊頁面 | Breeze 在 init hook 提前 exit，服務快取 HTML | 停用 Breeze、刪除 `wp-content/cache/` |
| Elementor header 疊加 | header-footer-builder-for-elementor 外掛輸出自訂 header | 停用該外掛或改用自訂導覽列 |

---

## 目前首頁狀態

首頁 `page-home.php` 已完全自訂，**隱藏 Astra 原生 header**，改用自製導覽列。

### 首頁結構
1. **黑色頂部** - Logo + 會員中心/購物車連結
2. **白色 Mega Menu 導覽列** - 彩妝（展開子選單）、保養（展開子選單）、線上特惠、品牌故事、新品上市、銷售排行、熱銷活動、最新消息
3. **幻燈片 Hero** - 3 張輪播圖（5 秒自動切換）
4. **產品海報區** - 3 張全寬橫幅圖片
5. **EVENT 活動** - 2 欄格線
6. **影片介紹** - YouTube 嵌入（天然溫和卸妝）

### 首頁圖片 URL（硬編碼）
```
https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/其仙值純臻顏系列.jpg
https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/超彈潤美容液.jpg
https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/周年鉅獻.jpg
```

---

## 目前外掛狀態

| 外掛 | 狀態 | 備註 |
|------|------|------|
| breeze | **停用中** | Cloudways 快取外掛，重新啟用前需先清除快取 |
| elementor | 啟用 | 頁面建構器 |
| header-footer-builder-for-elementor | **停用中** | 與自訂模板衝突，已停用 |
| object-cache-pro | 啟用 | Redis 物件快取 |
| surerank | 啟用 | SEO |
| woocommerce | 啟用 | 電商 |

---

## 待辦事項

### 高優先
- [ ] 設定靜態首頁：後台 → 設定 → 閱讀 → 首頁顯示：靜態頁面 → 選「homepage」
- [ ] 確認並重新匯入 `lsy_products_fixed.csv`（選「更新現有商品」）
- [ ] 重新啟用 Breeze 並清除快取

### 次要
- [ ] 建立「品牌故事」頁面範本（`page-story.php`，Template Name: LSY Brand Story）
- [ ] 關閉 WP_DEBUG（已開啟用於排查，上線前應關閉）

### 關閉 WP_DEBUG 指令
```bash
cd /home/1618806.cloudwaysapps.com/unwzdypjxt/public_html
wp config set WP_DEBUG false --raw
wp config delete WP_DEBUG_LOG
wp config delete WP_DEBUG_DISPLAY
```

---

## 常用 WP-CLI 指令

```bash
# SSH 連線
ssh master_fhzygyqkpk@174.138.21.194
cd /home/1618806.cloudwaysapps.com/unwzdypjxt/public_html

# 常用操作
wp plugin list --status=active
wp option get woocommerce_coming_soon
wp post meta get 2833 _wp_page_template
wp cache flush
wp plugin activate breeze
wp plugin deactivate breeze
```

---

## 重要注意事項

1. **WooCommerce Coming Soon**：`woocommerce_coming_soon` option 必須保持 `no`，否則前台全部被攔截
2. **Breeze 快取**：重新啟用 Breeze 後，每次修改模板或頁面都要 Purge All Cache
3. **圖片路徑**：舊站圖片已上傳至新站，路徑為 `/wp-content/uploads/年份/月份/檔名`
4. **Converter for Media 外掛**：已停用，該外掛會將圖片加上 `-optimized` 後綴導致圖片連結失效
5. **WP_DEBUG 目前為 true**：上線前務必關閉

---

## 本地檔案位置

| 檔案 | 路徑 |
|------|------|
| 首頁模板 | `/Users/gyuan/Desktop/page-home.php` |
| SFTP 上傳腳本 | `/Users/gyuan/Desktop/sftp_uploader.py` |
| CSV 修正腳本 | `/Users/gyuan/Desktop/fix_csv_slug.py` |
| 修正後 CSV | `/Users/gyuan/Desktop/lsy_products_fixed.csv` |
