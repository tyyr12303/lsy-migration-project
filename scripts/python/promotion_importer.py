#!/usr/bin/env python3
"""
promotion_importer.py — 從舊站 /activity/ 抓取促銷圖片，上傳到新站，並產生 PHP 硬碼 HTML

流程：
  1. 用 Playwright 登入舊站，抓取 /activity/ 頁面所有圖片 src 與連結
  2. 下載圖片到本地 lsy_promotion_images/
  3. 上傳到新站 WordPress 媒體庫（REST API）
  4. 輸出可貼入 page-promotion.php 的 PHP 硬碼 HTML

用法：
  python3 scripts/python/promotion_importer.py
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

# ── 舊站設定 ──────────────────────────────────────────────────────────────────
OLD_BASE   = "https://www.lsylsy.com"

# ── 新站設定 ──────────────────────────────────────────────────────────────────

IMG_DIR      = "lsy_promotion_images"
OUTPUT_PHP   = "promotion_content_snippet.php"

# ── 工具函式 ──────────────────────────────────────────────────────────────────

def safe_ascii(filename: str) -> str:
    return re.sub(r'[^\x00-\x7F]', '_', filename)

def auth_header() -> str:
    return base64.b64encode(f"{WP_USER}:{APP_PASSWORD}".encode()).decode()

def clean_url(url: str) -> str:
    if url.startswith("//"): return "https:" + url
    if url.startswith("/"):  return OLD_BASE + url
    return url

def strip_resize_suffix(url: str) -> str:
    url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp))', '', url, flags=re.I)
    return url.replace("-scaled", "")

async def fill_math_captcha(page) -> bool:
    text = await page.inner_text("body")
    m = re.search(r'(\d+)\s*\+\s*(\d+)\s*=\s*(\d+)', text)
    if not m:
        return False
    a, b, c = int(m.group(1)), int(m.group(2)), int(m.group(3))
    answer = c - b if a > b else c - a
    captcha_input = await page.query_selector(
        "input[name*='captcha'], input[id*='captcha'], input[name*='math'], input[id*='math']"
    )
    if captcha_input:
        await captcha_input.fill(str(answer))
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
        print("⚠️  登入失敗，嘗試以訪客身份抓取...")
        return False  # 仍繼續，/activity/ 可能公開

async def download_image(client: httpx.AsyncClient, url: str) -> str | None:
    try:
        fname = re.sub(r'[^\w.\-]', '_', urllib.parse.urlparse(url).path.lstrip('/').replace('/', '_'))
        dest  = os.path.join(IMG_DIR, fname)
        if os.path.exists(dest):
            print(f"  ⏭️  {fname} 已存在，跳過下載")
            return dest
        resp = await client.get(url, timeout=30, follow_redirects=True)
        if resp.status_code == 200:
            with open(dest, 'wb') as f:
                f.write(resp.content)
            print(f"  ⬇️  {fname}")
            return dest
        else:
            print(f"  ⚠️  下載失敗 {url}: HTTP {resp.status_code}")
    except Exception as e:
        print(f"  ⚠️  下載異常 {url}: {e}")
    return None

async def upload_image(client: httpx.AsyncClient, local_path: str) -> tuple[str, int] | None:
    filename = os.path.basename(local_path)
    mime     = mimetypes.guess_type(filename)[0] or "image/jpeg"
    try:
        with open(local_path, "rb") as f:
            data = f.read()
        resp = await client.post(
            f"{NEW_SITE_URL}/wp-json/wp/v2/media",
            content=data,
            headers={
                "Authorization":       f"Basic {auth_header()}",
                "Content-Disposition": f'attachment; filename="{safe_ascii(filename)}"',
                "Content-Type":        mime,
            },
            timeout=60,
        )
        if resp.status_code == 201:
            body = resp.json()
            print(f"  🖼️  上傳 → {body['source_url']}")
            return body["source_url"], body["id"]
        else:
            print(f"  ⚠️  上傳失敗 {filename}: HTTP {resp.status_code} {resp.text[:100]}")
    except Exception as e:
        print(f"  ⚠️  上傳異常 {filename}: {e}")
    return None

# ── 從頁面抓圖片清單 ──────────────────────────────────────────────────────────

async def scrape_activity_images(page) -> list[dict]:
    """回傳 [{"img_url": ..., "link_url": ... or None}]"""
    await page.goto(f"{OLD_BASE}/activity/", wait_until="networkidle", timeout=45000)
    print(f"📄 頁面標題：{await page.title()}")

    # 抓主內容區所有圖片（BeTheme 的 .image_frame > .image_wrapper）
    items = await page.evaluate("""() => {
        const results = [];
        // 找所有 image_wrapper 裡的 img
        document.querySelectorAll('.image_wrapper').forEach(wrapper => {
            const img = wrapper.querySelector('img');
            if (!img) return;
            let src = img.getAttribute('src') || '';
            if (!src || src.startsWith('data:')) return;

            // 找最近的 a 標籤（不是 .image_links 裡的那個）
            const frame = wrapper.closest('.image_frame');
            let link = null;
            if (frame && !frame.classList.contains('no_link')) {
                const a = wrapper.querySelector('a');
                if (a) link = a.getAttribute('href');
            }
            results.push({ img_url: src, link_url: link });
        });
        return results;
    }""")

    print(f"📸 找到 {len(items)} 張圖片")
    return items

# ── 主流程 ────────────────────────────────────────────────────────────────────

async def main():
    os.makedirs(IMG_DIR, exist_ok=True)

    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False)
        context = await browser.new_context(user_agent="Mozilla/5.0")
        page    = await context.new_page()

        await login(page)
        items = await scrape_activity_images(page)
        await browser.close()

    if not items:
        print("❌ 找不到任何圖片，請確認 /activity/ 頁面可存取")
        return

    print(f"\n⬇️  下載 {len(items)} 張圖片...")
    async with httpx.AsyncClient(headers={"User-Agent": "Mozilla/5.0"}) as dl_client:
        for item in items:
            orig = strip_resize_suffix(clean_url(item["img_url"]))
            item["orig_url"] = orig
            item["local"]    = await download_image(dl_client, orig)

    print(f"\n⬆️  上傳到新站...")
    async with httpx.AsyncClient() as up_client:
        for item in items:
            if item.get("local") and os.path.isfile(item["local"]):
                result = await upload_image(up_client, item["local"])
                item["new_url"] = result[0] if result else None
            else:
                item["new_url"] = None

    # 產生 PHP 硬碼 HTML
    lines = []
    for item in items:
        url = item.get("new_url") or item.get("orig_url", "")
        link = item.get("link_url")
        # 將連結中的舊域名替換成新域名
        if link:
            link = link.replace(OLD_BASE, NEW_SITE_URL)
        if link:
            lines.append(
                f'<a href="{link}">'
                f'<img src="{url}" alt="" style="display:block;width:100%;height:auto;">'
                f'</a>'
            )
        else:
            lines.append(
                f'<img src="{url}" alt="" style="display:block;width:100%;height:auto;">'
            )

    php_snippet = "\n".join(lines)
    with open(OUTPUT_PHP, "w", encoding="utf-8") as f:
        f.write(php_snippet)

    print(f"\n✅ 完成！PHP 片段已存到：{OUTPUT_PHP}")
    print("   將此內容貼入 page-promotion.php 的 .promotion-content 區塊")
    print("\n── 預覽（前3行）──")
    for line in lines[:3]:
        print(line[:120])

if __name__ == "__main__":
    asyncio.run(main())
