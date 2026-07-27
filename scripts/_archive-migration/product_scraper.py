import asyncio
import csv
import re
import os
from playwright.async_api import async_playwright

# --- 設定區域 ---
USERNAME = ""  # 舊站已停用；如需重跑請自行填入
PASSWORD = ""  # 舊站已停用；如需重跑請自行填入
OUTPUT_FILE = "lsy_products_export.csv"
WOO_HEADERS = [
    "Type", "SKU", "Name", "Published", "Visibility in catalog", 
    "Tax status", "Tax class", "Short description", "Description", 
    "In stock?", "Regular price", "Sale price", "Categories", "Images", "Slug",
    "Meta: _yoast_wpseo_title", "Meta: _yoast_wpseo_metadesc"
]

def generate_slug(name, sku=""):
    slug = re.sub(r'\b(ml|g|oz)\b', '', name.lower())
    slug = slug.replace(" ", "-")
    slug = re.sub(r'[^a-z0-9\-]', '', slug)
    slug = re.sub(r'-+', '-', slug)
    return slug[:40].strip('-') or (sku.lower() if sku else "product")

def clean_html_content(html, product_name):
    if not html: return ""
    img_urls = re.findall(r'src=["\'](https?://[^"\']+|/[^"\']+)["\']', html)
    clean_blocks = []
    for url in img_urls:
        if url.startswith('/'): url = f"https://www.lsylsy.com{url}"
        clean_blocks.append(f'<p style="text-align:center;"><img src="{url}" alt="{product_name}" loading="lazy" style="max-width:100%; height:auto;" /></p>')
    text = re.sub(r'<[^>]+>', ' ', re.sub(r'<img[^>]*>', '', html))
    text = " ".join(text.split())
    return f'<div class="product-imported-content"><h3>{product_name}</h3><p>{text}</p>{"".join(clean_blocks)}</div>'

async def login(page):
    await page.goto("https://www.lsylsy.com/my-account/")
    await page.fill("input#username", USERNAME); await page.fill("input#password", PASSWORD)
    await page.click("input[name='login']")
    return await page.query_selector(".woocommerce-MyAccount-navigation") is not None

async def get_links(page):
    product_links = set()
    await page.goto("https://www.lsylsy.com/shop/", wait_until="domcontentloaded")
    cat_els = await page.query_selector_all(".product-categories a")
    cat_urls = [await el.get_attribute("href") for el in cat_els]
    
    for cat_url in list(set(cat_urls)):
        print(f"正在掃描分類: {cat_url}")
        await page.goto(cat_url, wait_until="domcontentloaded")
        while True:
            items = await page.query_selector_all("a")
            for item in items:
                href = await item.get_attribute("href")
                if href and "/product/" in href and "/product-category/" not in href:
                    product_links.add(href.split('?')[0].rstrip('/'))
            next_btn = await page.query_selector("a.next.page-numbers")
            if next_btn: 
                await next_btn.click(); await page.wait_for_load_state("domcontentloaded")
            else: break
    return list(product_links)

async def scrape_detail(context, url):
    page = await context.new_page()
    try:
        await page.goto(url, wait_until="networkidle", timeout=45000)
        name = await page.inner_text("h1.product_title") if await page.query_selector("h1.product_title") else "未命名"
        sku_el = await page.query_selector(".sku")
        sku = await sku_el.inner_text() if sku_el else ""
        
        meta_el = await page.query_selector('meta[name="description"]')
        meta_desc = await meta_el.get_attribute("content") if meta_el else f"立即選購 {name}"

        cat_els = await page.query_selector_all(".posted_in a")
        cats = [await c.inner_text() for c in cat_els]
        if cats and (cats[-1] in ["彩妝", "保養"]): cats.reverse()
        
        price_text = await page.inner_text(".summary .price") if await page.query_selector(".summary .price") else ""
        nums = sorted([int(n.replace(',', '')) for n in re.findall(r'\d[\d,]*', price_text)], reverse=True)
        
        short_desc = await page.inner_html(".woocommerce-product-details__short-description") if await page.query_selector(".woocommerce-product-details__short-description") else ""
        full_desc = await page.inner_html("#tab-description") if await page.query_selector("#tab-description") else ""

        imgs = []
        img_els = await page.query_selector_all(".woocommerce-product-gallery__image img, .wp-post-image")
        for img in img_els:
            src = await img.get_attribute("data-large_image") or await img.get_attribute("src")
            if src and not src.startswith("data:"):
                # 清洗：移除 WP 自動產生的縮圖尺寸後綴，確保匯入的是高品質原圖
                src = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp|svg))', '', src)
                src = src.replace("-scaled", "")
                
                if src.startswith("//"): src = "https:" + src
                elif src.startswith("/"): src = "https://www.lsylsy.com" + src
                if src not in imgs: imgs.append(src)

        return {
            "Type": "simple", "SKU": sku, "Name": name, "Published": 1, "Visibility in catalog": "visible",
            "Tax status": "taxable", "Tax class": "standard",
            "Short description": clean_html_content(short_desc, name),
            "Description": clean_html_content(full_desc, name),
            "In stock?": 1, "Regular price": nums[0] if nums else "", "Sale price": nums[1] if len(nums)>1 else "",
            "Images": ",".join(imgs), "Categories": ">".join(cats), "Slug": generate_slug(name, sku),
            "Meta: _yoast_wpseo_title": name, "Meta: _yoast_wpseo_metadesc": meta_desc
        }
    except: return None
    finally: await page.close()

async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False)
        context = await browser.new_context(user_agent="Mozilla/5.0")
        page = await context.new_page()
        if await login(page):
            links = await get_links(page)
            sem = asyncio.Semaphore(5)
            async def sem_scrape(link):
                async with sem: return await scrape_detail(context, link)
            results = [r for r in await asyncio.gather(*[sem_scrape(l) for l in links]) if r]
            with open(OUTPUT_FILE, 'w', encoding='utf-8-sig', newline='') as f:
                writer = csv.DictWriter(f, fieldnames=WOO_HEADERS, extrasaction='ignore')
                writer.writeheader(); writer.writerows(results)
            print(f"🎉 CSV 完成: {os.path.abspath(OUTPUT_FILE)}")
        await browser.close()

if __name__ == "__main__":
    asyncio.run(main())