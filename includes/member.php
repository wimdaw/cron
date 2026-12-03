<?php
if(!defined('IN_CRONLITE'))exit();

$my=isset($_REQUEST['my'])?$_REQUEST['my']:null;
//只有 login/loginout 才走认证分支，避免其它表单里的 my 参数阻断登录态还原
$my_auth=($my=='login'||$my=='loginout')?$my:'';

$clientip=real_ip();
$password_hash='!@#%!s!';
$islogin=0;
$isadmin=0;

$wj_cookie_path=parse_url($siteurl, PHP_URL_PATH);
if(!$wj_cookie_path)$wj_cookie_path='/';

if($my_auth=='login') {
$gl_raw=(string)wj_request('user');
$gl=daddslashes($gl_raw);
$pa=(string)wj_request('pass'); //密码保持原始值，不能转义，否则哈希校验失败
$ctime=isset($_REQUEST['ctime'])?intval($_REQUEST['ctime']):86400;
if($ctime<=0 || $ctime>2592000*12)$ctime=86400;

if($gl_raw!=='' && $pa!=='') {
$row = $DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($gl_raw));
if(!is_array($row) || !isset($row['user']) || $row['user']=='') {
@header('Content-Type: text/html; charset=UTF-8');
exit("<script language='javascript'>alert('此用户不存在');history.go(-1);</script>");
}
elseif (!wj_password_verify($pa, $row['pass'])) {
@header('Content-Type: text/html; charset=UTF-8');
exit("<script language='javascript'>alert('用户名或密码不正确,请重新输入');history.go(-1);</script>");
}
elseif (!empty($row['email']) && empty($row['email_verified']) && (!isset($conf['adminid']) || intval($conf['adminid'])!==intval($row['userid']))) {
@header('Content-Type: text/html; charset=UTF-8');
$verify_url='index.php?mod=verify&user='.urlencode($row['user']);
exit("<script language='javascript'>alert('请先完成邮箱验证后再登录');window.location.href='".$verify_url."';</script>");
}
else
{
	//旧版明文/弱哈希密码：登录成功后自动升级为 password_hash
	if(wj_password_needs_rehash($row['pass'])){
		$newhash=wj_password_hash($pa);
		$DB->query("UPDATE wjob_user SET pass=? WHERE userid=?", array($newhash, intval($row['userid'])));
		$row['pass']=$newhash;
	}
	$session=md5($row['user'].$row['pass'].$password_hash);
	$token=authcode($row['user']."\t".$session, 'ENCODE');
	wj_setcookie("token", $token, time() + $ctime, $wj_cookie_path);
	header("Location:".wj_server('PHP_SELF','index.php'));
	exit;
}
}
else
{
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('用户名或密码不能为空!');history.go(-1);</script>");
}
}
elseif($my_auth=='loginout')
{
	wj_setcookie_clear("token", $wj_cookie_path);
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('退出成功!');window.location.href='./';</script>");
}
elseif(isset($_COOKIE["token"]))
{
	$token=wj_authcode_decode(daddslashes($_COOKIE['token']));
	$parts=explode("\t", $token);
	if(count($parts)==2){
		list($gl_raw, $sid) = $parts;
		$gl=daddslashes($gl_raw);
		$DB->query("UPDATE wjob_user SET last=?,dlip=? WHERE user=?", array($date, $clientip, $gl_raw));
		$row = $DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($gl_raw));
		if(is_array($row) && isset($row['user'])){
			$session=md5($row['user'].$row['pass'].$password_hash);
			if(hash_equals($session,$sid))$islogin=1;
			if(isset($conf['adminid']) && $conf['adminid']==$row['userid'])$isadmin=1;

			if(isset($_GET["user"]) && $isadmin==1)
			{
				$opuser=1;
				$gl_raw=(string)$_GET['user'];
				$gl=daddslashes($gl_raw);
				$row = $DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($gl_raw));
				$link = '&user='.urlencode($gl_raw);
			}
			else
			{
				$opuser=0;
				$link = '';
			}
		}
	}
}

if(!isset($link))$link='';
if(!isset($opuser))$opuser=0;
if(!isset($row) || !is_array($row))$row=array();

include(ROOT.'includes/content/banned.php');
?>
