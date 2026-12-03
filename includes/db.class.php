<?php
/*
 * 数据库操作类（多驱动 / 多版本兼容）
 *
 * 驱动选择顺序：DB_DRIVER 常量 > mysqli > mysql(旧扩展) > PDO_MySQL > 报错
 * 字符集：优先 config.php 中的 DB_CHARSET（安装器会写入 utf8mb4 或 utf8），
 *         未定义时用 utf8，兼容 MySQL 4.1 起的全部版本。
 * PHP 8.1+ 的 mysqli 默认抛异常，本类显式关闭异常模式，恢复“失败返回 false”的约定。
 */
if (!defined('IN_CRONLITE')) exit();

if (function_exists('mysqli_report') && defined('MYSQLI_REPORT_OFF')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

$wj_nomysqli = isset($nomysqli) ? $nomysqli : false;
$wj_db_charset = (defined('DB_CHARSET') && DB_CHARSET) ? DB_CHARSET : 'utf8';

/* 驱动探测 */
$wj_db_driver = '';
if (defined('DB_DRIVER') && DB_DRIVER) {
    $wj_want = strtolower(DB_DRIVER);
    if ($wj_want == 'mysqli' && extension_loaded('mysqli') && !$wj_nomysqli) $wj_db_driver = 'mysqli';
    elseif ($wj_want == 'mysql' && function_exists('mysql_connect')) $wj_db_driver = 'mysql';
    elseif ($wj_want == 'pdo' && class_exists('PDO') && in_array('mysql', PDO::getAvailableDrivers())) $wj_db_driver = 'pdo';
}
if ($wj_db_driver == '') {
    if (extension_loaded('mysqli') && !$wj_nomysqli) $wj_db_driver = 'mysqli';
    elseif (function_exists('mysql_connect')) $wj_db_driver = 'mysql';
    elseif (class_exists('PDO') && in_array('mysql', PDO::getAvailableDrivers())) $wj_db_driver = 'pdo';
}

if (defined('SQLITE')) {
    /* ---------------- SQLite（保留原有能力） ---------------- */
    class DB {
        var $link = null;
        var $driver = 'sqlite';
        var $charset = 'utf8';
        var $server_version = '';
        var $connect_error = '';
        var $last_result = null;

        function __construct($db_file, $fatal = true) {
            try {
                $this->link = new PDO('sqlite:' . ROOT . 'includes/sqlite/' . $db_file . '.db');
                $this->link->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
                $this->link->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $this->server_version = @$this->link->getAttribute(PDO::ATTR_SERVER_VERSION);
            } catch (Exception $e) {
                $this->connect_error = 'Connection Sqlite failed: ' . $e->getMessage();
                if ($fatal) die($this->connect_error);
            }
        }
        function fetch($q) {
            if (!$q) return null;
            return $q->fetch(PDO::FETCH_ASSOC);
        }
        function get_row($q, $params = null) {
            $sth = $this->query($q, $params);
            return ($sth && $sth !== true) ? $sth->fetch(PDO::FETCH_ASSOC) : null;
        }
        function count($q, $params = null) {
            $sth = $this->query($q, $params);
            if (!$sth || $sth === true) return 0;
            $row = $sth->fetch(PDO::FETCH_NUM);
            return $row ? $row[0] : 0;
        }
        function query($q, $params = null) {
            if (!$this->link) { $this->last_result = false; return false; }
            if ($params === null) {
                $this->last_result = $this->link->query($q);
                return $this->last_result;
            }
            if (!is_array($params)) $params = array($params);
            $sth = $this->link->prepare($q);
            if (!$sth) { $this->last_result = false; return false; }
            if (!$sth->execute($params)) { $this->last_result = false; return false; }
            $this->last_result = $sth;
            return $sth;
        }
        function escape($str) {
            if (!$this->link) return addslashes($str);
            return substr($this->link->quote($str), 1, -1);
        }
        function affected() {
            return $this->last_result ? $this->last_result->rowCount() : 0;
        }
        function insert($q) {
            if ($this->query($q)) return $this->link->lastInsertId();
            return false;
        }
        function insert_array($table, $array) {
            $cols = array();
            $vals = array();
            foreach ($array as $k => $v) {
                $cols[] = '`' . $k . '`';
                $vals[] = "'" . $this->escape($v) . "'";
            }
            return $this->insert("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
        function error() {
            if (!$this->link) return '[0] ' . $this->connect_error;
            $e = $this->link->errorInfo();
            return '[' . (isset($e[1]) ? $e[1] : 0) . '] ' . (isset($e[2]) ? $e[2] : '');
        }
        function close() { $this->link = null; return true; }
        function version() { return $this->server_version; }
        function select_db($name) { return true; }
    }
} elseif ($wj_db_driver == 'mysqli') {
    /* ---------------- MySQLi（PHP 5.0+，推荐） ---------------- */
    class DB {
        var $link = null;
        var $driver = 'mysqli';
        var $charset = 'utf8';
        var $server_version = '';
        var $connect_error = '';
        var $last_result = null;

        function __construct($db_host, $db_user, $db_pass, $db_name, $db_port = 3306, $fatal = true) {
            global $wj_db_charset;
            $this->charset = $wj_db_charset;
            if (function_exists('mysqli_report') && defined('MYSQLI_REPORT_OFF')) @mysqli_report(MYSQLI_REPORT_OFF);

            $this->link = @mysqli_connect($db_host, $db_user, $db_pass, '', intval($db_port));
            if (!$this->link) {
                $errno = mysqli_connect_errno();
                $this->connect_error = 'Connect Error (' . $errno . ') ' . mysqli_connect_error();
                if ($errno == 2054) {
                    $this->connect_error .= '：当前 PHP 的 mysqlnd 不支持 caching_sha2_password，请把数据库账号改为 mysql_native_password，或升级 PHP';
                }
                if ($fatal) die($this->connect_error);
                return;
            }

            if ($db_name !== '' && $db_name !== null) {
                if (!$this->select_db($db_name) && $fatal) die($this->connect_error);
            }

            if (function_exists('mysqli_set_charset')) @mysqli_set_charset($this->link, $this->charset);
            else @mysqli_query($this->link, "SET NAMES '" . $this->charset . "'");
            @mysqli_query($this->link, "SET sql_mode=''");

            if (function_exists('mysqli_get_server_info')) $this->server_version = @mysqli_get_server_info($this->link);
        }
        function select_db($name) {
            if (!$this->link) return false;
            $ok = @mysqli_select_db($this->link, $name);
            if (!$ok) $this->connect_error = 'Select DB Error (' . mysqli_errno($this->link) . ') ' . mysqli_error($this->link);
            return $ok;
        }
        function fetch($q) {
            if (!$q) return null;
            return mysqli_fetch_assoc($q);
        }
        function get_row($q, $params = null) {
            $result = $this->query($q, $params);
            if (!$result || $result === true) return null;
            return mysqli_fetch_assoc($result);
        }
        function count($q, $params = null) {
            $result = $this->query($q, $params);
            if (!$result || $result === true) return 0;
            $row = mysqli_fetch_array($result, MYSQLI_NUM);
            return $row ? $row[0] : 0;
        }
        //占位符回退（无 mysqlnd 时把 ? 替换为转义后的字面量）
        function bind_sql($q, $params) {
            $i = 0;
            $out = '';
            $len = strlen($q);
            for ($p = 0; $p < $len; $p++) {
                if ($q[$p] === '?') {
                    $v = isset($params[$i]) ? $params[$i] : '';
                    if ($v === null) $out .= 'NULL';
                    elseif (is_int($v) || is_float($v)) $out .= $v;
                    else $out .= "'" . $this->escape($v) . "'";
                    $i++;
                } else {
                    $out .= $q[$p];
                }
            }
            return $out;
        }
        function query($q, $params = null) {
            if (!$this->link) { $this->last_result = false; return false; }
            if ($params === null) {
                $this->last_result = @mysqli_query($this->link, $q);
                return $this->last_result;
            }
            if (!is_array($params)) $params = array($params);
            if (!function_exists('mysqli_prepare') || !function_exists('mysqli_stmt_get_result')) {
                $this->last_result = @mysqli_query($this->link, $this->bind_sql($q, $params));
                return $this->last_result;
            }
            $stmt = @mysqli_prepare($this->link, $q);
            if (!$stmt) { $this->last_result = false; return false; }
            $types = '';
            $vals = array();
            foreach ($params as $v) {
                if (is_int($v)) $types .= 'i';
                elseif (is_float($v)) $types .= 'd';
                else $types .= 's';
                $vals[] = $v;
            }
            $args = array();
            $args[] = $types;
            foreach ($vals as $k => $v) $args[] = &$vals[$k];
            if (!@call_user_func_array(array($stmt, 'bind_param'), $args)) {
                $this->last_result = false;
                return false;
            }
            if (!@mysqli_stmt_execute($stmt)) { $this->last_result = false; return false; }
            $res = @mysqli_stmt_get_result($stmt);
            $this->last_result = $res ? $res : true;
            return $this->last_result;
        }
        function escape($str) {
            if (!$this->link) return addslashes($str);
            return mysqli_real_escape_string($this->link, $str);
        }
        function insert($q) {
            if ($this->query($q)) return mysqli_insert_id($this->link);
            return false;
        }
        function insert_array($table, $array) {
            $cols = array();
            $vals = array();
            foreach ($array as $k => $v) {
                $cols[] = '`' . $k . '`';
                $vals[] = "'" . $this->escape($v) . "'";
            }
            return $this->insert("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
        function affected() {
            return $this->link ? mysqli_affected_rows($this->link) : 0;
        }
        function error() {
            if (!$this->link) return '[0] ' . $this->connect_error;
            return '[' . mysqli_errno($this->link) . '] ' . mysqli_error($this->link);
        }
        function close() {
            if (!$this->link) return false;
            $q = mysqli_close($this->link);
            $this->link = null;
            return $q;
        }
        function version() { return $this->server_version; }
    }
} elseif ($wj_db_driver == 'mysql') {
    /* ---------------- mysql 旧扩展（PHP 5.x 且无 mysqli 的主机） ---------------- */
    class DB {
        var $link = null;
        var $driver = 'mysql';
        var $charset = 'utf8';
        var $server_version = '';
        var $connect_error = '';
        var $last_result = null;

        function __construct($db_host, $db_user, $db_pass, $db_name, $db_port = 3306, $fatal = true) {
            global $wj_db_charset;
            $this->charset = $wj_db_charset;

            $this->link = @mysql_connect($db_host . ':' . intval($db_port), $db_user, $db_pass);
            if (!$this->link) {
                $this->connect_error = 'Connect Error (' . mysql_errno() . ') ' . mysql_error();
                if ($fatal) die($this->connect_error);
                return;
            }
            if ($db_name !== '' && $db_name !== null) {
                if (!$this->select_db($db_name) && $fatal) die($this->connect_error);
            }
            @mysql_query("SET NAMES '" . $this->charset . "'", $this->link);
            @mysql_query("SET sql_mode=''", $this->link);
            $this->server_version = @mysql_get_server_info($this->link);
        }
        function select_db($name) {
            if (!$this->link) return false;
            $ok = @mysql_select_db($name, $this->link);
            if (!$ok) $this->connect_error = 'Select DB Error (' . mysql_errno($this->link) . ') ' . mysql_error($this->link);
            return $ok;
        }
        function fetch($q) {
            if (!$q) return null;
            return mysql_fetch_assoc($q);
        }
        function get_row($q, $params = null) {
            $result = $this->query($q, $params);
            if (!$result || $result === true) return null;
            return mysql_fetch_assoc($result);
        }
        function count($q, $params = null) {
            $result = $this->query($q, $params);
            if (!$result || $result === true) return 0;
            $row = mysql_fetch_array($result, MYSQL_NUM);
            return $row ? $row[0] : 0;
        }
        function bind_sql($q, $params) {
            $i = 0;
            $out = '';
            $len = strlen($q);
            for ($p = 0; $p < $len; $p++) {
                if ($q[$p] === '?') {
                    $v = isset($params[$i]) ? $params[$i] : '';
                    if ($v === null) $out .= 'NULL';
                    elseif (is_int($v) || is_float($v)) $out .= $v;
                    else $out .= "'" . $this->escape($v) . "'";
                    $i++;
                } else {
                    $out .= $q[$p];
                }
            }
            return $out;
        }
        function query($q, $params = null) {
            if (!$this->link) { $this->last_result = false; return false; }
            if ($params !== null) {
                if (!is_array($params)) $params = array($params);
                $q = $this->bind_sql($q, $params);
            }
            $this->last_result = @mysql_query($q, $this->link);
            return $this->last_result;
        }
        function escape($str) {
            if (!$this->link) return addslashes($str);
            return mysql_real_escape_string($str, $this->link);
        }
        function insert($q) {
            if ($this->query($q)) return mysql_insert_id($this->link);
            return false;
        }
        function insert_array($table, $array) {
            $cols = array();
            $vals = array();
            foreach ($array as $k => $v) {
                $cols[] = '`' . $k . '`';
                $vals[] = "'" . $this->escape($v) . "'";
            }
            return $this->insert("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
        function affected() {
            return $this->link ? mysql_affected_rows($this->link) : 0;
        }
        function error() {
            if (!$this->link) return '[0] ' . $this->connect_error;
            return '[' . mysql_errno($this->link) . '] ' . mysql_error($this->link);
        }
        function close() {
            if (!$this->link) return false;
            $q = mysql_close($this->link);
            $this->link = null;
            return $q;
        }
        function version() { return $this->server_version; }
    }
} elseif ($wj_db_driver == 'pdo') {
    /* ---------------- PDO_MySQL（PHP 5.1+，无 mysqli 时的通用后备） ---------------- */
    class DB {
        var $link = null;
        var $driver = 'pdo';
        var $charset = 'utf8';
        var $server_version = '';
        var $connect_error = '';
        var $last_result = null;

        function __construct($db_host, $db_user, $db_pass, $db_name, $db_port = 3306, $fatal = true) {
            global $wj_db_charset;
            $this->charset = $wj_db_charset;

            $dsn = 'mysql:host=' . $db_host . ';port=' . intval($db_port);
            if ($db_name !== '' && $db_name !== null) $dsn .= ';dbname=' . $db_name;
            if ($this->charset) $dsn .= ';charset=' . $this->charset;

            try {
                $this->link = new PDO($dsn, $db_user, $db_pass, array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_STRINGIFY_FETCHES => true, //与 mysqli 一致，全部返回字符串
                ));
                @$this->link->exec("SET NAMES '" . $this->charset . "'");
                @$this->link->exec("SET sql_mode=''");
                $this->server_version = @$this->link->getAttribute(PDO::ATTR_SERVER_VERSION);
            } catch (Exception $e) {
                $this->connect_error = 'Connect Error ' . $e->getMessage();
                if ($fatal) die($this->connect_error);
            }
        }
        function select_db($name) {
            if (!$this->link) return false;
            $ok = @$this->link->exec('USE `' . str_replace('`', '', $name) . '`');
            if ($ok === false) {
                $e = $this->link->errorInfo();
                $this->connect_error = 'Select DB Error [' . $e[1] . '] ' . $e[2];
                return false;
            }
            return true;
        }
        function fetch($q) {
            if (!$q) return null;
            return $q->fetch(PDO::FETCH_ASSOC);
        }
        function get_row($q, $params = null) {
            $sth = $this->query($q, $params);
            return ($sth && $sth !== true) ? $sth->fetch(PDO::FETCH_ASSOC) : null;
        }
        function count($q, $params = null) {
            $sth = $this->query($q, $params);
            if (!$sth || $sth === true) return 0;
            $row = $sth->fetch(PDO::FETCH_NUM);
            return $row ? $row[0] : 0;
        }
        function query($q, $params = null) {
            if (!$this->link) { $this->last_result = false; return false; }
            if ($params === null) {
                $this->last_result = @$this->link->query($q);
                return $this->last_result;
            }
            if (!is_array($params)) $params = array($params);
            $sth = @$this->link->prepare($q);
            if (!$sth) { $this->last_result = false; return false; }
            if (!@$sth->execute($params)) { $this->last_result = false; return false; }
            $this->last_result = $sth;
            return $sth;
        }
        function escape($str) {
            if (!$this->link) return addslashes($str);
            return substr($this->link->quote($str), 1, -1);
        }
        function insert($q) {
            if ($this->query($q)) return $this->link->lastInsertId();
            return false;
        }
        function insert_array($table, $array) {
            $cols = array();
            $vals = array();
            foreach ($array as $k => $v) {
                $cols[] = '`' . $k . '`';
                $vals[] = "'" . $this->escape($v) . "'";
            }
            return $this->insert("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
        function affected() {
            return $this->last_result ? $this->last_result->rowCount() : 0;
        }
        function error() {
            if (!$this->link) return '[0] ' . $this->connect_error;
            $e = $this->link->errorInfo();
            return '[' . (isset($e[1]) ? $e[1] : 0) . '] ' . (isset($e[2]) ? $e[2] : '');
        }
        function close() { $this->link = null; return true; }
        function version() { return $this->server_version; }
    }
} else {
    /* ---------------- 没有任何可用驱动 ---------------- */
    class DB {
        var $link = null;
        var $driver = 'none';
        var $charset = 'utf8';
        var $server_version = '';
        var $connect_error = '';
        var $last_result = null;

        function __construct($a = '', $b = '', $c = '', $d = '', $e = 3306, $fatal = true) {
            $this->connect_error = '当前 PHP 未启用 mysqli / mysql / pdo_mysql 中的任何一个，无法连接 MySQL。请安装并启用 mysqli 扩展。';
            if ($fatal) die($this->connect_error);
        }
        function select_db($name) { return false; }
        function fetch($q) { return null; }
        function get_row($q) { return null; }
        function count($q) { return 0; }
        function query($q) { return false; }
        function escape($str) { return addslashes($str); }
        function insert($q) { return false; }
        function insert_array($table, $array) { return false; }
        function affected() { return 0; }
        function error() { return '[0] ' . $this->connect_error; }
        function close() { return false; }
        function version() { return ''; }
    }
}
