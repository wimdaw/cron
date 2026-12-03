<?php
/* 安装向导：兼容 PHP 5.3+ / MySQL 4.1+ / MariaDB，驱动自适应 mysqli→mysql→pdo_mysql */
define('IN_CRONLITE', true);
require_once dirname(__FILE__) . '/../includes/compat.php';

$do = wj_get('do', '0');
$root = dirname(dirname(__FILE__));
if (!defined('ROOT')) define('ROOT', $root . '/');
$cfg_file = $root . '/config.php';
$lock_file = dirname(__FILE__) . '/job.lock';

function h($s) { return htmlspecialchars($s, ENT_QUOTES); }

function wj_driver_name() {
    if (defined('DB_DRIVER') && DB_DRIVER) return DB_DRIVER;
    if (extension_loaded('mysqli')) return 'mysqli';
    if (function_exists('mysql_connect')) return 'mysql';
    if (class_exists('PDO') && in_array('mysql', PDO::getAvailableDrivers())) return 'pdo_mysql';
    return '';
}

function wj_php_ok() { return PHP_VERSION_ID >= 50300; }

//按版本判断字符集：MySQL 5.5.3+ / MariaDB 支持 utf8mb4
function wj_pick_charset($ver) {
    if ($ver && version_compare($ver, '5.5.3', '>=')) return 'utf8mb4';
    return 'utf8';
}

function wj_pick_engine($db) {
    if (!$db || !$db->link) return 'MyISAM';
    if (version_compare($db->version(), '5.5.0', '<')) return 'MyISAM';
    $rs = $db->query('SHOW ENGINES');
    $innodb = false;
    while ($r = $db->fetch($rs)) {
        if (!isset($r['Engine'])) continue;
        if (strtolower($r['Engine']) == 'innodb') {
            $support = strtolower($r['Support']);
            if ($support != 'no' && $support != 'disabled') $innodb = true;
        }
    }
    return $innodb ? 'InnoDB' : 'MyISAM';
}

function wj_write_config($file, $host, $port, $user, $pwd, $dbname, $charset, $key) {
    $nl = "\r\n";
    $c  = '<?php' . $nl;
    $c .= '//数据库配置（安装向导自动生成）' . $nl;
    $c .= '$host = \'' . addslashes($host) . '\';' . $nl;
    $c .= '$port = \'' . intval($port) . '\';' . $nl;
    $c .= '$user = \'' . addslashes($user) . '\';' . $nl;
    $c .= '$pwd = \'' . addslashes($pwd) . '\';' . $nl;
    $c .= '$dbname = \'' . addslashes($dbname) . '\';' . $nl;
    $c .= 'define(\'DB_CHARSET\', \'' . addslashes($charset) . '\');' . $nl;
    $c .= 'define(\'ENCRYPT_KEY\', \'' . addslashes($key) . '\');' . $nl;
    $c .= 'define(\'DEBUG\', false); //调试时改为 true' . $nl;
    $c .= '?>';
    return file_put_contents($file, $c);
}

function wj_random_key() {
    return bin2hex(random_bytes(16));
}

?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta charset="utf-8">
<meta http-equiv="content-type" content="text/html;charset=utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>安装向导</title>
<link rel="shortcut icon" href="../images/favicon.ico">
<link href="../style/vendor/bootstrap.min.css" rel="stylesheet">
<link href="../style/app.css" rel="stylesheet">
</head>
<body class="theme-default">
<div class="bs-docs-container" style="margin-top:40px;">
<div class="row">
<div class="columns" style="max-width:560px;margin:0 auto;float:none;">
<div class="panel panel-primary auth-panel" style="max-width:560px;">
<div class="panel-heading"><h3 class="panel-title">安装向导</h3></div>
<div class="panel-body">
<?php

if (file_exists($lock_file)) {
    echo '<pre>';
    include("../readme.txt");
    echo '</pre>';
    echo '<div class="alert alert-warning">您已经安装过，如需重新安装请删除 <code>install/job.lock</code> 文件后再安装！如果你不是管理员请自觉离开！</div>';
} else {

if ($do == '0') {
    echo '<pre>';
    include("../readme.txt");
    echo '</pre>';

    echo '<div class="form-section"><div class="form-section-title">环境检测</div>';
    echo '<table class="table table-bordered table-condensed">';
    echo '<tr><td style="width:40%;">PHP 版本</td><td>' . PHP_VERSION . (wj_php_ok() ? ' <span class="label label-success">通过</span>' : ' <span class="label label-danger">过低（需 5.3+）</span>') . '</td></tr>';
    $driver = wj_driver_name();
    echo '<tr><td>数据库驱动</td><td>' . ($driver ? '<span class="label label-success">' . h($driver) . '</span>' : '<span class="label label-danger">未检测到 mysqli / mysql / pdo_mysql</span>') . '</td></tr>';
    echo '<tr><td>curl_init</td><td>' . (function_exists('curl_init') ? '<span class="label label-success">支持</span>' : '<span class="label label-danger">不支持</span>') . '</td></tr>';
    echo '<tr><td>file_get_contents</td><td>' . (function_exists('file_get_contents') ? '<span class="label label-success">支持</span>' : '<span class="label label-danger">不支持</span>') . '</td></tr>';
    echo '<tr><td>GD 图形库</td><td>' . (function_exists('imagecreate') ? '<span class="label label-success">支持</span>' : '<span class="label label-warning">不支持（验证码不可用）</span>') . '</td></tr>';
    echo '</table>';
    echo '<p class="form-hint">注意：curl 与 file_get_contents 缺一将无法执行监控任务。</p>';
    echo '</div>';

    if (!wj_php_ok() || !$driver) {
        echo '<div class="alert alert-danger">环境不满足最低要求，请先处理后再安装。</div>';
    } else {
        echo '<div class="form-actions"><a href="?do=1" class="btn btn-primary btn-block">下一步</a></div>';
    }
}

if ($do == '1') {
    echo <<<HTML
<div class="form-section-title">请选择要使用的数据库类型</div>
<div class="shortcut-grid">
  <a class="shortcut-card" href="?do=2">
    <span class="shortcut-icon"><span class="glyphicon glyphicon-hdd" aria-hidden="true"></span></span>
    <span>
      <span class="shortcut-title">MySQL / MariaDB</span>
      <span class="shortcut-desc">功能全面，推荐使用（支持 4.1 ~ 9.x）</span>
    </span>
  </a>
  <a class="shortcut-card" href="?do=3&sqlite=1">
    <span class="shortcut-icon"><span class="glyphicon glyphicon-file" aria-hidden="true"></span></span>
    <span>
      <span class="shortcut-title">SQLite</span>
      <span class="shortcut-desc">安装方便，小型化（实验性支持）</span>
    </span>
  </a>
</div>
HTML;
}

if ($do == '2') {
    echo <<<HTML
<form action="?do=3" method="post">
<div class="form-group">
<label>数据库地址:</label>
<input type="text" class="form-control" name="host" value="localhost"/>
</div>
<div class="form-group">
<label>数据库端口:</label>
<input type="text" class="form-control" name="port" value="3306"/>
</div>
<div class="form-group">
<label>数据库用户名:</label>
<input type="text" class="form-control" name="user" value=""/>
</div>
<div class="form-group">
<label>数据库密码:</label>
<input type="text" class="form-control" name="pwd" value=""/>
</div>
<div class="form-group">
<label>数据库名:</label>
<input type="text" class="form-control" name="db" value=""/>
<span class="form-hint">数据库不存在时会尝试自动创建。</span>
</div>
<div class="form-actions"><input type="submit" class="btn btn-primary btn-block" value="保存并检测连接"/></div>
</form>
<p class="form-hint">（如果已事先填写好 config.php 相关数据库配置，请 <a href="?do=4">点击此处</a> 跳过这一步！）</p>
HTML;
}

if ($do == '3') {
    if (isset($_GET['sqlite'])) {
        $db_file = md5(time() . rand());
        $key = wj_random_key();
        $config = "<?php\r\ndefine('SQLITE',true);\r\n\$db_file='" . $db_file . "';\r\ndefine('ENCRYPT_KEY','" . $key . "');\r\n?>";
        $result1 = file_put_contents($cfg_file, $config);
        $result2 = @rename('../includes/sqlite/cron.db', '../includes/sqlite/' . $db_file . '.db');
        if ($result1 && $result2)
            echo '<div class="alert alert-success">保存成功!</div><a href="?do=5" class="btn btn-primary btn-block">下一步</a>';
        else
            echo '<div class="alert alert-danger">保存失败！请确认 config.php 与 includes/sqlite 目录可写。</div>';
    } else {
        $host = trim(wj_post('host'));
        $port = intval(wj_post('port'));
        $user = trim(wj_post('user'));
        $pwd  = (string)wj_post('pwd');
        $db   = trim(wj_post('db'));
        if ($port <= 0 || $port > 65535) $port = 3306;

        if ($host == '' || $user == '' || $db == '') {
            echo '<div class="alert alert-danger">保存错误,请确保数据库地址、用户名、数据库名都不为空</div>';
        } elseif (!wj_driver_name()) {
            echo '<div class="alert alert-danger">当前 PHP 未启用 mysqli / mysql / pdo_mysql，无法连接 MySQL。</div>';
        } else {
            include_once $root . '/includes/db.class.php';
            $link = new DB($host, $user, $pwd, '', $port, false);
            if (!$link->link) {
                echo '<div class="alert alert-danger">连接数据库失败：<br/>' . h($link->connect_error) . '</div>';
                echo '<a href="?do=2" class="btn btn-default btn-block">返回修改</a>';
            } else {
                $ver = $link->version();
                $charset = wj_pick_charset($ver);
                $created = false;
                $ok = $link->select_db($db);
                if (!$ok) {
                    $safe_db = str_replace('`', '', $db);
                    $ok = $link->query("CREATE DATABASE IF NOT EXISTS `" . $safe_db . "` DEFAULT CHARACTER SET " . $charset);
                    if ($ok) {
                        $ok = $link->select_db($db);
                        $created = $ok;
                    }
                }
                if (!$ok) {
                    echo '<div class="alert alert-danger">数据库不存在且自动创建失败：<br/>' . h($link->error()) . '</div>';
                    echo '<p class="form-hint">请先在数据库中手动创建 <b>' . h($db) . '</b>，或使用有建库权限的账号。</p>';
                    echo '<a href="?do=2" class="btn btn-default btn-block">返回修改</a>';
                } else {
                    $written = wj_write_config($cfg_file, $host, $port, $user, $pwd, $db, $charset, wj_random_key());
                    if ($written === false) {
                        echo '<div class="alert alert-danger">配置文件写入失败，请确认网站根目录可写。</div>';
                    } else {
                        echo '<div class="alert alert-success">连接成功（服务器版本 ' . h($ver) . '，字符集 ' . h($charset) . '，' . ($created ? '已自动创建数据库' : '数据库已存在') . '）</div>';
                        if (PHP_VERSION_ID < 70200 && version_compare($ver, '8.0.4', '>=')) {
                            echo '<div class="alert alert-warning">警告：当前 PHP 版本较老，无法使用 MySQL 8+ 默认的 caching_sha2_password 认证。<br/>请把数据库账号改为 mysql_native_password，或升级 PHP 到 7.2 以上，否则后续连接会失败。</div>';
                        }
                        echo '<a href="?do=4" class="btn btn-primary btn-block">下一步</a>';
                    }
                }
            }
        }
    }
}

if ($do == '4') {
    if (!file_exists($cfg_file)) {
        echo '<div class="alert alert-danger">请先完成数据库配置。</div>';
    } else {
        include_once $cfg_file;
        if (defined('SQLITE')) {
            echo '<div class="alert alert-info">SQLite 模式无需执行建表 SQL，请直接 <a href="?do=5">下一步</a>。</div>';
        } elseif (!isset($user) || !$user || !isset($dbname) || !$dbname) {
            echo '<div class="alert alert-danger">请先填写好数据库并保存后再安装</div>';
        } else {
            include_once $root . '/includes/db.class.php';
            $DB = new DB($host, $user, $pwd, $dbname, isset($port) ? $port : 3306, false);
            if (!$DB->link) {
                echo '<div class="alert alert-danger">数据库连接失败：<br/>' . h($DB->connect_error) . '</div>';
            } else {
                $sql = file_get_contents(dirname(__FILE__) . '/install.sql');
                $charset = defined('DB_CHARSET') ? DB_CHARSET : wj_pick_charset($DB->version());
                $engine = wj_pick_engine($DB);
                $sql = str_replace(array('ENGINE=MyISAM', 'DEFAULT CHARSET=utf8'), array('ENGINE=' . $engine, 'DEFAULT CHARSET=' . $charset), $sql);
                //先剥离注释再按分号拆分：否则 "--" 行注释会粘住下一条语句导致语法错误
                $sql = preg_replace('#/\*.*?\*/#s', '', $sql);
                $sql = preg_replace('/^\s*--.*$/m', '', $sql);
                $sql = explode(';', $sql);
                $t = 0;
                $e = 0;
                $error = '';
                for ($i = 0; $i < count($sql); $i++) {
                    $q = trim($sql[$i]);
                    if ($q != '') {
                        if ($DB->query($q)) {
                            ++$t;
                        } else {
                            ++$e;
                            $error .= $DB->error() . '<br/>';
                        }
                    }
                }
                if ($e == 0) {
                    echo '<div class="alert alert-success">安装成功<br/>SQL成功' . $t . '句/失败' . $e . '句（字符集 ' . $charset . '，引擎 ' . $engine . '）</div><a href="?do=5" class="btn btn-primary btn-block">下一步</a>';
                } else {
                    echo '<div class="alert alert-danger">安装失败<br/>SQL成功' . $t . '句/失败' . $e . '句<br/>错误信息：' . $error . '</div><a href="?do=4" class="btn btn-default btn-block">点此进行重试</a>';
                }
            }
        }
    }
}

if ($do == '5') {
    echo <<<HTML
<div class="form-section-title">网站信息配置</div>
<form action="?do=6" method="POST">
<div class="form-group">
<label>管理员账号(ID=1):</label>
<input type="text" class="form-control" name="user" value="" maxlength="32">
</div>
<div class="form-group">
<label>管理员密码:</label>
<input type="text" class="form-control" name="mm" value="" maxlength="32">
<span class="form-hint">至少 6 位，将以哈希方式保存</span>
</div>
<div class="form-group">
<label>网站名称:</label>
<input type="text" class="form-control" name="sitename" value="云监控">
</div>
<div class="form-actions"><input type="submit" class="btn btn-primary btn-block" value="保存配置"></div>
</form>
HTML;
}

if ($do == '6') {
    $gl = trim(wj_post('user'));
    $pa = (string)wj_post('mm');
    $sitename = trim(wj_post('sitename'));

    if ($gl == '' || $pa == '' || $sitename == '') {
        echo '<div class="alert alert-danger">保存错误,请确保每项都不为空</div>';
    } elseif (wj_password_check($pa) !== '') {
        echo '<div class="alert alert-danger">' . htmlspecialchars(wj_password_check($pa)) . '</div>';
    } else {
        include_once $cfg_file;
        date_default_timezone_set('PRC');
        $date = date('Y-m-d H:i:s');
        include_once $root . '/includes/db.class.php';
        if (defined('SQLITE')) $DB = new DB($db_file, false);
        else $DB = new DB($host, $user, $pwd, $dbname, isset($port) ? $port : 3306, false);
        if (!$DB->link) {
            echo '<div class="alert alert-danger">数据库连接失败：<br/>' . h($DB->connect_error) . '</div>';
        } else {
            $hash = $DB->escape(wj_password_hash($pa));
            $ad = $DB->query("insert into `wjob_user` (`pass`,`user`,`date`,`last`) values ('" . $hash . "','" . $DB->escape($gl) . "','" . $date . "','" . $date . "')");
            $ad2 = $DB->query("update `wjob_config` set `sitename` ='" . $DB->escape($sitename) . "',`build` ='" . $date . "',`css2` ='2' where `id`='1'");
            if ($ad2) {
                @file_put_contents($lock_file, '安装锁');
                echo '<div class="alert alert-success">安装完成！管理账号和密码是:' . h($gl) . '/' . h($pa) . ',请在首页进行登录。</div>';
                echo '<a href="../" class="btn btn-primary btn-block">返回网站首页</a>';
                echo '<div class="form-section"><p>提示：要想正常运行，需要监控，监控说明请到后台查看。</p>';
                echo '<p class="text-bad">如果你的空间不支持本地文件读写，请自行在install/ 目录建立 job.lock 文件！</p></div>';
            } else {
                echo '<div class="alert alert-danger">保存失败!' . $DB->error() . '</div>';
            }
        }
    }
}

}

?>
</div>
</div>
<?php include('../includes/foot.php'); ?>
</div>
</div>
</div>
</body>
</html>
