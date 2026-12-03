<?php
define('IN_CRONLITE', true);
define('VERSION', '6003');
define('VERSION_NAME', '6.0.3');
define('SYSTEM_ROOT', dirname(__FILE__).'/');
define('ROOT', dirname(SYSTEM_ROOT).'/');
define('TIMESTAMP', time());
//数据表前缀（模板中拼接表名使用）
if(!defined('DBQZ'))define('DBQZ', 'wjob');

require_once(SYSTEM_ROOT.'compat.php');

@header('Content-Type: text/html; charset=utf-8');

//会话 Cookie 加固（低版本 PHP 会忽略未知参数，不会报错）
@ini_set('session.cookie_httponly', '1');
@ini_set('session.use_strict_mode', '1');
@ini_set('session.cookie_samesite', 'Lax');
session_start();

if(function_exists('date_default_timezone_set'))date_default_timezone_set("PRC");
$date = date("Y-m-d H:i:s");

$scriptpath=str_replace('\\','/',wj_server('SCRIPT_NAME','/index.php'));
$sitepath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$siteurl = (wj_server('SERVER_PORT') == '443' ? 'https://' : 'http://').wj_server('HTTP_HOST','localhost').$sitepath.'/';

if(preg_match("/qq-manager/", strtolower(wj_server('HTTP_USER_AGENT')))) {
	exit('正在建设中！'); //屏蔽电脑管家网站安全检测
}

include_once ROOT.'config.php';

//错误显示策略：默认关闭，config.php 里 define('DEBUG', true) 可打开
wj_init_error_reporting();

if(!defined('SQLITE') && (!isset($user)||!isset($pwd)||!isset($dbname)||!$user||!$pwd||!$dbname))//检测安装
{
header('Content-type:text/html;charset=utf-8');
echo '你还没安装！<a href="install/">点此安装</a>';
exit();
}

if(!isset($port))$port='3306';
//连接数据库
include_once(ROOT.'includes/db.class.php');
if(defined('SQLITE'))$DB=new DB($db_file);
else $DB=new DB($host,$user,$pwd,$dbname,$port);

if(!$DB->link || $DB->query("select * from wjob_config where id='1'")==FALSE)//检测安装2
{
header('Content-type:text/html;charset=utf-8');
echo '<div class="row">你还没安装！<a href="install/">点此安装</a></div>';
if(!$DB->link && defined('DEBUG') && DEBUG)echo '<pre>'.htmlspecialchars($DB->connect_error,ENT_QUOTES).'</pre>';
exit();
}

$conf=$DB->get_row("SELECT * FROM wjob_config WHERE 1 limit 1");//获取系统配置
if(!is_array($conf))$conf=array();

//升级：旧库缺少 sysnames/sysmax 字段（系统自定义名称与单系统任务上限，支持后台添加/编辑/删除系统）时自动补建，兼容老库
if(!array_key_exists('sysnames',$conf)){
	@$DB->query("ALTER TABLE `wjob_config` ADD COLUMN `sysnames` TEXT NULL DEFAULT NULL");
	$conf['sysnames']=null;
}
if(!array_key_exists('sysmax',$conf)){
	@$DB->query("ALTER TABLE `wjob_config` ADD COLUMN `sysmax` TEXT NULL DEFAULT NULL");
	$conf['sysmax']=null;
}
//每个系统的调度频率（秒，按系统编号用 | 分隔）
if(!array_key_exists('sysfreq',$conf)){
	@$DB->query("ALTER TABLE `wjob_config` ADD COLUMN `sysfreq` TEXT NULL DEFAULT NULL");
	$conf['sysfreq']=null;
}
//在线更新源（manifest JSON 地址）
if(!array_key_exists('update_url',$conf)){
	@$DB->query("ALTER TABLE `wjob_config` ADD COLUMN `update_url` VARCHAR(500) NULL");
	$conf['update_url']=null;
}

//用户组表：groupid / 名称 / 允许的最快监控间隔（秒）
if(defined('SQLITE')){
	@$DB->query("CREATE TABLE IF NOT EXISTS wjob_group (groupid INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, min_interval INTEGER NOT NULL DEFAULT 300, description TEXT NULL)");
}else{
	@$DB->query("CREATE TABLE IF NOT EXISTS `wjob_group` (`groupid` INT(11) NOT NULL AUTO_INCREMENT, `name` VARCHAR(50) NOT NULL, `min_interval` INT(11) NOT NULL DEFAULT '300', `description` VARCHAR(255) NULL, PRIMARY KEY (`groupid`)) DEFAULT CHARSET=utf8mb4");
}
if($DB->count("SELECT count(*) FROM wjob_group")<1){
	@$DB->query("INSERT INTO `wjob_group` (`name`,`min_interval`,`description`) VALUES ('普通会员',300,'默认用户组，最快 5 分钟一次')");
	@$DB->query("INSERT INTO `wjob_group` (`name`,`min_interval`,`description`) VALUES ('高级会员',30,'可创建最快 30 秒一次的任务')");
}

//用户组字段（groupid）与邮箱验证字段
$wj_user_cols=array();
$rs_cols=@$DB->query("SHOW COLUMNS FROM `wjob_user`");
if($rs_cols){
	while($rcol=$DB->fetch($rs_cols))$wj_user_cols[]=$rcol['Field'];
}
$wj_added_verified=false;
if(!in_array('groupid',$wj_user_cols,true)){
	@$DB->query("ALTER TABLE `wjob_user` ADD COLUMN `groupid` INT(11) NOT NULL DEFAULT '1'");
}
if(!in_array('email_verified',$wj_user_cols,true)){
	@$DB->query("ALTER TABLE `wjob_user` ADD COLUMN `email_verified` TINYINT(1) NOT NULL DEFAULT '0'");
	$wj_added_verified=true;
}
if(!in_array('email_token',$wj_user_cols,true)){
	@$DB->query("ALTER TABLE `wjob_user` ADD COLUMN `email_token` VARCHAR(64) NULL");
}
if(!in_array('email_expire',$wj_user_cols,true)){
	@$DB->query("ALTER TABLE `wjob_user` ADD COLUMN `email_expire` INT(11) NOT NULL DEFAULT '0'");
}
if(!in_array('email_send',$wj_user_cols,true)){
	@$DB->query("ALTER TABLE `wjob_user` ADD COLUMN `email_send` INT(11) NOT NULL DEFAULT '0'");
}
if($wj_added_verified){
	//老用户不因新增验证机制被锁在门外
	@$DB->query("UPDATE `wjob_user` SET `email_verified`='1'");
}

//老库兼容：SMTP 密码曾是明文存储，这里一次性升级为加密存储
if(!empty($conf['mail_pwd']) && !wj_secret_is_encrypted($conf['mail_pwd'])){
	$enc=wj_secret_encrypt($conf['mail_pwd']);
	if($enc!==null && $DB->query("update `wjob_config` set `mail_pwd`=? where `id`='1'",array($enc))){
		$conf['mail_pwd']=$enc;
	}
}

include_once(ROOT."includes/set.php");
include_once(ROOT."includes/function.php");

if (!file_exists(ROOT.'install/job.lock') && file_exists(ROOT.'install/index.php')) {
	sysmsg('<h2>检测到无 job.lock 文件</h2><ul><li><font size="4">如果您尚未安装本程序，请<a href="./install/">前往安装</a></font></li><li><font size="4">如果您已经安装本程序，请手动放置一个空的 job.lock 文件到 /install 文件夹下，<b>为了您站点安全，在您完成它之前我们不会工作。</b></font></li></ul><br/><h4>为什么必须建立 job.lock 文件？</h4>它是本程序的保护文件，如果检测不到它，就会认为站点还没安装，此时任何人都可以安装/重装本程序。<br/><br/>',true);
}

//界面样式
if((!checkpc() || !file_exists(ROOT.'template/index.html')) && $mod=='home')$mod='index';

/* 统一响应式前端：桌面与移动端共用 template/default + style/app.css，
   不再按设备/旧皮肤切换到另一套模板。 */
$theme='default';

define('TEMPLATE_ROOT', ROOT.'/template/'.$theme.'/');
define('PUBLIC_ROOT', ROOT.'/template/public/');

if(isset($conf['version']) && $conf['version']<='5090')//检测更新
{
header('Content-type:text/html;charset=utf-8');
echo '<div class="row">新版本已准备就绪！<a href="install/update2.php">点此更新</a></div>';
exit();
}

$info=$DB->get_row("SELECT * FROM wjob_info WHERE sysid='0' limit 1");//获取任务运行信息
if(!is_array($info))$info=array('times'=>0,'last'=>'');

$sysname=array("0","①","②","③","④","⑤","⑥","⑦","⑧","⑨","⑩","⑪","⑫","⑬","⑭","⑮","⑯","⑰","⑱","⑲","⑳");

//若后台为某个系统设置了自定义名称，覆盖默认的圈码数字（系统管理：添加/编辑/删除系统）
if(!empty($conf['sysnames'])){
	$wj_custom_sysnames=explode('|',$conf['sysnames']);
	foreach($wj_custom_sysnames as $wj_sys_idx=>$wj_sys_nm){
		$wj_sys_nm=trim($wj_sys_nm);
		if($wj_sys_nm!=='')$sysname[$wj_sys_idx+1]=$wj_sys_nm;
	}
	unset($wj_custom_sysnames,$wj_sys_idx,$wj_sys_nm);
}

//单系统任务上限：默认沿用全局设置（$conf['max']，默认120），后台系统管理可为每个系统单独设置
$sysmax=array();
$wj_default_max=isset($conf['max'])&&intval($conf['max'])>0?intval($conf['max']):120;
for($wj_mi=1;$wj_mi<=20;$wj_mi++)$sysmax[$wj_mi]=$wj_default_max;
unset($wj_mi);
if(!empty($conf['sysmax'])){
	$wj_custom_sysmax=explode('|',$conf['sysmax']);
	foreach($wj_custom_sysmax as $wj_mx_idx=>$wj_mx_val){
		$wj_mx_val=intval($wj_mx_val);
		if($wj_mx_val>0)$sysmax[$wj_mx_idx+1]=$wj_mx_val;
	}
	unset($wj_custom_sysmax,$wj_mx_idx,$wj_mx_val);
}

//系统调度频率：默认 300 秒（5 分钟），最短 30 秒
$sysfreq=array();
for($wj_si=1;$wj_si<=20;$wj_si++)$sysfreq[$wj_si]=300;
if(!empty($conf['sysfreq'])){
	$wj_custom_sysfreq=explode('|',$conf['sysfreq']);
	foreach($wj_custom_sysfreq as $wj_fi=>$wj_fv){
		$wj_fv=intval($wj_fv);
		if($wj_fv<30)$wj_fv=30;
		if($wj_fv>86400)$wj_fv=86400;
		$sysfreq[$wj_fi+1]=$wj_fv;
	}
	unset($wj_custom_sysfreq,$wj_fi,$wj_fv);
}
unset($wj_si);

include_once(TEMPLATE_ROOT.'main.php');
include_once(ROOT."includes/member.php");


if($mod=='blank'){}
elseif($mod=='head')
	include ROOT.'/template/mobile/head.php';
elseif(file_exists(TEMPLATE_ROOT.$mod.'.php'))
	include TEMPLATE_ROOT.$mod.'.php';
elseif(file_exists(ROOT.'template/default/'.$mod.'.php'))
	include ROOT.'template/default/'.$mod.'.php'; //移动端缺少该模板时回退到桌面模板
elseif(file_exists(PUBLIC_ROOT.$mod.'.php'))
	include PUBLIC_ROOT.$mod.'.php';
else
	sysmsg('<h3>页面不存在</h3><p>您访问的页面不存在，或该功能在当前版本中已被移除。</p><p><a href="index.php">返回首页</a></p>');
?>
