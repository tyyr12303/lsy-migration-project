import asyncio
import os
import httpx
import base64
import csv
from config import WP_USER, WP_APP_PASS as APP_PASSWORD

# --- 設定區域 ---
TARGET_SITE_URL = "https://your-new-site.com"  # 修改為你的新網站網址
SOURCE_DIR = "downloaded_media"
LOG_FILE = "upload_log.csv"
CONCURRENCY_LIMIT = 3                          # 限制併發數，避免 1GB RAM 主機當機

async def upload_file(client, local_path, auth_header):
    """將單一檔案上傳至 WordPress REST API"""
    filename = os.path.basename(local_path)
    api_url = f"{TARGET_SITE_URL}/wp-json/wp/v2/media"
    
    try:
        with open(local_path, "rb") as f:
            file_content = f.read()
            
        headers = {
            "Authorization": f"Basic {auth_header}",
            "Content-Disposition": f'attachment; filename="{filename}"',
            "Content-Type": "image/jpeg" if filename.lower().endswith(('.jpg', '.jpeg')) else "image/png"
        }
        
        # 執行上傳
        response = await client.post(api_url, content=file_content, headers=headers, timeout=60.0)
        
        if response.status_code == 201:
            new_data = response.json()
            new_url = new_data.get("source_url")
            print(f"✅ 上傳成功: {filename} -> {new_url}")
            return {"old_path": local_path, "new_url": new_url, "status": "success"}
        else:
            print(f"❌ 上傳失敗: {filename} (HTTP {response.status_code}: {response.text})")
            return {"old_path": local_path, "new_url": "", "status": f"error {response.status_code}"}
            
    except Exception as e:
        print(f"⚠️ 異常錯誤: {filename} ({e})")
        return {"old_path": local_path, "new_url": "", "status": str(e)}

async def main():
    # 1. 建立認證資訊
    auth_str = f"{WP_USER}:{APP_PASSWORD}"
    auth_header = base64.b64encode(auth_str.encode()).decode()

    # 2. 蒐集所有本地圖片檔案
    files_to_upload = []
    for root, dirs, files in os.walk(SOURCE_DIR):
        for file in files:
            if file.lower().endswith(('.jpg', '.jpeg', '.png', '.webp')):
                files_to_upload.append(os.path.join(root, file))

    if not files_to_upload:
        print("📂 找不到可上傳的圖片檔案。")
        return

    print(f"🚀 準備上傳 {len(files_to_upload)} 張圖片至 {TARGET_SITE_URL}...")

    # 3. 非同步上傳處理
    results = []
    sem = asyncio.Semaphore(CONCURRENCY_LIMIT)

    async def sem_upload(client, file_path):
        async with sem:
            return await upload_file(client, file_path, auth_header)

    async with httpx.AsyncClient() as client:
        tasks = [sem_upload(client, f) for f in files_to_upload]
        results = await asyncio.gather(*tasks)

    # 4. 儲存紀錄檔
    with open(LOG_FILE, "w", encoding="utf-8-sig", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=["old_path", "new_url", "status"])
        writer.writeheader()
        writer.writerows(results)

    print(f"\n✨ 上傳任務結束！紀錄已存至: {os.path.abspath(LOG_FILE)}")

if __name__ == "__main__":
    asyncio.run(main())