#!/bin/bash
# ============================================================
# 彩虹网址监控 - 本机验证环境启动脚本
# 仅供本机调试/验收使用，正式部署请用 Apache/Nginx + PHP-FPM + MySQL。
#
# 依赖（已安装在本机用户目录，无需 root）：
#   PHP 8.5.8   : ~/.local/opt/phpbulk/php      （静态编译，含 mysqli/gd/curl）
#   MySQL 9.7.4 : ~/.local/opt/pmenv/bin/mysqld （数据目录 ~/.local/opt/mysql-data）
# ============================================================
set -u

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
BASE="$HOME/.local/opt"
PHP="$BASE/phpbulk/php"
MYSQL_BASE="$BASE/pmenv"
MYSQLD="$MYSQL_BASE/bin/mysqld"
MYSQLADMIN="$MYSQL_BASE/bin/mysqladmin"
SOCK="$BASE/mysql.sock"
DATADIR="$BASE/mysql-data"
LOGDIR="$BASE/mysql-logs"
WEB_PORT="${WEB_PORT:-8080}"

mkdir -p "$LOGDIR"

# ---------- MySQL ----------
if "$MYSQLADMIN" --socket="$SOCK" -uroot ping >/dev/null 2>&1; then
  echo "[ok] MySQL 已在运行"
else
  echo "[..] 启动 MySQL ..."
  nohup "$MYSQLD" --basedir="$MYSQL_BASE" --datadir="$DATADIR" --port=3306 \
      --socket="$SOCK" --mysqlx=0 --pid-file="$BASE/mysql.pid" \
      --log-error="$LOGDIR/mysqld.err" >/dev/null 2>&1 &
  for i in $(seq 1 30); do
    "$MYSQLADMIN" --socket="$SOCK" -uroot ping >/dev/null 2>&1 && break
    sleep 1
  done
  if "$MYSQLADMIN" --socket="$SOCK" -uroot ping >/dev/null 2>&1; then
    echo "[ok] MySQL 已启动"
  else
    echo "[err] MySQL 启动失败，详见 $LOGDIR/mysqld.err"
    exit 1
  fi
fi

# ---------- PHP 内置服务器 ----------
if curl -s -o /dev/null -m 2 "http://127.0.0.1:$WEB_PORT/index.php"; then
  echo "[ok] PHP 服务器已在运行"
else
  echo "[..] 启动 PHP 内置服务器 ..."
  nohup "$PHP" -d display_errors=1 -d error_reporting="E_ALL & ~E_DEPRECATED" \
      -d max_execution_time=120 -S "127.0.0.1:$WEB_PORT" -t "$APP_DIR" \
      > "$LOGDIR/php-server.log" 2>&1 &
  echo $! > "$BASE/php-server.pid"
  sleep 1
  echo "[ok] PHP 服务器已启动（日志：$LOGDIR/php-server.log）"
fi

echo
echo "站点地址 : http://127.0.0.1:$WEB_PORT/"
echo "后台入口 : http://127.0.0.1:$WEB_PORT/index.php?mod=admin"
echo "默认账号 : admin / admin888（安装时创建，可在 wjob_user 表修改）"
echo "数据库   : 127.0.0.1:3306  库 caihong  用户 caihong  密码 caihong123"
echo "定时任务 : http://127.0.0.1:$WEB_PORT/cron/job.php（统一入口，内部自动调度全部系统）"
