<?php
/*
 * 数据库结构升级 / 优化工具（命令行运行）
 *
 * 用法：
 *   php tools/upgrade_db.php                # 补索引、补告警/状态字段、修正 IP 字段长度（安全，可重复执行）
 *   php tools/upgrade_db.php --innodb       # 另外把 MyISAM 表转为 InnoDB
 *   php tools/upgrade_db.php --utf8mb4      # 另外把表转为 utf8mb4（支持 emoji，需 5.5.3+）
 *   php tools/upgrade_db.php --all          # 等于 --innodb --utf8mb4
 *   php tools/upgrade_db.php --drop-legacy  # 删除已废弃的 QQ/聊天表与字段（会丢数据，先备份！）
 */
if (php_sapi_name() != 'cli') {
    die('This script can only be run from command line.');
}

define('IN_CRONLITE', true);
require_once dirname(dirname(__FILE__)) . '/includes/compat.php';
require_once dirname(dirname(__FILE__)) . '/config.php';

if (defined('SQLITE')) {
    die("SQLite 模式无需执行本工具。\n");
}

require_once dirname(dirname(__FILE__)) . '/includes/db.class.php';

if (!isset($port)) $port = '3306';
$DB = new DB($host, $user, $pwd, $dbname, $port, false);
if (!$DB->link) {
    die("数据库连接失败：" . $DB->connect_error . "\n");
}

$do_all = in_array('--all', $argv);
$do_innodb = in_array('--innodb', $argv) || $do_all;
$do_utf8mb4 = in_array('--utf8mb4', $argv) || $do_all;
$do_drop = in_array('--drop-legacy', $argv);

echo "已连接：" . $host . ":" . $port . " / " . $dbname . "  服务器版本 " . $DB->version() . "\n";
echo "驱动：" . $DB->driver . "\n\n";

function wj_has_index($DB, $table, $name) {
    $rs = $DB->query("SHOW INDEX FROM `" . $table . "`");
    if (!$rs) return false;
    while ($r = $DB->fetch($rs)) {
        if (isset($r['Key_name']) && strtolower($r['Key_name']) == strtolower($name)) return true;
    }
    return false;
}

function wj_has_column($DB, $table, $col) {
    $rs = $DB->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $col . "'");
    return $rs && $DB->fetch($rs);
}

function wj_add_column($DB, $table, $col, $def) {
    if (wj_has_column($DB, $table, $col)) {
        echo "[跳过] {$table}.{$col} 已存在\n";
        return;
    }
    $sql = "ALTER TABLE `{$table}` ADD `{$col}` {$def}";
    echo $DB->query($sql) ? "[新增] {$table}.{$col}\n" : "[失败] {$table}.{$col}：" . $DB->error() . "\n";
}

/* ---------- 1. 监控状态 / 告警字段 ---------- */
echo "\n-- 监控状态与告警字段 --\n";
wj_add_column($DB, 'wjob_job', 'st', "TINYINT(1) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_job', 'fail', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_job', 'lastcode', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_job', 'rt', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_job', 'alerted', "TINYINT(1) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_job', 'alerttime', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_config', 'alert_enable', "TINYINT(1) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_config', 'alert_fail', "INT(10) NOT NULL DEFAULT '3'");
wj_add_column($DB, 'wjob_config', 'alert_interval', "INT(10) NOT NULL DEFAULT '3600'");

/* ---------- 系统调度配置字段 ---------- */
echo "\n-- 系统调度字段 --\n";
wj_add_column($DB, 'wjob_config', 'sysnames', "TEXT NULL");
wj_add_column($DB, 'wjob_config', 'sysmax', "TEXT NULL");
wj_add_column($DB, 'wjob_config', 'sysfreq', "TEXT NULL");
wj_add_column($DB, 'wjob_config', 'update_url', "VARCHAR(500) NULL");

/* ---------- 用户组与邮箱验证字段 ---------- */
echo "\n-- 用户组与邮箱验证字段 --\n";
wj_add_column($DB, 'wjob_user', 'groupid', "INT(11) NOT NULL DEFAULT '1'");
wj_add_column($DB, 'wjob_user', 'email_verified', "TINYINT(1) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_user', 'email_token', "VARCHAR(64) NULL");
wj_add_column($DB, 'wjob_user', 'email_expire', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_user', 'email_send', "INT(11) NOT NULL DEFAULT '0'");
if ($DB->query("SELECT groupid FROM wjob_group LIMIT 1") === false) {
    $DB->query("CREATE TABLE `wjob_group` (`groupid` int(11) NOT NULL AUTO_INCREMENT, `name` varchar(50) NOT NULL, `min_interval` int(11) NOT NULL DEFAULT '300', `description` varchar(255) NULL, PRIMARY KEY (`groupid`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $DB->query("INSERT INTO `wjob_group` (`name`,`min_interval`,`description`) VALUES ('普通会员',300,'默认用户组，最快 5 分钟一次'),('高级会员',30,'可创建最快 30 秒一次的任务')");
}

/* ---------- 2. 找回密码字段（先加字段，再加索引） ---------- */
echo "\n-- 找回密码字段 --\n";
wj_add_column($DB, 'wjob_user', 'email', "VARCHAR(150) NULL");
wj_add_column($DB, 'wjob_user', 'reset_token', "VARCHAR(64) NULL");
wj_add_column($DB, 'wjob_user', 'reset_expire', "INT(11) NOT NULL DEFAULT '0'");
wj_add_column($DB, 'wjob_user', 'reset_send', "INT(11) NOT NULL DEFAULT '0'");

/* ---------- 3. 发信限流与加密存储 ---------- */
echo "\n-- 发信限流字段 --\n";
wj_add_column($DB, 'wjob_config', 'mail_rate_global', "INT(10) NOT NULL DEFAULT '60'");
wj_add_column($DB, 'wjob_config', 'mail_rate_ip', "INT(10) NOT NULL DEFAULT '5'");
wj_add_column($DB, 'wjob_config', 'mail_rate_window', "INT(10) NOT NULL DEFAULT '3600'");

// SMTP 密码字段扩容（加密后密文比明文长）
echo "\n-- SMTP 密码字段扩容 --\n";
if (wj_has_column($DB, 'wjob_config', 'mail_pwd')) {
    $DB->query("ALTER TABLE `wjob_config` MODIFY `mail_pwd` VARCHAR(500) NULL");
    echo "[调整] wjob_config.mail_pwd -> VARCHAR(500)\n";
}

// 发信日志表（限流统计用）
echo "\n-- 发信日志表 --\n";
if ($DB->query("SELECT `id` FROM wjob_mail_log LIMIT 1") !== false) {
    echo "[跳过] wjob_mail_log 已存在\n";
} else {
    $DB->query("CREATE TABLE `wjob_mail_log` (
        `id` int(11) NOT NULL auto_increment,
        `type` VARCHAR(20) NOT NULL DEFAULT '',
        `mail` VARCHAR(150) NOT NULL DEFAULT '',
        `ip` VARCHAR(45) NOT NULL DEFAULT '',
        `ctime` INT(11) NOT NULL DEFAULT '0',
        `ok` TINYINT(1) NOT NULL DEFAULT '0',
        PRIMARY KEY (`id`),
        KEY `ctime` (`ctime`),
        KEY `ip_ctime` (`ip`,`ctime`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8");
    echo "[新增] wjob_mail_log\n";
}
foreach (array('ctime' => '(`ctime`)', 'ip_ctime' => '(`ip`,`ctime`)') as $idx => $cols) {
    if (!wj_has_index($DB, 'wjob_mail_log', $idx)) {
        $DB->query("ALTER TABLE `wjob_mail_log` ADD INDEX {$idx} {$cols}");
        echo "[索引] wjob_mail_log.{$idx}\n";
    }
}

// 把明文存储的 SMTP 密码升级为加密存储
echo "\n-- SMTP 密码加密升级 --\n";
$row = $DB->get_row("SELECT `mail_pwd` FROM `wjob_config` WHERE `id`='1'");
if (is_array($row) && !empty($row['mail_pwd']) && !wj_secret_is_encrypted($row['mail_pwd'])) {
    $enc = wj_secret_encrypt($row['mail_pwd']);
    if ($enc !== null && $DB->query("UPDATE `wjob_config` SET `mail_pwd`=? WHERE `id`='1'", array($enc))) {
        echo "[完成] SMTP 密码已改为加密存储\n";
    } else {
        echo "[失败] SMTP 密码加密升级失败\n";
    }
} else {
    echo "[跳过] SMTP 密码无需升级（已加密或为空）\n";
}

/* ---------- 1. 补齐索引 ---------- */
$indexes = array(
    'wjob_user' => array(
        array('user', '(`user`)', true),
        array('reset_token', '(`reset_token`)', false),
        array('date_zcip', '(`date`,`zcip`)', false),
    ),
    'wjob_job' => array(
        array('lx', '(`lx`)', false),
        array('sysid_zt', '(`sysid`,`zt`)', false),
        array('url', '(`url`(191))', false),
    ),
);

foreach ($indexes as $table => $list) {
    foreach ($list as $idx) {
        list($name, $cols, $unique) = $idx;
        if (wj_has_index($DB, $table, $name)) {
            echo "[跳过] {$table}.{$name} 已存在\n";
            continue;
        }
        $sql = "ALTER TABLE `{$table}` ADD " . ($unique ? 'UNIQUE ' : '') . "KEY `{$name}` {$cols}";
        if ($DB->query($sql)) {
            echo "[新增] {$table}.{$name}\n";
        } else {
            echo "[失败] {$table}.{$name}：" . $DB->error() . "\n";
        }
    }
}


/* ---------- 3. IP 字段扩容到 45（支持 IPv6） ---------- */
echo "\n-- IP 字段长度 --\n";
$cols = array('wjob_user' => array('zcip', 'dlip'));
foreach ($cols as $table => $names) {
    foreach ($names as $col) {
        $rs = $DB->query("SHOW COLUMNS FROM `{$table}` LIKE '{$col}'");
        $r = $rs ? $DB->fetch($rs) : null;
        if (!$r) continue;
        if (preg_match('/varchar\((\d+)\)/i', $r['Type'], $m) && intval($m[1]) < 45) {
            $sql = "ALTER TABLE `{$table}` MODIFY `{$col}` VARCHAR(45) DEFAULT NULL";
            echo $DB->query($sql) ? "[扩容] {$table}.{$col} -> VARCHAR(45)\n" : "[失败] {$table}.{$col}：" . $DB->error() . "\n";
        } else {
            echo "[跳过] {$table}.{$col} 已是 " . $r['Type'] . "\n";
        }
    }
}

/* ---------- 4. 可选：转 InnoDB ---------- */
if ($do_innodb) {
    echo "\n-- 转换存储引擎为 InnoDB --\n";
    $tables = array('wjob_user', 'wjob_info', 'wjob_job', 'wjob_config');
    foreach ($tables as $t) {
        $rs = $DB->query("SHOW TABLE STATUS LIKE '{$t}'");
        $r = $rs ? $DB->fetch($rs) : null;
        if (!$r) continue;
        if (strtolower($r['Engine']) == 'innodb') {
            echo "[跳过] {$t} 已是 InnoDB\n";
            continue;
        }
        echo $DB->query("ALTER TABLE `{$t}` ENGINE=InnoDB") ? "[转换] {$t} -> InnoDB\n" : "[失败] {$t}：" . $DB->error() . "\n";
    }
}

/* ---------- 5. 可选：转 utf8mb4 ---------- */
if ($do_utf8mb4) {
    echo "\n-- 转换字符集为 utf8mb4 --\n";
    if (version_compare($DB->version(), '5.5.3', '<')) {
        echo "[跳过] 服务器版本低于 5.5.3，不支持 utf8mb4\n";
    } else {
        $tables = array('wjob_user', 'wjob_info', 'wjob_job', 'wjob_config');
        foreach ($tables as $t) {
            $sql = "ALTER TABLE `{$t}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            echo $DB->query($sql) ? "[转换] {$t} -> utf8mb4\n" : "[失败] {$t}：" . $DB->error() . "\n";
        }
        echo "提示：请同时把 config.php 中的 DB_CHARSET 改为 utf8mb4，否则连接字符集不一致。\n";
    }
}

/* ---------- 6. 可选：删除已废弃的 QQ / 聊天数据结构 ---------- */
if ($do_drop) {
    echo "\n-- 删除废弃表与字段（不可恢复）--\n";
    foreach (array('wjob_qq', 'wjob_chat') as $t) {
        $rs = $DB->query("SHOW TABLES LIKE '{$t}'");
        if ($rs && $DB->fetch($rs)) {
            echo $DB->query("DROP TABLE `{$t}`") ? "[删除表] {$t}\n" : "[失败] {$t}：" . $DB->error() . "\n";
        } else {
            echo "[跳过] {$t} 不存在\n";
        }
    }
    $drop_cols = array(
        'wjob_user' => array('qqnum'),
        'wjob_job' => array('server'),
        'wjob_config' => array('qqapiid', 'qqloginid', 'qqblock', 'mail_api', 'txprotect', 'txprotect_domain',
            'getss', 'jifen', 'apiserver', 'kfqq', 'guang', 'bottom', 'footer', 'rules'),
    );
    foreach ($drop_cols as $table => $list) {
        foreach ($list as $col) {
            if (!wj_has_column($DB, $table, $col)) {
                echo "[跳过] {$table}.{$col} 不存在\n";
                continue;
            }
            echo $DB->query("ALTER TABLE `{$table}` DROP COLUMN `{$col}`") ? "[删除字段] {$table}.{$col}\n" : "[失败] {$table}.{$col}：" . $DB->error() . "\n";
        }
    }
}

echo "\n完成。\n";
