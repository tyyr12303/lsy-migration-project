import csv
import re

INPUT = "/Users/gyuan/Desktop/lsy_products_export.csv"
OUTPUT = "/Users/gyuan/Desktop/lsy_products_fixed.csv"

def fix_slug(sku, current_slug, index):
    if sku and sku.strip():
        return sku.strip().lower()
    if len(current_slug) >= 5:
        return current_slug
    return f"product-{current_slug}-{index}"

def fix_images(images_str):
    if not images_str:
        return images_str
    urls = images_str.split(",")
    fixed = []
    for url in urls:
        url = url.strip()
        url = re.sub(r'-\d+x\d+(?=\.(jpg|jpeg|png|gif|webp|svg))', '', url)
        url = url.replace("-scaled", "")
        fixed.append(url)
    return ",".join(fixed)

with open(INPUT, encoding='utf-8-sig', newline='') as f:
    rows = list(csv.DictReader(f))
    fieldnames = list(rows[0].keys())

no_sku_index = 0
for row in rows:
    sku = row.get("SKU", "").strip()
    if not sku:
        no_sku_index += 1
    row["Slug"] = fix_slug(sku, row.get("Slug", ""), no_sku_index)
    row["Images"] = fix_images(row.get("Images", ""))

with open(OUTPUT, 'w', encoding='utf-8-sig', newline='') as f:
    writer = csv.DictWriter(f, fieldnames=fieldnames, extrasaction='ignore')
    writer.writeheader()
    writer.writerows(rows)

print(f"完成，輸出至 {OUTPUT}")
print(f"共 {len(rows)} 筆商品")

# 驗證輸出
with open(OUTPUT, encoding='utf-8-sig') as f:
    fixed_rows = list(csv.DictReader(f))

print("\nSlug 預覽（前10筆）：")
for r in fixed_rows[:10]:
    print(f"  {r['Name'][:25]:25} SKU={r['SKU']:10} slug={r['Slug']}")

thumb_remain = sum(1 for r in fixed_rows if re.search(r'-\d+x\d+\.', r.get('Images', '')))
print(f"\n縮圖後綴殘留筆數: {thumb_remain}（應為 0）")
