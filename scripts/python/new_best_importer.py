#!/usr/bin/env python3
"""
new_best_importer.py — 從舊站抓取「新品上市」與「銷售排行」頁面圖片，上傳到新站

流程：
  1. 登入舊站，抓取 /new-products/ 與 /best-sold-chart/ 兩頁圖片
  2. 下載圖片到本地 lsy_newbest_images/
  3. 上傳到新站 WordPress 媒體庫（REST API）
  4. 輸出 new_products_urls.json / best_sold_urls.json

用法：
  python3 scripts/python/new_best_importer.py
"""

from __future__ import annotations

import asyncio
import base64
import json
import mimetypes
import os
import re
import urllib.parse
import httpx
from playwright.async_api import async_playwright
from config import NEW_SITE as NEW_SITE_URL, WP_USER, WP_APP_PASS as APP_PASSWORD

OLD_BASE     = "https://www.lsylsy.com"

IMG_DIR      = "lsy_newbest_images"

def safe_ascii(s: str) -> str:
    return re.sub(r'[^\x00-\x7F]', '_', s)

def auth_header() -> str:
    return base64.b64encode(f"{WP_USER}:{APP_PASSWORD}".encode()).decode()

def clean_url(url: str) -> str:
    if url.startswith("//"): return "https:" + url
    if url.startswith("/"):  return OLD_BASE + url
    return url

def strip_resize(url: str) -> str:
    url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp))', '', url, flags=re.I)
    return url.replace("-scaled", "")

async def fill_math_captcha(page) -> bool:
    text = await page.inner_text("body")
    m = re.search(r'(\d+)\s*\+\s*(\d+)\s*=\s*(\d+)', text)
    if not m: return False
    a, b, c = int(m.group(1)), int(m.group(2)), int(m.group(3))
    answer = c - b if a > b else c - a
    inp = await page.query_selector(
        "input[name*='captcha'], input[id*='captcha'], input[name*='math'], input[id*='math']")
    if inp:
        await inp.fill(str(answer))
        return True
    return False

async def login(page) -> bool:
    await page.goto(f"{OLD_BASE}/my-account/", wait_until="domcontentloaded")
    await page.fill("input#username", USERNAME)
    await page.fill("input#password", PASSWORD)
    await fill_math_captcha(page)
    await page.click("input[name='login']")
    try:
        await page.wait_for_selector(".woocommerce-MyAccount-navigation", timeout=15000)
        print("🔑 登入成功")
        return True
    except Exception:
        print("⚠️  登入失敗，以訪客繼續")
        return False

async def scrape_images(page, url: str, selector: str) -> list[dict]:
    await page.goto(url, wait_until="networkidle", timeout=45000)
    print(f"  📄 {await page.title()}")
    items = await page.evaluate(f"""() => {{
        const results = [];
        document.querySelectorAll('{selector}').forEach(wrapper => {{
            const img = wrapper.querySelector('img');
            if (!img) return;
            const src = img.getAttribute('src') || '';
            if (!src || src.startsWith('data:')) return;
            const frame = wrapper.closest('.image_frame');
            let link = null;
            if (frame && !frame.classList.contains('no_link')) {{
                const a = wrapper.querySelector('a');
                if (a) link = a.getAttribute('href');
            }}
            results.push({{ img_url: src, link_url: link }});
        }});
        return results;
    }}""")
    return items

async def download_image(client: httpx.AsyncClient, url: str) -> str | None:
    try:
        fname = re.sub(r'[^\w.\-]', '_', urllib.parse.urlparse(url).path.lstrip('/').replace('/', '_'))
        dest  = os.path.join(IMG_DIR, fname)
        if os.path.exists(dest):
            print(f"  ⏭️  {fname} 已存在")
            return dest
        resp = await client.get(url, timeout=30, follow_redirects=True)
        if resp.status_code == 200:
            with open(dest, 'wb') as f: f.write(resp.content)
            print(f"  ⬇️  {fname}")
            return dest
    except Exception as e:
        print(f"  ⚠️  {url}: {e}")
    return None

async def upload_image(client: httpx.AsyncClient, local_path: str) -> str | None:
    fname = os.path.basename(local_path)
    mime  = mimetypes.guess_type(fname)[0] or "image/jpeg"
    with open(local_path, "rb") as f: data = f.read()
    resp = await client.post(
        f"{NEW_SITE_URL}/wp-json/wp/v2/media",
        content=data,
        headers={
            "Authorization":       f"Basic {auth_header()}",
            "Content-Disposition": f'attachment; filename="{safe_ascii(fname)}"',
            "Content-Type":        mime,
        },
        timeout=60,
    )
    if resp.status_code == 201:
        url = resp.json()["source_url"]
        print(f"  🖼️  → {url}")
        return url
    print(f"  ⚠️  上傳失敗 {fname}: HTTP {resp.status_code}")
    return None

async def process_page(page, dl_client, up_client, label: str, url: str, out_file: str):
    print(f"\n{'='*50}\n🔍 {label}: {url}")
    items = await scrape_images(page, url, '.image_wrapper')
    print(f"  📸 找到 {len(items)} 張")

    print(f"  ⬇️  下載...")
    for item in items:
        orig = strip_resize(clean_url(item["img_url"]))
        item["orig_url"] = orig
        item["local"]    = await download_image(dl_client, orig)

    print(f"  ⬆️  上傳...")
    for item in items:
        if item.get("local") and os.path.isfile(item["local"]):
            item["new_url"] = await upload_image(up_client, item["local"])
        else:
            item["new_url"] = None
        if item.get("link_url"):
            item["link_url"] = item["link_url"].replace(OLD_BASE, "")

    with open(out_file, "w", encoding="utf-8") as f:
        json.dump(items, f, ensure_ascii=False, indent=2)
    print(f"  ✅ 結果 → {out_file}")
    return items

async def main():
    os.makedirs(IMG_DIR, exist_ok=True)

    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False)
        context = await browser.new_context(user_agent="Mozilla/5.0")
        page    = await context.new_page()
        await login(page)

        async with httpx.AsyncClient(headers={"User-Agent": "Mozilla/5.0"}) as dl:
            async with httpx.AsyncClient() as up:
                new_items  = await process_page(page, dl, up,
                    "新品上市", f"{OLD_BASE}/new-products/",
                    "new_products_urls.json")
                best_items = await process_page(page, dl, up,
                    "銷售排行", f"{OLD_BASE}/best-sale-chart/",
                    "best_sold_urls.json")

        await browser.close()

    # 印出摘要
    print("\n\n📋 新品上市 圖片清單：")
    for i, item in enumerate(new_items):
        print(f"  [{i}] {item.get('new_url','(失敗)')} | link={item.get('link_url')}")

    print("\n📋 銷售排行 圖片清單：")
    for i, item in enumerate(best_items):
        print(f"  [{i}] {item.get('new_url','(失敗)')} | link={item.get('link_url')}")

if __name__ == "__main__":
    asyncio.run(main())
