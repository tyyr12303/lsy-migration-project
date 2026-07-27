#!/usr/bin/env python3
"""
post_importer.py — 將 lsy_posts_export.json 匯入新站 WordPress

流程：
  1. 讀取 lsy_posts_export.json（由 post_scraper.py 產生）
  2. 將縮圖與內文圖片上傳至新站 media library（REST API）
  3. 把文章 content 裡的舊域名替換成新域名
  4. 用 REST API 在新站建立文章（含分類、特色圖片、日期）

用法：
  python3 scripts/python/post_importer.py

前置條件：
  - 已執行 post_scraper.py，產生 lsy_posts_export.json 與 lsy_posts_images/
  - 新站 wp-admin → 使用者 → 個人資料 → Application Passwords → 新增後填入下方
"""

from __future__ import annotations

import asyncio
import base64
import json
import mimetypes
import os
import re
import httpx
from config import NEW_SITE as NEW_SITE_URL, WP_USER, WP_APP_PASS as APP_PASSWORD

# ── 設定區域 ─────────────────────────────────────────────────────────────────

OLD_DOMAIN   = "https://www.lsylsy.com"

INPUT_JSON = "lsy_posts_export.json"
IMG_DIR    = "lsy_posts_images"

CONCURRENCY = 3   # 1GB RAM 主機，控制並發

# ── 認證 header ───────────────────────────────────────────────────────────────

def safe_ascii(filename: str) -> str:
    """把非 ASCII 字元替換成底線，讓 Content-Disposition header 不出錯"""
    return re.sub(r'[^\x00-\x7F]', '_', filename)

def auth_header() -> str:
    return base64.b64encode(f"{WP_USER}:{APP_PASSWORD}".encode()).decode()

# ── 上傳單張圖片，回傳 (新 URL, media_id) ─────────────────────────────────────

async def upload_image(client: httpx.AsyncClient, local_path: str) -> tuple[str, int] | None:
    if not os.path.isfile(local_path):
        return None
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
            print(f"  🖼️  {filename} → {body['source_url']}")
            return body["source_url"], body["id"]
        else:
            print(f"  ⚠️  圖片上傳失敗 {filename}: HTTP {resp.status_code}")
            return None
    except Exception as e:
        print(f"  ⚠️  圖片上傳異常 {filename}: {e}")
        return None

# ── 確保分類存在，回傳分類 ID ──────────────────────────────────────────────────

_cat_cache: dict[str, int] = {}

async def get_or_create_category(client: httpx.AsyncClient, name: str) -> int | None:
    if name in _cat_cache:
        return _cat_cache[name]
    hdrs = {"Authorization": f"Basic {auth_header()}"}
    # 先搜尋
    resp = await client.get(
        f"{NEW_SITE_URL}/wp-json/wp/v2/categories",
        params={"search": name, "per_page": 5},
        headers=hdrs,
    )
    for cat in resp.json():
        if cat["name"] == name:
            _cat_cache[name] = cat["id"]
            return cat["id"]
    # 不存在則建立
    resp = await client.post(
        f"{NEW_SITE_URL}/wp-json/wp/v2/categories",
        json={"name": name},
        headers=hdrs,
    )
    if resp.status_code == 201:
        cid = resp.json()["id"]
        _cat_cache[name] = cid
        return cid
    return None

# ── 匯入單篇文章 ──────────────────────────────────────────────────────────────

async def import_post(client: httpx.AsyncClient, post: dict) -> bool:
    title = post.get("title", "未命名")
    print(f"\n📝 [{post.get('date', '')}] {title[:50]}")

    # 1. 上傳縮圖
    featured_media = 0
    thumb = post.get("thumbnail", {})
    local_thumb = thumb.get("local") or ""
    if local_thumb and os.path.isfile(local_thumb):
        result = await upload_image(client, local_thumb)
        if result:
            _, featured_media = result

    # 2. 上傳內文圖片，建立 URL 對照表
    url_map: dict[str, str] = {}
    for old_url, local_path in (post.get("image_map") or {}).items():
        if local_path and os.path.isfile(local_path):
            result = await upload_image(client, local_path)
            if result:
                new_url, _ = result
                url_map[old_url] = new_url

    # 3. 替換內文 URL（舊域名 → 新域名，再套用圖片對照表）
    content = post.get("content", "")
    content = content.replace(OLD_DOMAIN, NEW_SITE_URL)
    for old_url, new_url in url_map.items():
        content = content.replace(old_url, new_url)

    # 4. 分類 ID
    cat_ids = []
    for name in (post.get("categories") or []):
        cid = await get_or_create_category(client, name)
        if cid:
            cat_ids.append(cid)

    # 5. 建立文章
    payload: dict = {
        "title":   title,
        "content": content,
        "excerpt": post.get("excerpt", ""),
        "status":  "publish",
    }
    if re.match(r'\d{4}-\d{2}-\d{2}', post.get("date", "")):
        payload["date"] = post["date"] + "T00:00:00"
    if cat_ids:
        payload["categories"] = cat_ids
    if featured_media:
        payload["featured_media"] = featured_media

    resp = await client.post(
        f"{NEW_SITE_URL}/wp-json/wp/v2/posts",
        json=payload,
        headers={"Authorization": f"Basic {auth_header()}"},
        timeout=30,
    )
    if resp.status_code == 201:
        link = resp.json().get("link", "")
        print(f"  ✅ 建立成功 → {link}")
        return True
    else:
        print(f"  ❌ 建立失敗: HTTP {resp.status_code} {resp.text[:200]}")
        return False

# ── 主流程 ────────────────────────────────────────────────────────────────────

async def main():
    if not os.path.isfile(INPUT_JSON):
        print(f"❌ 找不到 {INPUT_JSON}，請先執行 post_scraper.py")
        return

    with open(INPUT_JSON, encoding="utf-8") as f:
        posts = json.load(f)

    print(f"📦 共 {len(posts)} 篇文章，開始匯入至 {NEW_SITE_URL}\n")

    async with httpx.AsyncClient() as client:
        ok = fail = 0
        for post in posts:
            if await import_post(client, post):
                ok += 1
            else:
                fail += 1

    print(f"\n🎉 完成！{ok} 篇成功 / {fail} 篇失敗")

if __name__ == "__main__":
    asyncio.run(main())
