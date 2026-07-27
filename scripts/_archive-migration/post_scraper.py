#!/usr/bin/env python3
"""
post_scraper.py — 爬取舊站 www.lsylsy.com 所有文章（含草稿/待審核）

流程：
  1. 以管理員帳號登入 wp-admin，取得 Session Cookie
  2. 用 WP REST API（/wp-json/wp/v2/posts/{id}?_embed）逐篇抓取
     → 標題、日期、分類、標籤、摘要、內文 HTML、縮圖
  3. 將縮圖與內文圖片下載到本地 lsy_posts_images/
  4. 輸出 lsy_posts_export.json

用法：
  python3 scripts/python/post_scraper.py

輸出：
  lsy_posts_export.json   — 所有文章結構化資料
  lsy_posts_images/       — 下載的圖片檔案
"""

from __future__ import annotations

import asyncio
import json
import os
import re
import urllib.parse
import httpx
from playwright.async_api import async_playwright

USERNAME    = ""  # 舊站已停用；如需重跑請自行填入
PASSWORD    = ""  # 舊站已停用；如需重跑請自行填入
BASE_URL    = "https://www.lsylsy.com"
OUTPUT_JSON = "lsy_posts_export.json"
IMG_DIR     = "lsy_posts_images"


# ── 工具函式 ──────────────────────────────────────────────────────────────────

def clean_url(url: str) -> str:
    if url.startswith("//"): return "https:" + url
    if url.startswith("/"):  return BASE_URL + url
    return url

def strip_resize_suffix(url: str) -> str:
    """移除 WP 自動縮圖後綴（-300x200），取原圖"""
    url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp))', '', url, flags=re.I)
    return url.replace("-scaled", "")

async def download_image(client: httpx.AsyncClient, url: str, dest_dir: str) -> str | None:
    try:
        fname = re.sub(r'[^\w.\-]', '_', urllib.parse.urlparse(url).path.lstrip('/').replace('/', '_'))
        dest  = os.path.join(dest_dir, fname)
        if os.path.exists(dest):
            return dest
        resp = await client.get(url, timeout=20, follow_redirects=True)
        if resp.status_code == 200:
            with open(dest, 'wb') as f:
                f.write(resp.content)
            return dest
    except Exception as e:
        print(f"  ⚠️  圖片下載失敗 {url}: {e}")
    return None

# ── 數學驗證碼解題（格式：? + X = Y 或 X + ? = Y）──────────────────────────────

async def fill_math_captcha(page) -> bool:
    """偵測頁面上的數學驗證碼並自動填入答案，回傳是否有找到驗證碼"""
    text = await page.inner_text("body")
    m = re.search(r'(\d+)\s*\+\s*(\d+)\s*=\s*(\d+)', text)
    if not m:
        return False
    a, b, c = int(m.group(1)), int(m.group(2)), int(m.group(3))
    # 判斷哪個是未知數（最小的那個通常是答案位置）
    answer = c - b if a > b else c - a
    captcha_input = await page.query_selector(
        "input[name*='captcha'], input[id*='captcha'], input[name*='math'], input[id*='math']"
    )
    if captcha_input:
        await captcha_input.fill(str(answer))
        return True
    return False

# ── 登入（照 media_scraper.py，走前台 /my-account/）──────────────────────────────

async def login(page) -> bool:
    await page.goto(f"{BASE_URL}/my-account/", wait_until="domcontentloaded")
    await page.fill("input#username", USERNAME)
    await page.fill("input#password", PASSWORD)
    await fill_math_captcha(page)
    await page.click("input[name='login']")
    try:
        await page.wait_for_selector(".woocommerce-MyAccount-navigation", timeout=15000)
        print("🔑 登入成功")
        return True
    except Exception:
        print("❌ 登入失敗（帳密錯誤或驗證碼未解）")
        return False

async def handle_reauth(page) -> bool:
    """若被踢到重新登入頁（reauth=1），自動填表再試"""
    if "wp-login" not in page.url and "reauth" not in page.url:
        return True
    user = await page.query_selector("input#user_login, input#username, input[name='log']")
    pwd  = await page.query_selector("input#user_pass,  input#password,  input[name='pwd']")
    if user: await user.fill(USERNAME)
    if pwd:  await pwd.fill(PASSWORD)
    await fill_math_captcha(page)
    submit = await page.query_selector("input[type='submit'], button[type='submit']")
    if submit:
        await submit.click()
        await page.wait_for_load_state("domcontentloaded")
    return "wp-login" not in page.url and "reauth" not in page.url

# ── 從 wp-admin 收集已發佈文章 ID（排除回收桶）────────────────────────────────

async def collect_post_ids(page) -> list[str]:
    ids = []
    page_num = 1
    while True:
        url = f"{BASE_URL}/wp-admin/edit.php?post_status=publish&post_type=post&paged={page_num}"
        await page.goto(url, wait_until="networkidle")
        links = await page.query_selector_all("a")
        found = 0
        for a in links:
            href = await a.get_attribute("href") or ""
            if "post=" in href and "action=edit" in href:
                m = re.search(r'post=(\d+)', href)
                if m and m.group(1) not in ids:
                    ids.append(m.group(1))
                    found += 1
        if not found or not await page.query_selector("a.next-page"):
            break
        page_num += 1
    print(f"📋 找到 {len(ids)} 篇已發佈文章")
    return ids

# ── 進 wp-admin 編輯頁直接抓資料（完全不依賴 REST API）──────────────────────

async def scrape_post(post_id: str, page,
                      img_client: httpx.AsyncClient) -> dict | None:
    try:
        edit_url = f"{BASE_URL}/wp-admin/post.php?post={post_id}&action=edit"
        await page.goto(edit_url, wait_until="networkidle", timeout=45000)

        # 若被踢到重新登入，自動處理後再試一次
        if not await handle_reauth(page):
            print(f"  ❌ post_id={post_id} reauth 失敗")
            return None
        if "reauth" in page.url or "wp-login" in page.url:
            await page.goto(edit_url, wait_until="networkidle", timeout=45000)

        if await page.query_selector("#post-body, .editor-post-title, .block-editor") is None:
            print(f"  ❌ post_id={post_id} 無法開啟編輯頁 → {page.url}")
            return None

        is_gutenberg = await page.query_selector(".block-editor") is not None

        # 標題
        if is_gutenberg:
            title_el = await page.query_selector(".editor-post-title__input, h1.wp-block-post-title")
            title = (await title_el.inner_text()).strip() if title_el else "未命名"
        else:
            title_el = await page.query_selector("input#title")
            title = (await title_el.input_value()).strip() if title_el else "未命名"

        # 日期 + 狀態（用 JS 從 WP 全域變數讀，Classic / Gutenberg 皆適用）
        meta = await page.evaluate("""() => {
            try {
                if (typeof wp !== 'undefined' && wp.data) {
                    const sel = wp.data.select('core/editor');
                    return {
                        date:   sel.getEditedPostAttribute('date') || '',
                        status: sel.getEditedPostAttribute('status') || '',
                    };
                }
            } catch(e) {}
            // Classic Editor fallback
            const aa = document.querySelector('input#aa');
            const mm = document.querySelector('input#mm');
            const jj = document.querySelector('input#jj');
            const st = document.querySelector('select#post_status');
            return {
                date:   (aa && mm && jj) ? aa.value+'-'+mm.value.padStart(2,'0')+'-'+jj.value.padStart(2,'0') : '',
                status: st ? st.value : '',
            };
        }""")
        date   = (meta.get("date") or "")[:10]
        status = meta.get("status") or "unknown"

        # 分類
        cat_els = await page.query_selector_all(
            ".categorychecklist input[type=checkbox]:checked, "
            ".editor-post-taxonomies__hierarchical-terms-choice input:checked"
        )
        categories = []
        for c in cat_els:
            cid = await c.get_attribute("id")
            lbl = await page.query_selector(f"label[for='{cid}']") if cid else None
            if lbl:
                categories.append((await lbl.inner_text()).strip())

        # 標籤
        tags_raw = await page.evaluate("""() => {
            const el = document.querySelector('.tagsdiv-post_tag .the-tags, input.the-tags');
            return el ? el.value : '';
        }""")
        tags = [t.strip() for t in tags_raw.split(",") if t.strip()]

        # 內文（Classic TinyMCE 或 Gutenberg JS API）
        content = await page.evaluate("""() => {
            try {
                if (typeof wp !== 'undefined' && wp.data) {
                    const c = wp.data.select('core/editor').getEditedPostContent();
                    if (c) return c;
                }
            } catch(e) {}
            if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
                return tinymce.get('content').getContent();
            }
            const ta = document.querySelector('#content');
            return ta ? ta.value : '';
        }""")

        # 摘要
        excerpt = await page.evaluate("""() => {
            const el = document.querySelector('textarea#excerpt, .editor-post-excerpt textarea');
            return el ? el.value : '';
        }""")
        if not excerpt and content:
            excerpt = ' '.join(re.sub(r'<[^>]+>', ' ', content).split())[:200]

        # 縮圖
        thumb_url, thumb_local = "", None
        thumb_img = await page.query_selector("#set-post-thumbnail img, .editor-post-featured-image img")
        if thumb_img:
            src = await thumb_img.get_attribute("src") or ""
            if src:
                thumb_url   = strip_resize_suffix(clean_url(src))
                thumb_local = await download_image(img_client, thumb_url, IMG_DIR)

        # 內文圖片下載
        img_map: dict[str, str] = {}
        for src in re.findall(r'src=["\']([^"\']+)["\']', content):
            if src.startswith("data:"):
                continue
            orig = strip_resize_suffix(clean_url(src))
            if orig not in img_map:
                local = await download_image(img_client, orig, IMG_DIR)
                img_map[orig] = local or orig

        print(f"  ✅ [{date}] [{status}] {title[:50]}")
        return {
            "post_id":    post_id,
            "url":        f"{BASE_URL}/?p={post_id}",
            "title":      title,
            "date":       date,
            "status":     status,
            "categories": categories,
            "tags":       tags,
            "excerpt":    excerpt,
            "thumbnail":  {"remote": thumb_url, "local": thumb_local},
            "content":    content,
            "image_map":  img_map,
        }

    except Exception as e:
        print(f"  ❌ post_id={post_id} 失敗: {e}")
        return None

# ── 主流程 ────────────────────────────────────────────────────────────────────

async def main():
    os.makedirs(IMG_DIR, exist_ok=True)

    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=False)
        context = await browser.new_context(user_agent="Mozilla/5.0")
        page    = await context.new_page()

        if not await login(page):
            await browser.close()
            return

        post_ids = await collect_post_ids(page)
        if not post_ids:
            print("⚠️  找不到任何已發佈文章")
            await browser.close()
            return

        print(f"\n🚀 開始爬取 {len(post_ids)} 篇文章...\n")

        async with httpx.AsyncClient(headers={"User-Agent": "Mozilla/5.0"}) as img_client:
            results = []
            for pid in post_ids:
                r = await scrape_post(pid, page, img_client)
                if r:
                    results.append(r)

        await browser.close()

    results.sort(key=lambda x: x.get("date", ""), reverse=True)

    with open(OUTPUT_JSON, 'w', encoding='utf-8') as f:
        json.dump(results, f, ensure_ascii=False, indent=2)

    print(f"\n🎉 完成！共 {len(results)} 篇")
    print(f"   JSON → {os.path.abspath(OUTPUT_JSON)}")
    print(f"   圖片 → {os.path.abspath(IMG_DIR)}/")

if __name__ == "__main__":
    asyncio.run(main())
