#!/usr/bin/env python3
"""
集中管理憑證與站台設定，一律從環境變數或 .env 讀取。

用法：
    from config import SFTP_HOST, SFTP_USER, SFTP_PASS

首次設定：
    cp .env.example .env      # 於專案根目錄
    # 編輯 .env 填入實際值

.env 已列入 .gitignore，不會進版控。
"""
import os
import sys
from pathlib import Path

# 專案根目錄（scripts/python/config.py → 往上兩層）
ROOT = Path(__file__).resolve().parents[2]
ENV_FILE = ROOT / ".env"


def _load_env_file(path: Path) -> None:
    """極簡 .env 解析：KEY=VALUE，忽略註解與空行。不覆蓋既有環境變數。"""
    if not path.is_file():
        return
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, val = line.partition("=")
        key, val = key.strip(), val.strip().strip('"').strip("'")
        os.environ.setdefault(key, val)


_load_env_file(ENV_FILE)


def env(key, default=None, required=False):
    """讀取環境變數；required 且缺少時給出明確錯誤訊息後結束。"""
    val = os.environ.get(key, default)
    if required and not val:
        sys.exit(
            f"\n❌ 缺少環境變數 {key}\n"
            f"   請在 {ENV_FILE} 設定，或 export {key}=...\n"
            f"   範本：{ROOT / '.env.example'}\n"
        )
    return val or ""


# ── 站台 ──────────────────────────────────────────────
NEW_SITE = env("NEW_SITE", "https://lsylsy.com")

# ── 新站 WordPress REST API ───────────────────────────
WP_USER     = env("WP_USER")
WP_APP_PASS = env("WP_APP_PASS")

# ── Cloudways SFTP / SSH ──────────────────────────────
SFTP_HOST = env("SFTP_HOST", "174.138.21.194")
SFTP_PORT = int(env("SFTP_PORT", "22"))
SFTP_USER = env("SFTP_USER")
SFTP_PASS = env("SFTP_PASS")
