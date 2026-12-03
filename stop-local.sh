#!/bin/bash
# 停止本机验证环境（PHP 内置服务器 + MySQL）
BASE="$HOME/.local/opt"

if [ -f "$BASE/php-server.pid" ]; then
  PID=$(cat "$BASE/php-server.pid")
  if kill "$PID" 2>/dev/null; then
    echo "[ok] 已停止 PHP 服务器 (pid $PID)"
  else
    echo "[..] PHP 服务器未在运行"
  fi
  rm -f "$BASE/php-server.pid"
else
  echo "[..] 未找到 PHP 服务器 pid 文件"
fi

if "$BASE/pmenv/bin/mysqladmin" --socket="$BASE/mysql.sock" -uroot ping >/dev/null 2>&1; then
  "$BASE/pmenv/bin/mysqladmin" --socket="$BASE/mysql.sock" -uroot shutdown 2>/dev/null && echo "[ok] 已停止 MySQL"
else
  echo "[..] MySQL 未在运行"
fi
