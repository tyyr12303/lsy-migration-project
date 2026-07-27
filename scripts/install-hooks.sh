#!/bin/bash
# 安裝 git hooks：git clone 後執行一次即可
#   bash scripts/install-hooks.sh
set -e

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
HOOK="$ROOT/.git/hooks/pre-commit"

cat > "$HOOK" <<'HOOK_EOF'
#!/usr/bin/env python3
"""pre-commit：阻擋含憑證或硬編碼站台網址的提交。"""
import re
import subprocess
import sys

added = [
    ln[1:]
    for ln in subprocess.run(
        ["git", "diff", "--cached", "-U0"],
        capture_output=True, text=True,
    ).stdout.splitlines()
    if ln.startswith("+") and not ln.startswith("+++")
]

staged = subprocess.run(
    ["git", "diff", "--cached", "--name-only"],
    capture_output=True, text=True,
).stdout.split()

problems = []

# 1) 憑證常數被填入實際值（空字串與 env(...) 呼叫皆放行）
CRED = re.compile(
    r"""(SFTP_PASS|WP_APP_PASS|APP_PASSWORD|PASSWORD|SFTP_USER|WP_USER)\s*=\s*["']([^"']+)["']"""
)
for ln in added:
    m = CRED.search(ln)
    if m and "env(" not in ln and not m.group(2).startswith("<"):
        problems.append(("寫死的憑證", ln.strip()[:100]))

# 2) 硬編碼站台網址
URL = re.compile(
    r"https?://wordpress-\d+-\d+\.cloudwaysapps\.com"
    r"|https?://(?:www\.)?lsylsy\.com/wp-content/"
)
for ln in added:
    if URL.search(ln):
        problems.append(("硬編碼站台網址", ln.strip()[:100]))

# 3) .env 誤入暫存區
if ".env" in staged:
    problems.append((".env 不得提交", ".env"))

if problems:
    print("\n🛑 pre-commit 檢查未通過：\n")
    seen = set()
    for kind, snippet in problems:
        if (kind, snippet) in seen:
            continue
        seen.add((kind, snippet))
        print(f"   [{kind}]")
        print(f"      {snippet}")
    print("\n   憑證請放 .env，由 config.py 讀取")
    print("   圖片網址請用 <?php echo esc_url( $base_url ); ?>/…")
    print("\n   確認無誤要強行提交：git commit --no-verify\n")
    sys.exit(1)

sys.exit(0)
HOOK_EOF

chmod +x "$HOOK"
echo "✅ 已安裝 pre-commit hook → $HOOK"
