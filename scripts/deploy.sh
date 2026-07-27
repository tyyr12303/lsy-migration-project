#!/bin/bash
# 部署主題檔案到 Cloudways
# 用法: ./scripts/deploy.sh [檔名...]  無參數 = 同步整個 astra-child/
python3 "$(dirname "$0")/python/deploy_theme.py" "$@"
