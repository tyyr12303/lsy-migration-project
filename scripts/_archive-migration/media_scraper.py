import asyncio
import re
import os
import shutil
import httpx
from urllib.parse import urlparse, unquote
from playwright.async_api import async_playwright

# --- 設定區域 ---
USERNAME = ""  # 舊站已停用；如需重跑請自行填入
PASSWORD = ""  # 舊站已停用；如需重跑請自行填入
STORAGE_PATH = "downloaded_media"
ZIP_FILENAME = "lsy_media_backup"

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

async def scrape_all_media_urls(page):
    print("正在切換至『清單模式』並篩選『僅圖片』以節省抓取時間...") # cite: 1
    # 強制進入清單模式、套用圖片篩選 (attachment_filter=post_mime_type:image) # cite: 1
    await page.goto("https://www.lsylsy.com/wp-admin/upload.php?mode=list&attachment_filter=post_mime_type:image", wait_until="networkidle")
    
    try:
        await page.wait_for_selector("#the-list", timeout=15000)
    except:
        print("❌ 無法載入媒體庫頁面")
        return set()

    all_image_urls = set()
    page_num = 1
    
    while True:
        # 抓取當前頁面所有媒體項目行
        rows = await page.query_selector_all("#the-list tr")
        for row in rows:
            # 尋找行內任何 img 標籤，並檢查其 src 屬性是否包含 /uploads/
            img_el = await row.query_selector("img")
            if img_el:
                src = await img_el.get_attribute("src")
                if src and "/uploads/" in src:
                    # --- 修正：補全相對路徑 ---
                    if src.startswith("//"): src = "https:" + src
                    elif src.startswith("/"): src = "https://www.lsylsy.com" + src

                    # 強力還原原圖：移除尺寸後綴 (如 -150x150) 以及 -scaled (WP 2560px 限制)
                    original_url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp|svg))', '', src)
                    original_url = original_url.replace("-scaled", "")
                    all_image_urls.add(original_url)
        # --- 暴力掃描模式：直接抓取整頁 HTML 中所有符合 uploads 路徑的字串 ---
        content = await page.content()
        # 尋找所有包含 uploads 路徑的網址（包含相對與絕對路徑）
        found_urls = re.findall(r'(?:https?://[^"\'>\s]+)?\/wp-content\/uploads\/[0-9]{4}\/[0-9]{2}\/[^"\'>\s]+\.(?:jpg|jpeg|png|gif|webp|svg)', content, re.IGNORECASE)
        
        for url in found_urls:
            # --- 修正：補全相對路徑 ---
            if url.startswith("/"): url = "https://www.lsylsy.com" + url
            
            # 還原原圖邏輯
            clean_url = re.sub(r'-\d+x\d+(?=\.(?:jpg|jpeg|png|gif|webp|svg))', '', url)
            clean_url = clean_url.replace("-scaled", "")
            all_image_urls.add(clean_url)

        current_page_count = len(all_image_urls)
        print(f"  - 已收集 {current_page_count} 個圖片網址...")
        print(f"  - 第 {page_num} 頁處理完成，目前累計收集 {len(all_image_urls)} 個唯一圖片網址...")

        # 點擊下一頁
        next_page = await page.query_selector("a.next-page:not(.disabled)")
        if next_page:
            await next_page.click()
            await page.wait_for_load_state("networkidle")
            # 增加一個小延遲，確保頁面完全渲染
            page_num += 1
            await asyncio.sleep(1)
        else:
            print("✨ 已到達媒體庫最後一頁。")
            break
            
    return all_image_urls

async def download_single_image(client, url, output_base_dir):
    try:
        parsed_url = urlparse(url)
        path_segments = parsed_url.path.split('/')
        uploads_index = path_segments.index('uploads')
        relative_path_parts = path_segments[uploads_index:]
        filename = unquote(relative_path_parts[-1])
        relative_dir = os.path.join(*relative_path_parts[:-1])
        
        local_dir = os.path.join(output_base_dir, relative_dir)
        os.makedirs(local_dir, exist_ok=True)
        local_filepath = os.path.join(local_dir, filename)

        if os.path.exists(local_filepath): return

        response = await client.get(url, timeout=30.0)
        if response.status_code == 200:
            with open(local_filepath, "wb") as f:
                f.write(response.content)
            print(f"  - 下載成功: {filename}")
    except Exception as e:
        print(f"  - 下載失敗: {url} ({e})")

async def download_all_images(image_urls, output_base_dir):
    print(f"開始下載 {len(image_urls)} 張圖片...")
    
    # --- 新增：限制同時下載數量，避免被封鎖或記憶體耗盡 ---
    sem = asyncio.Semaphore(10) 
    
    async def sem_download(client, url):
        async with sem:
            return await download_single_image(client, url, output_base_dir)

    async with httpx.AsyncClient() as client:
        tasks = [sem_download(client, url) for url in image_urls]
        await asyncio.gather(*tasks, return_exceptions=True)

async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False)
        context = await browser.new_context()
        page = await context.new_page()

        if await login(page):
            media_urls = await scrape_all_media_urls(page)
            if media_urls:
                await download_all_images(media_urls, STORAGE_PATH)
                shutil.make_archive(ZIP_FILENAME, 'zip', STORAGE_PATH)
                print(f"📦 壓縮完成: {os.path.abspath(ZIP_FILENAME + '.zip')}")
            else:
                print("⚠️ 未找到任何圖片。")
        await browser.close()

if __name__ == "__main__":
    asyncio.run(main())