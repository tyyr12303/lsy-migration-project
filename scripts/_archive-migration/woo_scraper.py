import asyncio
import csv
import re
import os
import shutil
import httpx
from urllib.parse import urlparse, unquote
from playwright.async_api import async_playwright

# --- 設定區域 ---
# 請務必修改這裡的帳號密碼
USERNAME = ""  # 舊站已停用；如需重跑請自行填入
PASSWORD = ""  # 舊站已停用；如需重跑請自行填入
SHOP_URL = "https://www.lsylsy.com/shop/"
OUTPUT_FILE = "lsy_products_export.csv"

# WooCommerce 標準 CSV 標頭
WOO_HEADERS = [
    "Type", "SKU", "Name", "Published", "Is featured?", 
    "Visibility in catalog", "Tax status", "Tax class",
    "Short description", "Description", "In stock?", "Stock", "Sale price", "Regular price",
    "Categories", "Images", "Slug",
    "Meta: _yoast_wpseo_title", "Meta: _yoast_wpseo_metadesc" # 增加 SEO 插件常用欄位
]

def generate_slug(name, sku=""):
    """生成簡短且符合 SEO 的 Slug"""
    # 移除單位以縮短長度
    slug = re.sub(r'\b(ml|g|oz)\b', '', name.lower())
    slug = slug.replace(" ", "-")
    slug = re.sub(r'[^a-z0-9\-]', '', slug)
    slug = re.sub(r'-+', '-', slug)
    # 限制在 40 字元，確保網址總長度不會過長
    final_slug = slug[:40].strip('-')
    return final_slug if final_slug else (sku.lower() if sku else "product")

async def login(page):
    print(f"正在前往登入頁面...")
    await page.goto("https://www.lsylsy.com/my-account/")
    await page.fill("input#username", USERNAME)
    await page.fill("input#password", PASSWORD)
    await page.click("input[name='login']")
    try:
        await page.wait_for_selector(".woocommerce-MyAccount-navigation", timeout=15000)
        print("✅ 登入成功")
        return True
    except:
        print("❌ 登入失敗，請檢查帳號密碼")
        return False

async def get_links(page):
    product_links = set()
    print("正在掃描所有商品分類以確保完整抓取...")
    await page.goto(SHOP_URL, wait_until="domcontentloaded")
    
    # 1. 抓取側邊欄所有的分類網址
    category_elements = await page.query_selector_all(".product-categories a")
    category_urls = []
    for el in category_elements:
        url = await el.get_attribute("href")
        if url and url not in category_urls:
            category_urls.append(url)
    
    print(f"找到 {len(category_urls)} 個分類，開始遍歷產品...")

    # 2. 進入每個分類頁面抓取產品網址
    for cat_url in category_urls:
        print(f"正在掃描分類: {cat_url}")
        await page.goto(cat_url, wait_until="domcontentloaded")
        
        while True:
            await asyncio.sleep(1) # 等待動態內容
            items = await page.query_selector_all("a")
            for item in items:
                href = await item.get_attribute("href")
                if href and "/product/" in href:
                    clean_url = href.split('?')[0].rstrip('/')
                    # 確保是產品詳細頁，排除分類頁本身
                    if "/product-category/" not in clean_url and clean_url != cat_url.rstrip('/'):
                        product_links.add(clean_url)
            
            # 檢查分類頁是否有下一頁
            next_btn = await page.query_selector("a.next.page-numbers")
            if next_btn:
                await next_btn.click()
                await page.wait_for_load_state("domcontentloaded")
            else:
                break
            
    final_list = list(product_links)
    print(f"✨ 連結收集完成，共 {len(final_list)} 個唯一產品連結")
    return final_list

async def scrape_all_media_urls(page):
    """
    掃描 WordPress 媒體庫後台，抓取所有圖片的 URL。
    由於媒體庫是動態載入的，需要滾動頁面來載入所有圖片。
    """
    print("正在掃描媒體庫以抓取所有圖片網址...")
    # 導航到媒體庫頁面
    # 新增篩選參數：僅顯示圖片
    await page.goto("https://www.lsylsy.com/wp-admin/upload.php?attachment_filter=post_mime_type:image", wait_until="domcontentloaded")

    # 確保媒體網格瀏覽器已載入
    try:
        await page.wait_for_selector(".attachments-browser", timeout=15000)
    except Exception as e:
        print(f"❌ 無法載入媒體庫頁面或找不到 .attachments-browser: {e}")
        return set()

    print("  - 開始向下滾動以加載所有媒體項目...")

    all_image_urls = set()
    last_scroll_height = 0
    last_image_count = 0
    scroll_attempts = 0
    no_new_data_count = 0
    max_scroll_attempts = 100 # 設定最大滾動次數，防止無限循環

    while scroll_attempts < max_scroll_attempts:
        # 檢查當前畫面上是否有圖片，並抓取它們
        img_elements = await page.query_selector_all(".attachments img, .attachment-preview img, .media-frame-content img")
        for img_el in img_elements:
            src = await img_el.get_attribute("src") or await img_el.get_attribute("data-src")
            
            if src and "/uploads/" in src:
                # --- 新增：僅保留圖片格式，過濾掉 .txt, .pdf 等非圖片檔案 ---
                if not re.search(r'\.(jpg|jpeg|png|gif|webp|svg)', src, re.IGNORECASE):
                    continue

                # 轉換縮圖為原始大圖網址（移除 -150x150 等尺寸後綴），並補全網址
                original_url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp|svg))', '', src)
                if original_url.startswith("//"): original_url = "https:" + original_url
                elif original_url.startswith("/"): original_url = "https://www.lsylsy.com" + original_url
                all_image_urls.add(original_url)

        # 獲取當前進度
        current_image_count = len(all_image_urls)
        print(f"  - 滾動中... 目前已收集 {current_image_count} 個唯一圖片網址")

        # 判斷是否卡住：如果連續 3 次滾動都沒有新網址，則強迫滾動或退出
        if current_image_count == last_image_count:
            no_new_data_count += 1
        else:
            no_new_data_count = 0 # 有進展，歸零
        
        if no_new_data_count >= 5: # 連續 5 次沒新圖，代表真的到底了
            print("  - 已連續多次未發現新圖片，判定為已到達底部。")
            break

        # 執行分段滾動：先向上微調再向下猛滑，通常能更有效觸發載入
        await page.evaluate("window.scrollBy(0, -200)")
        await asyncio.sleep(0.5)
        await page.evaluate("window.scrollTo(0, document.body.scrollHeight)")
        await asyncio.sleep(3) # 增加等待時間，確保 1GB 主機反應得過來

        last_image_count = current_image_count
        current_scroll_height = await page.evaluate("document.body.scrollHeight")
        last_scroll_height = current_scroll_height
        scroll_attempts += 1

    print(f"✨ 媒體庫圖片網址收集完成，共找到 {len(all_image_urls)} 個唯一圖片連結。")
    return all_image_urls


def clean_html_content(html, product_name="LSY 專業美妝"):
    """清洗 HTML：補全 URL 並移除不必要的屬性"""
    if not html:
        return ""

    # 1. 強力清洗：提取所有圖片網址，捨棄損壞的標籤結構
    img_urls = re.findall(r'src=["\'](https?://[^"\']+|/[^"\']+)["\']', html)
    
    # 2. 重新建構標準的圖片 HTML 區塊
    clean_blocks = []
    for url in img_urls:
        # 補全相對路徑
        if url.startswith('/'):
            url = f"https://www.lsylsy.com{url}"
        # 產出標準的 HTML5 標籤
        clean_blocks.append(f'<p style="text-align:center;"><img src="{url}" alt="{product_name}" loading="lazy" style="max-width:100%; height:auto;" /></p>')
    
    # 3. 處理文字內容
    text_content = re.sub(r'<img[^>]*>', '', html) # 移除所有舊圖片標籤
    text_content = re.sub(r'<[^>]+>', ' ', text_content) # 移除所有剩餘 HTML 標籤
    text_content = " ".join(text_content.split()) # 去除多餘空格與換行

    # 4. 組合最終結果：確保 H3 與 Link 存在以解決 SEO 警告
    final_html = f'<div class="product-imported-content">'
    # 即使沒有 text_content，也加入一個包含關鍵字的副標題
    final_html += f'<h3>{product_name} - 專業美妝保養特點</h3>'
    if text_content:
        final_html += f'<p style="line-height:1.8; color:#333; margin-bottom:20px;">{text_content}</p>'
    final_html += "".join(clean_blocks)
    # 強化內部連結標題，增加 SEO 權重
    final_html += f'<p style="text-align:center; margin-top:30px;"><a href="https://www.lsylsy.com/shop/" title="立即選購更多 LSY 專業美妝產品">探索更多 LSY 專業美妝系列產品</a></p>'
    final_html += '</div>'

    return final_html

async def scrape_detail(context, url):
    page = await context.new_page()
    try:
        await page.goto(url, wait_until="networkidle", timeout=30000)
        
        # 抓取基本屬性
        name = await page.inner_text("h1.product_title") if await page.query_selector("h1.product_title") else "未命名"
        
        # SEO 強化：抓取原頁面的 Meta Description
        meta_desc_el = await page.query_selector('meta[name="description"]')
        meta_desc = await meta_desc_el.get_attribute("content") if meta_desc_el else None
        
        if not meta_desc:
            # 如果原站沒寫描述，自動生成一段備案
            meta_desc = f"立即選購 {name}。LSY 提供高品質、媲美專櫃的精純保養體驗，專為明白需求的消費者打造。"
        
        sku_el = await page.query_selector(".sku")
        sku = await sku_el.inner_text() if sku_el else ""
        
        # 抓取分類
        cat_els = await page.query_selector_all(".posted_in a")
        cats = [await c.inner_text() for c in cat_els]
        
        # 邏輯修正：如果抓到的分類順序是 [小, 中, 大]，則反轉它
        # 通常在麵包屑中，最後一個是當前最小分類。我們需要確保大分類在前。
        if cats and (cats[-1] == "彩妝" or cats[-1] == "保養"):
             cats.reverse()
        
        # 價格邏輯：處理原價與特價
        price_text = await page.inner_text(".summary .price") if await page.query_selector(".summary .price") else ""
        # 提取數字並轉為整數後由大到小排序，確保 Regular price (原價) 永遠大於 Sale price (特價)
        nums = sorted([int(n.replace(',', '')) for n in re.findall(r'\d[\d,]*', price_text)], reverse=True)
        
        # 抓取並清洗描述內容
        short_desc = await page.inner_html(".woocommerce-product-details__short-description") if await page.query_selector(".woocommerce-product-details__short-description") else ""
        full_desc = await page.inner_html("#tab-description") if await page.query_selector("#tab-description") else ""

        # 圖片抓取邏輯優化
        image_urls = []
        # 獲取主圖與相簿圖
        img_elements = await page.query_selector_all(".woocommerce-product-gallery__image img, .wp-post-image")
        for img in img_elements:
            # 優先嘗試獲取原始大圖連結 (data-large_image)，其次是 data-src，最後才是 src
            src = await img.get_attribute("data-large_image") or await img.get_attribute("data-src") or await img.get_attribute("src")
            if src and not src.startswith("data:"):  # 排除 base64 佔位圖
                if src.startswith("//"): src = "https:" + src
                elif src.startswith("/"): src = "https://www.lsylsy.com" + src
                if src not in image_urls: image_urls.append(src)

        return {
            "Type": "simple",
            "SKU": sku,
            "Name": name,
            "Published": 1,
            "Visibility in catalog": "visible",
            "Tax status": "taxable",
            "Tax class": "standard",
            "Short description": clean_html_content(short_desc, name),
            "Description": clean_html_content(full_desc, name),
            "In stock?": 1,
            "Regular price": nums[0] if len(nums) > 0 else "",
            "Sale price": nums[1] if len(nums) > 1 else "",
            "Images": ",".join(image_urls),
            "Categories": ">".join(cats),
            "Slug": generate_slug(name, sku),
            "Meta: _yoast_wpseo_title": name,
            "Meta: _yoast_wpseo_metadesc": meta_desc
        }
    except Exception as e:
        print(f"❌ 抓取商品 {url} 失敗: {e}")
        return None
    finally:
        await page.close()

async def download_all_images(image_urls, output_base_dir="downloaded_media"):
    """
    下載所有圖片到本地，並保留其在 wp-content/uploads/YYYY/MM 的目錄結構。
    """
    print(f"開始下載 {len(image_urls)} 張圖片到 {output_base_dir}...")
    os.makedirs(output_base_dir, exist_ok=True)

    async with httpx.AsyncClient() as client:
        download_tasks = []
        for url in image_urls:
            download_tasks.append(download_single_image(client, url, output_base_dir))
        
        # 使用 asyncio.gather 並設定 return_exceptions=True，確保即使有部分下載失敗，其他任務也能繼續
        await asyncio.gather(*download_tasks, return_exceptions=True)
    print("✅ 所有圖片下載完成。")

async def download_single_image(client, url, output_base_dir):
    """
    下載單張圖片並儲存到對應的本地目錄。
    """
    try:
        parsed_url = urlparse(url)
        # 從 URL 中提取 /wp-content/uploads/YYYY/MM/filename.jpg 的路徑部分
        path_segments = parsed_url.path.split('/')
        
        # 找到 'uploads' 的索引，然後重建相對路徑
        uploads_index = path_segments.index('uploads')
        relative_path_parts = path_segments[uploads_index:]
        
        # 解碼 URL 編碼的檔名 (例如 %E5%9C%96.jpg -> 圖.jpg)
        filename = unquote(relative_path_parts[-1])
        # 重建目錄路徑，不包含檔名
        relative_dir = os.path.join(*relative_path_parts[:-1])
        
        local_dir = os.path.join(output_base_dir, relative_dir)
        os.makedirs(local_dir, exist_ok=True) # 確保本地目錄存在
        local_filepath = os.path.join(local_dir, filename)

        if os.path.exists(local_filepath):
            # print(f"  - 圖片已存在，跳過: {filename}") # 可選：如果需要詳細輸出已存在圖片
            return

        response = await client.get(url, timeout=30.0)
        response.raise_for_status() # 對於 4xx 或 5xx 響應拋出異常

        with open(local_filepath, "wb") as f:
            f.write(response.content)
        print(f"  - 下載成功: {filename}")
    except ValueError:
        print(f"  - 警告: URL 結構不符合預期，無法解析路徑: {url}")
    except httpx.HTTPStatusError as e:
        print(f"  - 下載失敗 (HTTP 錯誤 {e.response.status_code}): {url}")
    except httpx.RequestError as e:
        print(f"  - 下載失敗 (網路錯誤): {url} - {e}")
    except Exception as e:
        print(f"  - 下載失敗 (未知錯誤): {url} - {e}")

async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False) # 設為 False 可以觀察執行過程
        context = await browser.new_context(user_agent="Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36")
        page = await context.new_page()

        if await login(page):
            links = await get_links(page)
            
            # 新增：抓取並下載所有媒體庫圖片
            media_urls = await scrape_all_media_urls(page)
            storage_path = "downloaded_media"
            await download_all_images(media_urls, storage_path)
            
            # 將下載後的媒體資料夾壓縮成 ZIP
            zip_filename = "lsy_media_backup"
            shutil.make_archive(zip_filename, 'zip', storage_path)
            print(f"📦 媒體檔案已壓縮完成: {os.path.abspath(zip_filename + '.zip')}")

            # 使用 Semaphore 控制商品詳情頁的併發數，避免被網站封鎖
            sem = asyncio.Semaphore(5) 
            async def sem_scrape(link):
                async with sem:
                    return await scrape_detail(context, link)

            tasks = [sem_scrape(link) for link in links]
            scraped_data = await asyncio.gather(*tasks)
            results = [data for data in scraped_data if data]

            with open(OUTPUT_FILE, 'w', encoding='utf-8-sig', newline='') as f:
                writer = csv.DictWriter(f, fieldnames=WOO_HEADERS, extrasaction='ignore')
                writer.writeheader()
                writer.writerows(results)
            print(f"🎉 完成！檔案存在: {os.path.abspath(OUTPUT_FILE)}")
        await browser.close()

if __name__ == "__main__":
    asyncio.run(main())
