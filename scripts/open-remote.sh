#!/bin/bash
# 與 sftp_uploader.py 同一組設定
HOST="174.138.21.194"
USER="master_fhzygyqkpk"
REMOTE_BASE="/home/1618806.cloudwaysapps.com/unwzdypjxt/public_html/wp-content/themes/astra"

if [ "$#" -eq 0 ]; then
    # 無參數：開整個資料夾
    code --remote ssh-remote+${USER}@${HOST} "$REMOTE_BASE"
else
    # 一或多個檔名：逐一在同視窗開啟
    for file in "$@"; do
        code -r --remote ssh-remote+${USER}@${HOST} "${REMOTE_BASE}/$file"
    done
fi
