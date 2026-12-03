<?php
/*
 * 环境自检 / 兼容性检查（仅管理员可见）
 * 用途：在目标服务器上快速确认 PHP、MySQL、扩展、表引擎、字符集与安全配置是否符合预期
 */
if(!defined('IN_CRONLITE'))exit();
$title="环境自检";
include_once(TEMPLATE_ROOT."head.php");

navi();

if($isadmin!=1){
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
	echo '</div></div></body></html>';
	exit;
}

app_page_header('环境自检','检查 PHP、数据库、扩展、表引擎与安全配置是否符合预期。','<a class="btn btn-default" href="index.php?mod=admin">'.app_icon('arrow-left').' 返回后台</a>');

function wj_ok($cond){ return $cond?'<span class="label label-success">正常</span>':'<span class="label label-danger">异常</span>'; }
function wj_yn($cond){ return $cond?'<span class="label label-success">是</span>':'<span class="label label-default">否</span>'; }

$warns=array();

echo '<div class="panel panel-primary"><div class="panel-heading"><h3 class="panel-title">运行环境</h3></div><div class="panel-body">';
echo '<table class="table table-bordered table-condensed">';
echo '<tr><td width="30%">PHP 版本</td><td>'.PHP_VERSION.' '.wj_ok(PHP_VERSION_ID>=50300).'</td></tr>';
echo '<tr><td>运行方式</td><td>'.PHP_SAPI.'</td></tr>';
echo '<tr><td>数据库驱动</td><td>'.$DB->driver.'</td></tr>';
echo '<tr><td>MySQL/MariaDB 版本</td><td>'.($DB->version()?$DB->version():'未知').'</td></tr>';
echo '<tr><td>连接字符集</td><td>'.(defined('DB_CHARSET')?DB_CHARSET:'utf8（默认）').'</td></tr>';

$sqlmode='';
$r=$DB->get_row("SHOW VARIABLES LIKE 'sql_mode'");
if(is_array($r) && isset($r['Value']))$sqlmode=$r['Value'];
echo '<tr><td>当前 sql_mode</td><td>'.($sqlmode===''?'（已置空，兼容旧代码）':htmlspecialchars($sqlmode,ENT_QUOTES)).'</td></tr>';

$exts=array('mysqli','pdo_mysql','curl','gd','mbstring','openssl','json','session');
$ext_str=array();
foreach($exts as $e){
	$ext_str[]=$e.': '.(extension_loaded($e)?'<span class="text-ok">有</span>':'<span class="text-muted2">无</span>');
}
echo '<tr><td>扩展</td><td>'.implode('　', $ext_str).'</td></tr>';
echo '</table>';
echo '</div></div>';

/* 表引擎与字符集 */
echo '<div class="panel panel-primary"><div class="panel-heading"><h3 class="panel-title">数据表</h3></div><div class="panel-body">';
$rs=defined('SQLITE')?false:$DB->query("SHOW TABLE STATUS");
$has_myisam=false;
$bad_charset=false;
if($rs){
	echo '<table class="table table-bordered table-condensed"><thead><tr><th>表名</th><th>引擎</th><th>字符集</th><th>行数</th></tr></thead><tbody>';
	while($t=$DB->fetch($rs)){
		$engine=isset($t['Engine'])?$t['Engine']:(isset($t['Type'])?$t['Type']:'');
		$coll=isset($t['Collation'])?$t['Collation']:'';
		if(strtolower($engine)=='myisam')$has_myisam=true;
		if($coll!=='' && strpos(strtolower($coll),'utf8mb4')!==0)$bad_charset=true;
		echo '<tr><td>'.htmlspecialchars($t['Name'],ENT_QUOTES).'</td><td>'.$engine.'</td><td>'.$coll.'</td><td>'.(isset($t['Rows'])?$t['Rows']:0).'</td></tr>';
	}
	echo '</tbody></table>';
}elseif(defined('SQLITE')){
	echo '<p>SQLite 模式，跳过表引擎与字符集检查。</p>';
}else{
	echo '<p>无法读取表状态：'.htmlspecialchars($DB->error(),ENT_QUOTES).'</p>';
}
if($has_myisam){
	$warns[]='仍有 MyISAM 表：缺少事务与崩溃恢复，建议执行 <code>php tools/upgrade_db.php --innodb</code>';
}
if($bad_charset){
	$warns[]='部分表不是 utf8mb4：如需支持 emoji/生僻字，执行 <code>php tools/upgrade_db.php --utf8mb4</code> 并把 config.php 的 DB_CHARSET 改为 utf8mb4';
}
echo '</div></div>';

/* 安全与配置 */
echo '<div class="panel panel-primary"><div class="panel-heading"><h3 class="panel-title">配置与安全</h3></div><div class="panel-body">';
echo '<table class="table table-bordered table-condensed">';
echo '<tr><td width="30%">config.php 可写</td><td>'.wj_yn(is_writable(ROOT.'config.php')).'</td></tr>';
echo '<tr><td>install/job.lock</td><td>'.wj_yn(file_exists(ROOT.'install/job.lock')).'</td></tr>';
echo '<tr><td>install 目录仍存在</td><td>'.wj_yn(file_exists(ROOT.'install/index.php')).'（建议上线后改名或加访问限制）</td></tr>';
echo '<tr><td>ENCRYPT_KEY</td><td>'.wj_yn(defined('ENCRYPT_KEY') && ENCRYPT_KEY).'</td></tr>';
echo '<tr><td>旧密钥轮换(ENCRYPT_KEY_OLD)</td><td>'.wj_yn(defined('ENCRYPT_KEY_OLD') && ENCRYPT_KEY_OLD).'</td></tr>';
echo '<tr><td>错误调试(DEBUG)</td><td>'.wj_yn(defined('DEBUG') && DEBUG).'（线上应为否）</td></tr>';
$alert_on=!empty($conf['alert_enable']);
$mail_ok=(!empty($conf['mail_stmp']) && !empty($conf['mail_name']));
echo '<tr><td>监控告警</td><td>'.($alert_on?'<span class="text-ok">已开启</span>':'已关闭').'，发信邮箱'.($mail_ok?'<span class="text-ok">已配置</span>':'<span class="text-bad">未配置</span>').'</td></tr>';
echo '<tr><td>定时任务密钥(cronkey)</td><td>'.(!empty($conf['cronkey'])?'已设置':'未设置').'</td></tr>';
echo '<tr><td>管理员密码存储</td><td>'.(strpos($row['pass'],'$')===0?'哈希':'明文（下次登录自动升级）').'</td></tr>';
$mail_pwd_stored=isset($conf['mail_pwd'])?(string)$conf['mail_pwd']:'';
if($mail_pwd_stored===''){
	echo '<tr><td>发信密码存储</td><td>未配置发信邮箱</td></tr>';
}elseif(wj_secret_is_encrypted($mail_pwd_stored)){
	echo '<tr><td>发信密码存储</td><td><span class="text-ok">已加密</span>（'.(function_exists('openssl_encrypt')?'AES-256-CBC':'兼容模式').'）</td></tr>';
}else{
	echo '<tr><td>发信密码存储</td><td><span class="text-bad">明文</span>（执行 upgrade_db.php 可自动升级为加密存储）</td></tr>';
}
$rate_log_ready=wj_mail_log_ready($DB);
$rg=intval(isset($conf['mail_rate_global'])?$conf['mail_rate_global']:60);
$ri=intval(isset($conf['mail_rate_ip'])?$conf['mail_rate_ip']:5);
$rw=intval(isset($conf['mail_rate_window'])?$conf['mail_rate_window']:3600);
$sent=0;
if($rate_log_ready){
	$mr=$DB->get_row("SELECT COUNT(*) AS c FROM wjob_mail_log WHERE ctime>=?",array(TIMESTAMP-$rw));
	$sent=is_array($mr)?intval($mr['c']):0;
}
echo '<tr><td>发信限流</td><td>'.($rate_log_ready?'<span class="text-ok">已启用</span>':'<span class="text-bad">未启用（缺少 wjob_mail_log 表）</span>')
	.'，全站 '.$rg.' 封 / 单 IP '.$ri.' 封 / 窗口 '.$rw.' 秒，当前窗口已发 '.$sent.' 封</td></tr>';
echo '</table>';
echo '</div></div>';

if(PHP_VERSION_ID<70200 && version_compare($DB->version(),'8.0.4','>=')){
	$warns[]='PHP 低于 7.2 且 MySQL 为 8.0.4+：mysqlnd 不支持 caching_sha2_password，请把数据库账号改为 mysql_native_password 或升级 PHP';
}
if(defined('DEBUG') && DEBUG){
	$warns[]='DEBUG 已开启，错误信息会输出到页面，生产环境请关闭';
}
if(!file_exists(ROOT.'install/job.lock')){
	$warns[]='缺少 install/job.lock，任何人都可能重装站点';
}

echo '<div class="panel '.(count($warns)?'panel-warning':'panel-success').'"><div class="panel-heading"><h3 class="panel-title">自检结论</h3></div><div class="panel-body">';
if(count($warns)){
	echo '<ul>';
	foreach($warns as $w)echo '<li>'.$w.'</li>';
	echo '</ul>';
}else{
	echo '未发现明显问题。';
}
echo '</div></div>';

echo '<div class="copy"><a href="index.php?mod=admin">返回后台管理</a> - <a href="index.php">返回首页</a><br/>'.date("Y年m月d日 H:i:s").'</div>';
echo '</div></div></div></body></html>';
