#!/usr/bin/env python3
"""
部署主題 & mu-plugin 檔案到 Cloudways
用法:
  python3 scripts/python/deploy_theme.py              # 同步整個 astra-child/ + mu-plugins/
  python3 scripts/python/deploy_theme.py page-story.php category-new.php
  python3 scripts/python/deploy_theme.py --mu lsy-woocommerce.php
  python3 scripts/python/deploy_theme.py --force            # 略過硬編碼檢查

部署前會自動：
  1. 掃描硬編碼網域，發現即中止（避免換網域後圖片全掛）
  2. 部署後比對線上頁面實際使用的 template，揪出孤兒檔／檔名不符
"""
import sys
import os
import re
import json
import urllib.request
import paramiko

from config import NEW_SITE as SITE, SFTP_HOST, SFTP_PORT, SFTP_USER, SFTP_PASS

# 部署前禁止出現的硬編碼網域（圖片/連結應改用 $base_url、home_url()）
BANNED_PATTERNS = [
    r"https?://wordpress-\d+-\d+\.cloudwaysapps\.com",
    r"https?://(?:www\.)?lsylsy\.com/wp-content/",
]

HOST, USER, PASS, PORT = SFTP_HOST, SFTP_USER, SFTP_PASS, SFTP_PORT

_ROOT           = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
LOCAL_THEME     = os.path.join(_ROOT, "wordpress-theme-customizations", "astra-child")
LOCAL_MU        = os.path.join(_ROOT, "wordpress-theme-customizations", "mu-plugins")
REMOTE_THEME    = "/applications/unwzdypjxt/public_html/wp-content/themes/astra"
REMOTE_MU       = "/applications/unwzdypjxt/public_html/wp-content/mu-plugins"

def lint_hardcoded(paths):
    """B：上傳前掃描硬編碼網域，發現就中止部署。"""
    problems = []
    for p in paths:
        if not os.path.isfile(p):
            continue
        with open(p, encoding="utf-8", errors="ignore") as fh:
            for lineno, line in enumerate(fh, 1):
                for pat in BANNED_PATTERNS:
                    if re.search(pat, line):
                        problems.append((os.path.basename(p), lineno, line.strip()[:90]))
                        break
    if problems:
        print("\n🛑 偵測到硬編碼網域，已中止部署：\n")
        for fname, lineno, snippet in problems:
            print(f"   {fname}:{lineno}")
            print(f"      {snippet}")
        print("\n   請改用動態寫法：")
        print("      圖片 → <?php echo esc_url( $base_url ); ?>/2026/05/xxx.jpg")
        print("      連結 → <?php echo esc_url( home_url( '/path/' ) ); ?>")
        print("\n   （$base_url 來自 wp_get_upload_dir()['baseurl']）\n")
        return False
    print(f"🔍 硬編碼檢查通過（掃描 {len(paths)} 個檔案）")
    return True


def check_template_usage(uploaded):
    """C：比對線上頁面實際使用的 template，揪出孤兒檔／檔名不符。"""
    try:
        url = f"{SITE}/wp-json/wp/v2/pages?per_page=100&_fields=slug,template"
        with urllib.request.urlopen(url, timeout=15) as r:
            pages = json.load(r)
    except Exception as e:
        print(f"⚠️  template 對照檢查略過（無法連線 REST API：{e}）")
        return

    in_use = {p["template"]: p["slug"] for p in pages if p.get("template")}

    print("\n📋 template 使用狀況：")
    for fname in sorted(uploaded):
        if not fname.startswith("page-"):
            continue
        slug = in_use.get(fname)
        if slug:
            print(f"   ✅ {fname:<28} ← /{slug}/")
        else:
            print(f"   ⚠️  {fname:<28} 沒有任何頁面使用（孤兒檔？）")

    # 線上頁面指定的 template 在 repo 裡根本不存在 → 改了也不會生效
    for tpl, slug in sorted(in_use.items()):
        if not os.path.isfile(os.path.join(LOCAL_THEME, tpl)):
            print(f"   ❗ /{slug}/ 指定 {tpl}，但 repo 內沒有此檔")
            print(f"      → 改其他檔案不會生效，請確認頁面的「範本」設定")


def upload(sftp, local_path, remote_path, label):
    if not os.path.isfile(local_path):
        print(f"⚠️  {label} — 本機找不到此檔案，跳過")
        return False
    print(f"📤 {label} ...", end="", flush=True)
    try:
        sftp.put(local_path, remote_path)
        print(" ✅")
        return True
    except Exception as e:
        print(f" ❌ ({e})")
        return False

def main():
    args = sys.argv[1:]

    # --mu flag：只部署 mu-plugins
    mu_only = "--mu" in args
    if mu_only:
        args = [a for a in args if a != "--mu"]

    # --- B：部署前硬編碼檢查（--force 可略過）---
    force = "--force" in args
    if force:
        args = [a for a in args if a != "--force"]

    theme_files = args if args else [f for f in os.listdir(LOCAL_THEME) if f.endswith(".php")]
    mu_files    = args if (mu_only and args) else [f for f in os.listdir(LOCAL_MU) if f.endswith(".php")]

    scan = []
    if not mu_only:
        scan += [os.path.join(LOCAL_THEME, f) for f in theme_files]
    if mu_only or not args:
        scan += [os.path.join(LOCAL_MU, f) for f in mu_files]

    if not lint_hardcoded(scan):
        if not force:
            sys.exit(1)
        print("⚠️  --force：略過硬編碼檢查，強制部署\n")

    ssh = paramiko.SSHClient()
    ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    try:
        print(f"🔗 連線 {HOST}...")
        ssh.connect(HOST, port=PORT, username=USER, password=PASS, timeout=10)
        sftp = ssh.open_sftp()

        ok = fail = 0
        uploaded = []

        if not mu_only:
            # 主題檔案
            for fname in theme_files:
                result = upload(
                    sftp,
                    os.path.join(LOCAL_THEME, fname),
                    f"{REMOTE_THEME}/{fname}",
                    fname
                )
                if result:
                    ok += 1
                    uploaded.append(fname)
                else: fail += 1

        if mu_only or not args:
            # mu-plugins
            for fname in mu_files:
                result = upload(
                    sftp,
                    os.path.join(LOCAL_MU, fname),
                    f"{REMOTE_MU}/{fname}",
                    f"[mu] {fname}"
                )
                if result: ok += 1
                else: fail += 1

        sftp.close()
        ssh.close()

        if fail == 0:
            print(f"🎉 部署完成（{ok} 個檔案）")
        else:
            print(f"⚠️  完成，{ok} 成功 / {fail} 失敗")

        # --- C：比對線上頁面實際使用的 template ---
        if uploaded:
            check_template_usage(uploaded)

    except Exception as e:
        print(f"❌ 連線失敗: {e}")
        sys.exit(1)

if __name__ == "__main__":
    main()
