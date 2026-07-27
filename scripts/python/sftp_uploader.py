import paramiko
import os
from config import SFTP_HOST as HOST, SFTP_PORT as PORT, SFTP_USER as USER, SFTP_PASS as PASS

# --- 設定區域 ---

# 本地圖片路徑 (media_scraper.py 下載的地方)
LOCAL_SOURCE_DIR = "/Users/gyuan/Desktop/downloaded_media/uploads/"

# 遠端主機的 WordPress 路徑
# 請注意：根據主機設定，這條路徑通常類似於 /home/master_fhzygyqkpk/applications/你的應用程式名稱/public_html/wp-content/uploads/
# 你可以先透過 FileZilla 確認正確的路徑並填寫於下方
REMOTE_TARGET_DIR = "/applications/unwzdypjxt/public_html/wp-content/uploads"

def ensure_remote_dir(sftp, remote_dir):
    """遞迴確保遠端目錄存在 (mkdir -p 效果)"""
    dirs = remote_dir.strip('/').split('/')
    current_path = ""
    for folder in dirs:
        current_path += "/" + folder
        try:
            sftp.mkdir(current_path)
            print(f"📁 建立遠端目錄: {current_path}")
        except IOError:
            pass # 已存在

def sftp_upload_dir(sftp, local_dir, remote_dir):
    """遞迴上傳資料夾與檔案"""
    # 確保當前層級的遠端目錄存在
    ensure_remote_dir(sftp, remote_dir)

    for item in os.listdir(local_dir):
        local_path = os.path.join(local_dir, item).replace("\\", "/")
        # 確保遠端路徑使用標準 Unix 斜線
        remote_path = f"{remote_dir}/{item}".replace("//", "/")

        if os.path.isfile(local_path):
            print(f"🚀 上傳檔案: {item} ...", end="")
            sftp.put(local_path, remote_path)
            print(" [OK]")
        elif os.path.isdir(local_path):
            sftp_upload_dir(sftp, local_path, remote_path)

def main():
    # 1. 檢查本地路徑
    if not os.path.exists(LOCAL_SOURCE_DIR):
        print(f"❌ 找不到本地目錄: {LOCAL_SOURCE_DIR}")
        print("請確認是否已經執行過 media_scraper.py 並下載完成。")
        return

    # 2. 建立 SSH 連線
    ssh = paramiko.SSHClient()
    ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    
    try:
        print(f"🔗 正在連線至 {HOST}...")
        ssh.connect(HOST, port=PORT, username=USER, password=PASS, timeout=10)
        sftp = ssh.open_sftp()
        
        # 3. 開始遞迴上傳
        print("✨ 開始批次傳輸圖片...")
        sftp_upload_dir(sftp, LOCAL_SOURCE_DIR, REMOTE_TARGET_DIR)
        
        sftp.close()
        ssh.close()
        print(f"\n✅ 所有圖片已成功上傳至新伺服器路徑: {REMOTE_TARGET_DIR}")
        print("💡 接下來請登入新網站後台，使用 'Media Sync' 外掛掃描這些檔案。")
        
    except Exception as e:
        print(f"❌ 連線或傳輸失敗: {e}")
        if "No such file" in str(e):
            print("⚠️ 錯誤提示：請檢查 REMOTE_TARGET_DIR 路徑是否正確。")

if __name__ == "__main__":
    main()