#!/usr/bin/env python3
"""
遷移舊站靜態頁面到新站
- 隱私權條款 /privacy-terms/ → /privacy/
- 服務條款   /term-of-service/ → /terms/
"""
import re, base64, httpx
from config import NEW_SITE, WP_USER as NEW_USER, WP_APP_PASS as NEW_PASS

OLD_PAGES = [
    {
        "src_url": "https://www.lsylsy.com/privacy-terms/",
        "title":   "隱私權條款",
        "slug":    "privacy",
    },
    {
        "src_url": "https://www.lsylsy.com/term-of-service/",
        "title":   "服務條款",
        "slug":    "terms",
    },
    {
        "src_url": "https://www.lsylsy.com/faq/",
        "title":   "會員常見問題",
        "slug":    "faq",
    },
    {
        "src_url": "https://www.lsylsy.com/shopping-info/shopping-process/",
        "title":   "購物流程",
        "slug":    "shopping-flow",
    },
    {
        "src_url": "https://www.lsylsy.com/return/",
        "title":   "退貨與退款",
        "slug":    "return",
    },
    {
        "src_url": "https://www.lsylsy.com/shopping-info/delivery-picking/",
        "title":   "配送與取貨",
        "slug":    "shipping",
    },
    {
        "src_url": "https://www.lsylsy.com/overseas/",
        "title":   "海外會員購物",
        "slug":    "overseas",
    },
]
AUTH       = base64.b64encode(f"{NEW_USER}:{NEW_PASS}".encode()).decode()
HEADERS    = {"Authorization": f"Basic {AUTH}", "Content-Type": "application/json"}

UA = "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/124 Safari/537.36"

def fetch_content(url: str) -> str:
    resp = httpx.get(url, timeout=30, follow_redirects=True,
                     headers={"User-Agent": UA})
    html = resp.text

    # 取 entry-content 區塊
    marker = 'entry-content'
    start = html.find(marker)
    # 往前找 < 開始的 div tag
    tag_start = html.rfind('<div', 0, start)
    # 舊站無 </article>，以 <footer 或 id="Footer" 為結束
    end = -1
    for end_marker in ['<footer', 'id="Footer"', '</body>']:
        end = html.find(end_marker, start)
        if end > 0:
            break
    if start < 0 or end < 0:
        raise ValueError(f"找不到 entry-content：{url}")
    raw = html[tag_start:end]

    # 移除 BeTheme / WPBakery 包裝 div（保留內部段落）
    # 移除所有 div.section, div.section_wrapper, div.mcb-wrap, div.mcb-column-inner
    clean = re.sub(
        r'<div[^>]*class="[^"]*(?:mcb-section|section_wrapper|mcb-wrap|mcb-column-inner|mcb-column )[^"]*"[^>]*>',
        '', raw
    )
    clean = re.sub(r'<div[^>]*class="entry-content"[^>]*>', '', clean)

    # 移除空 div 標籤（先移外層，再多跑幾次）
    for _ in range(5):
        clean = re.sub(r'<div[^>]*>\s*</div>', '', clean)

    # 移除多餘 style / class（保留結構標籤 p, h1-h6, ul, ol, li, strong, a）
    clean = re.sub(r'<(h[1-6]|p|div)[^>]*class="[^"]*(?:mcb|mkd|mfn|section|col)[^"]*"[^>]*>', r'<\1>', clean)
    clean = re.sub(r'<(h[1-6]|p|div)\s+style="[^"]*"[^>]*>', r'<\1>', clean)

    # 把剩餘的 <div> 換成 <p>
    clean = re.sub(r'<div([^>]*)>', r'<p\1>', clean)
    clean = re.sub(r'</div>', '</p>', clean)

    # 清理連續空行
    clean = re.sub(r'(<p>\s*</p>)+', '', clean)
    clean = re.sub(r'\n{3,}', '\n\n', clean)

    return clean.strip()

def upsert_page(title: str, slug: str, content: str):
    # 先查有沒有同 slug 的頁面
    r = httpx.get(
        f"{NEW_SITE}/wp-json/wp/v2/pages",
        params={"slug": slug, "per_page": 1},
        headers=HEADERS, timeout=20
    )
    existing = r.json()

    payload = {
        "title":   title,
        "slug":    slug,
        "content": content,
        "status":  "publish",
    }

    if existing:
        pid = existing[0]["id"]
        r = httpx.post(
            f"{NEW_SITE}/wp-json/wp/v2/pages/{pid}",
            json=payload, headers=HEADERS, timeout=30
        )
        action = "更新"
    else:
        r = httpx.post(
            f"{NEW_SITE}/wp-json/wp/v2/pages",
            json=payload, headers=HEADERS, timeout=30
        )
        action = "新增"

    if r.status_code in (200, 201):
        data = r.json()
        print(f"✅ {action}「{title}」→ {data['link']}")
    else:
        print(f"❌ {action}失敗（{r.status_code}）：{r.text[:200]}")

def main():
    for page in OLD_PAGES:
        print(f"\n📥 抓取 {page['src_url']} ...")
        try:
            content = fetch_content(page["src_url"])
            print(f"   內容長度：{len(content)} chars")
            upsert_page(page["title"], page["slug"], content)
        except Exception as e:
            print(f"❌ 錯誤：{e}")

if __name__ == "__main__":
    main()
