import csv
import os

# --- 設定區域 ---
INPUT_CSV = "lsy_products_export.csv"
OUTPUT_CSV = "lsy_products_final_ready.csv"
OLD_DOMAIN = "https://www.lsylsy.com"
NEW_DOMAIN = "http://174.138.21.194" # 暫時使用 IP，若有正式網域名稱請修改此處

def fix_csv_urls():
    if not os.path.exists(INPUT_CSV):
        print(f"❌ 找不到檔案: {INPUT_CSV}")
        return

    print(f"🔄 正在將 CSV 中的 {OLD_DOMAIN} 替換為 {NEW_DOMAIN}...")
    
    with open(INPUT_CSV, mode='r', encoding='utf-8-sig') as f:
        reader = csv.DictReader(f)
        rows = list(reader)
        fieldnames = reader.fieldnames

    for row in rows:
        # 處理 Images 欄位（WooCommerce 匯入關鍵）
        if "Images" in row and row["Images"]:
            row["Images"] = row["Images"].replace(OLD_DOMAIN, NEW_DOMAIN)
        
        # 處理 Description 欄位（內文中的圖片路徑）
        if "Description" in row and row["Description"]:
            row["Description"] = row["Description"].replace(OLD_DOMAIN, NEW_DOMAIN)

    with open(OUTPUT_CSV, mode='w', encoding='utf-8-sig', newline='') as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)

    print(f"✨ 完成！最終匯入檔已產生: {os.path.abspath(OUTPUT_CSV)}")

if __name__ == "__main__":
    fix_csv_urls()