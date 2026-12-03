<?php
//登录令牌加密密钥（原版由 config.php 提供，缺失时使用此默认值）
if(!defined('ENCRYPT_KEY'))define('ENCRYPT_KEY', 'caihong-wjob-5120-default-key');

function dgmdate($timestamp, $d_format = 'Y-m-d H:i') {
	$timestamp=strtotime($timestamp);
	$timestamp += 8 * 3600;
	$todaytimestamp = TIMESTAMP - (TIMESTAMP + 8 * 3600) % 86400 + 8 * 3600;
	$s = gmdate($d_format, $timestamp);
	$time = TIMESTAMP + 8 * 3600 - $timestamp;
	if($timestamp >= $todaytimestamp) {
		if($time > 3600) {
			return '<span title="'.$s.'">'.intval($time / 3600).'&nbsp;小时前</span>';
		} elseif($time > 1800) {
			return '<span title="'.$s.'">半小时前</span>';
		} elseif($time > 60) {
			return '<span title="'.$s.'">'.intval($time / 60).'&nbsp;分钟前</span>';
		} elseif($time > 0) {
			return '<span title="'.$s.'">'.$time.'&nbsp;秒前</span>';
		} elseif($time == 0) {
			return '<span title="'.$s.'">刚刚</span>';
		} else {
			return $s;
		}
	} elseif(($days = intval(($todaytimestamp - $timestamp) / 86400)) >= 0 && $days < 7) {
		if($days == 0) {
			return '<span title="'.$s.'">昨天&nbsp;'.gmdate('H:i', $timestamp).'</span>';
		} elseif($days == 1) {
			return '<span title="'.$s.'">前天&nbsp;'.gmdate('H:i', $timestamp).'</span>';
		} else {
			return '<span title="'.$s.'">'.($days + 1).'&nbsp;天前</span>';
		}
	} else {
		return $s;
	}
}

//判断是否为公网 IP（用于决定是否信任 X-Forwarded-For）
function wj_is_public_ip($ip){
	if(!function_exists('filter_var'))return !preg_match('#^(10\.|172\.(1[6-9]|2[0-9]|3[01])\.|192\.168\.|127\.|0\.)#',$ip);
	return (bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

function real_ip(){
	$remote = wj_server('REMOTE_ADDR','0.0.0.0');
	$ip = $remote;
	if(!function_exists('filter_var')){
		if (isset($_SERVER['HTTP_CLIENT_IP']) && preg_match('/^([0-9]{1,3}\.){3}[0-9]{1,3}$/', $_SERVER['HTTP_CLIENT_IP'])) {
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif(isset($_SERVER['HTTP_X_FORWARDED_FOR']) AND preg_match_all('#\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}#s', $_SERVER['HTTP_X_FORWARDED_FOR'], $matches)) {
			foreach ($matches[0] AS $xip) {
				if (!preg_match('#^(10|172\.16|192\.168)\.#', $xip)) { $ip = $xip; break; }
			}
		}
		return $ip;
	}
	//仅在“直连地址不是公网 IP”（即本机/内网反代）或显式 define('TRUST_PROXY', true) 时才信任转发头
	$trust = (defined('TRUST_PROXY') && TRUST_PROXY) || !wj_is_public_ip($remote);
	if($trust){
		$candidates = array();
		if(!empty($_SERVER['HTTP_X_FORWARDED_FOR']))$candidates = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
		elseif(!empty($_SERVER['HTTP_CLIENT_IP']))$candidates = array($_SERVER['HTTP_CLIENT_IP']);
		$fallback = '';
		foreach($candidates as $c){
			$c = trim($c);
			if(strpos($c,'[')===0){$p=strpos($c,']');if($p!==false)$c=substr($c,1,$p-1);}
			if(!filter_var($c, FILTER_VALIDATE_IP))continue;
			if($fallback=='')$fallback=$c;
			if(wj_is_public_ip($c)){$ip=$c;break;}
		}
		if($ip==$remote && $fallback!='')$ip=$fallback;
	}
	return $ip;
}

/* ---------------------------------------------------------------
 * 发信限流
 * ---------------------------------------------------------------
 * 邮箱服务商（163 / QQ）对单位时间内的发信量有风控，超限会被封禁或退信。
 * 这里用一张发信日志表做两道限制：
 *   1. 全局限流：窗口内全站发信总数上限（wjob_config.mail_rate_global，默认 60 封/小时）
 *   2. 按 IP 限流：窗口内单个 IP 的发信数上限（wjob_config.mail_rate_ip，默认 5 封/小时）
 * 告警邮件走全局限流，找回密码同时受两道限制。
 * 老库没有日志表时自动降级为“不限流”，不影响原有功能。
 */
function wj_mail_log_ready($DB) {
	global $wj_mail_log_ok;
	if(isset($wj_mail_log_ok))return $wj_mail_log_ok;
	$wj_mail_log_ok=false;
	if(is_object($DB) && method_exists($DB,'query')){
		$wj_mail_log_ok=($DB->query("SELECT `id` FROM wjob_mail_log LIMIT 1")!==false);
	}
	return $wj_mail_log_ok;
}

/* 判断一个 IP 是否可用于按 IP 限流
 * cron / CLI 场景没有真实客户端 IP（REMOTE_ADDR 为 0.0.0.0 或空），
 * 这类请求不参与按 IP 限流，否则告警邮件会被自己累积的记录拦掉。
 */
function wj_mail_countable_ip($ip) {
	if($ip==='' || $ip===null)return false;
	$ip=trim($ip);
	//0.0.0.0 / :: 是 cron、CLI 等无客户端 IP 场景的取值，这类不参与按 IP 限流
	if($ip==='' || $ip==='0.0.0.0' || $ip==='::' || $ip==='unknown')return false;
	return true;
}

/* 检查是否允许发信：返回 array(0=>允许, 1=>禁止, 2=>未知错误) */
function wj_mail_rate_check($type, $ip, $skip_global=false) {
	global $DB,$conf;
	if(!wj_mail_log_ready($DB))return array(0,'未启用限流');
	$now=time();
	$window=intval(isset($conf['mail_rate_window'])?$conf['mail_rate_window']:3600);
	if($window<60)$window=3600;
	$from=$now-$window;

	if(!$skip_global){
		$global_max=intval(isset($conf['mail_rate_global'])?$conf['mail_rate_global']:60);
		if($global_max>0){
			$row=$DB->get_row("SELECT COUNT(*) AS c FROM wjob_mail_log WHERE ctime>=? ",array($from));
			if(is_array($row) && intval($row['c']) >= $global_max){
				return array(1,'发信频率已达全站上限（'.$global_max.' 封/'.$window.' 秒），请稍后再试');
			}
		}
	}

	$ip_max=intval(isset($conf['mail_rate_ip'])?$conf['mail_rate_ip']:5);
	if($ip_max>0 && wj_mail_countable_ip($ip)){
		$row=$DB->get_row("SELECT COUNT(*) AS c FROM wjob_mail_log WHERE ip=? AND ctime>=? ",array($ip,$from));
		if(is_array($row) && intval($row['c']) >= $ip_max){
			return array(1,'该 IP 的发信次数已达上限（'.$ip_max.' 封/'.$window.' 秒），请稍后再试');
		}
	}
	return array(0,'ok');
}

/* 记录一次发信尝试 */
function wj_mail_log($type, $mail, $ip, $ok) {
	global $DB;
	if(!wj_mail_log_ready($DB))return false;
	$mail=preg_replace('/^(.{0,150}).*$/','\\1',(string)$mail);
	$ip=preg_replace('/^(.{0,45}).*$/','\\1',(string)$ip);
	$type=preg_replace('/^(.{0,20}).*$/','\\1',(string)$type);
	return $DB->query("INSERT INTO wjob_mail_log (`type`,`mail`,`ip`,`ctime`,`ok`) VALUES (?,?,?,?,?)",
		array($type,$mail,$ip,time(),$ok?1:0));
}

/* 清理过期日志（避免表无限膨胀），每天最多执行一次 */
function wj_mail_log_clean($DB) {
	global $conf;
	if(!wj_mail_log_ready($DB))return false;
	$keep=intval(isset($conf['mail_rate_window'])?$conf['mail_rate_window']:3600);
	if($keep<3600)$keep=3600;
	$now=time();
	$row=$DB->get_row("SELECT MAX(`ctime`) AS m FROM wjob_mail_log");
	$last=is_array($row)?intval($row['m']):0;
	//同一小时内最多清理一次
	if($last>0 && ($now-$last) < 3600)return false;
	$DB->query("DELETE FROM wjob_mail_log WHERE ctime<?",array($now-$keep*3));
	return true;
}

function send_mail($to, $sub, $msg, $type='other', $skip_global=false) {
	global $conf,$DB;
	$host=isset($conf['mail_stmp'])?trim($conf['mail_stmp']):'';
	$user=isset($conf['mail_name'])?trim($conf['mail_name']):'';
	//库里的密码是加密存储的，这里解密后使用；兼容老库的明文
	$pwd_raw=isset($conf['mail_pwd'])?(string)$conf['mail_pwd']:'';
	$pwd=wj_secret_decrypt($pwd_raw);
	$port=intval(isset($conf['mail_port'])?$conf['mail_port']:25);
	if($host===''||$user===''||$pwd===''||$port<=0)return '未配置发信邮箱';

	//限流检查（按 IP + 全局）；告警邮件可选择跳过全局限制
	$ip=function_exists('real_ip')?real_ip():wj_server('REMOTE_ADDR','');
	$chk=wj_mail_rate_check($type,$ip,$skip_global);
	if($chk[0]===1){
		wj_mail_log($type,$to,$ip,false);
		return $chk[1];
	}
	wj_mail_log_clean($DB);

	//465/994 是 SSL 端口；也允许在主机名里直接写 ssl://
	$ssl=($port==465||$port==994||stripos($host,'ssl://')===0);
	$host=preg_replace('#^(ssl|tls)://#i','',$host);
	if(!class_exists('SMTP'))include_once ROOT.'includes/smtp.class.php';
	$mail=new SMTP($host,$port,true,$user,$pwd,$ssl);
	$mail->time_out=10; //避免告警邮件把定时任务卡住
	$mail->att=array();
	$nick=defined('MAIL_FROM_NAME')?MAIL_FROM_NAME:(isset($conf['sitename'])?$conf['sitename']:'云监控');
	if($mail->send($to,$user,$sub,$msg,$nick)){
		wj_mail_log($type,$to,$ip,true);
		return true;
	}
	wj_mail_log($type,$to,$ip,false);
	$err=isset($mail->log)?trim(strip_tags(str_replace('<br/>',"\n",$mail->log))):'';
	if($err==='')$err='发送失败，请检查 SMTP 配置';
	return $err;
}

function daddslashes($string, $force = 0, $strip = FALSE) {
	//PHP 5.4 起 magic_quotes_gpc 已被移除，恒为 false，这里直接转义
	if(is_array($string)) {
		foreach($string as $key => $val) {
			$string[$key] = daddslashes($val, $force, $strip);
		}
	} else {
		$string = $strip ? stripslashes($string) : $string;
		//有数据库连接时用驱动级转义（多字节字符集下比 addslashes 安全）
		if (isset($GLOBALS['DB']) && is_object($GLOBALS['DB']) && method_exists($GLOBALS['DB'], 'escape')) {
			$string = $GLOBALS['DB']->escape($string);
		} else {
			$string = addslashes($string);
		}
	}
	return $string;
}

function strexists($string, $find) {
	return !(strpos($string, $find) === FALSE);
}

function dstrpos($string, $arr) {
	if(empty($string)) return false;
	foreach((array)$arr as $v) {
		if(strpos($string, $v) !== false) {
			return true;
		}
	}
	return false;
}

function checkmobile() {
	$useragent = strtolower(wj_server('HTTP_USER_AGENT'));
	$accept = wj_server('HTTP_ACCEPT');
	$via = wj_server('HTTP_VIA');
	$ualist = array('ucweb', 'midp', 'mqqrowser/mini');
	$noualist = array('macintosh', 'msie', 'windows nt', 'applewebkit');
	if((dstrpos($useragent, $ualist) || strexists($accept, "VND.WAP") || strexists($via,"wap")) && !dstrpos($useragent, $noualist))
		return true;
	else
		return false;
}

function checkpc() {
	$useragent = strtolower(wj_server('HTTP_USER_AGENT'));
	$ualist = array('macintosh', 'msie', 'windows nt', 'applewebkit');
	$noualist = array('android','moblie','wap','phone');
	if(dstrpos($useragent, $ualist) && !dstrpos($useragent, $noualist))
		return true;
	else
		return false;
}
function wj_group_name($groupid){
	global $DB;
	static $cache=array();
	$groupid=intval($groupid);
	if($groupid<=0)return '普通会员';
	if(isset($cache[$groupid]))return $cache[$groupid];
	$r=$DB->get_row("SELECT name FROM wjob_group WHERE groupid=? LIMIT 1",array($groupid));
	$cache[$groupid]=(is_array($r)&&!empty($r['name']))?$r['name']:'普通会员';
	return $cache[$groupid];
}

function wj_group_min_interval($groupid){
	global $DB;
	static $cache=array();
	$groupid=intval($groupid);
	if($groupid<=0)$groupid=1;
	if(isset($cache[$groupid]))return $cache[$groupid];
	$r=$DB->get_row("SELECT min_interval FROM wjob_group WHERE groupid=? LIMIT 1",array($groupid));
	$v=(is_array($r)&&intval($r['min_interval'])>0)?intval($r['min_interval']):300;
	if($v<30)$v=30;
	$cache[$groupid]=$v;
	return $v;
}

function wj_user_min_interval($username){
	global $DB,$conf;
	static $cache=array();
	$username=(string)$username;
	if($username==='')return 300;
	if(isset($cache[$username]))return $cache[$username];
	$u=$DB->get_row("SELECT userid,groupid FROM wjob_user WHERE user=? LIMIT 1",array($username));
	if(!is_array($u)){
		$cache[$username]=300;
		return 300;
	}
	if(isset($conf['adminid']) && intval($conf['adminid'])===intval($u['userid'])){
		$cache[$username]=30;
		return 30;
	}
	$cache[$username]=wj_group_min_interval(isset($u['groupid'])?$u['groupid']:1);
	return $cache[$username];
}

/* 解析任务频率输入：支持 30/60/300/1800 秒与自定义秒数。
 * 返回值已按用户组权限和系统调度频率校验，非法时返回 0 并设置 $error。
 */
function wj_task_interval_input($sysid,$owner,&$error){
	global $sysfreq;
	$mode=isset($_POST['pl'])?trim((string)$_POST['pl']):'';
	if($mode==='custom'){
		$pl=intval(isset($_POST['pl_custom'])?$_POST['pl_custom']:0);
	}else{
		$pl=intval($mode);
	}
	$min=wj_user_min_interval($owner);
	$sysmin=isset($sysfreq[intval($sysid)])?intval($sysfreq[intval($sysid)]):30;
	if($sysmin<30)$sysmin=30;
	$allowed=max($min,$sysmin,30);
	if($pl<=0)$pl=$allowed;
	if($pl>86400)$pl=86400;
	if($pl<$allowed){
		$error='该任务最快只能设置为 '.wj_format_interval($allowed).' 一次（用户组权限 '.wj_format_interval($min).'，系统调度频率 '.wj_format_interval($sysmin).'）。';
		return 0;
	}
	return $pl;
}

function wj_mail_configured(){
	global $conf;
	return (!empty($conf['mail_stmp']) && !empty($conf['mail_name']) && !empty($conf['mail_pwd']) && intval(isset($conf['mail_port'])?$conf['mail_port']:0)>0);
}

function wj_send_verification($username,$email){
	global $DB,$conf,$siteurl;
	if(!wj_mail_configured())return '未配置发信邮箱';
	if(!function_exists('random_bytes')){
		$token=md5(uniqid('',true).mt_rand());
	}else{
		$token=bin2hex(random_bytes(32));
	}
	$hash=hash('sha256',$token);
	$expire=time()+86400;
	$DB->query("UPDATE wjob_user SET email_token=?,email_expire=?,email_send=? WHERE user=?",array($hash,$expire,time(),$username));
	$base=rtrim(isset($siteurl)?$siteurl:'', '/');
	$link=$base.'/index.php?mod=verify&user='.urlencode($username).'&token='.$token;
	$site=defined('PROGRAM_NAME')?PROGRAM_NAME:(isset($conf['sitename'])?$conf['sitename']:'云监控');
	$body='您好，'.htmlspecialchars($username,ENT_QUOTES).'：<br/><br/>'
		.'感谢注册 <b>'.htmlspecialchars($site,ENT_QUOTES).'</b>。请点击下面的链接完成邮箱验证：<br/><br/>'
		.'<a href="'.htmlspecialchars($link,ENT_QUOTES).'" target="_blank">'.htmlspecialchars($link,ENT_QUOTES).'</a><br/><br/>'
		.'链接 24 小时内有效，只能使用一次。<br/>'
		.'如果不是你本人操作，请忽略本邮件。<br/><br/>'
		.'—— '.htmlspecialchars($site,ENT_QUOTES).'（系统邮件，请勿直接回复）';
	$r=send_mail($email,'【'.$site.'】验证你的邮箱',$body,'verify');
	if($r!==true){
		$DB->query("UPDATE wjob_user SET email_token=NULL,email_expire=0 WHERE user=?",array($username));
	}
	return $r;
}

function wj_format_interval($seconds){
	$seconds=intval($seconds);
	if($seconds<=0)$seconds=30;
	if($seconds%3600===0)return ($seconds/3600).' 小时';
	if($seconds%60===0)return ($seconds/60).' 分钟';
	return $seconds.' 秒';
}

function usergroup()
{
	global $isadmin,$row;
	if ($isadmin==1)return '管理员';
	return wj_group_name(isset($row['groupid'])?$row['groupid']:1);
}
function authcode($string, $operation = 'DECODE', $key = '', $expiry = 0) {
	$ckey_length = 4;
	$key = md5($key ? $key : ENCRYPT_KEY);
	$keya = md5(substr($key, 0, 16));
	$keyb = md5(substr($key, 16, 16));
	$keyc = $ckey_length ? ($operation == 'DECODE' ? substr($string, 0, $ckey_length): substr(md5(microtime()), -$ckey_length)) : '';
	$cryptkey = $keya.md5($keya.$keyc);
	$key_length = strlen($cryptkey);
	$string = $operation == 'DECODE' ? base64_decode(substr($string, $ckey_length)) : sprintf('%010d', $expiry ? $expiry + time() : 0).substr(md5($string.$keyb), 0, 16).$string;
	$string_length = strlen($string);
	$result = '';
	$box = range(0, 255);
	$rndkey = array();
	for($i = 0; $i <= 255; $i++) {
		$rndkey[$i] = ord($cryptkey[$i % $key_length]);
	}
	for($j = $i = 0; $i < 256; $i++) {
		$j = ($j + $box[$i] + $rndkey[$i]) % 256;
		$tmp = $box[$i];
		$box[$i] = $box[$j];
		$box[$j] = $tmp;
	}
	for($a = $j = $i = 0; $i < $string_length; $i++) {
		$a = ($a + 1) % 256;
		$j = ($j + $box[$a]) % 256;
		$tmp = $box[$a];
		$box[$a] = $box[$j];
		$box[$j] = $tmp;
		$result .= chr(ord($string[$i]) ^ ($box[($box[$a] + $box[$j]) % 256]));
	}
	if($operation == 'DECODE') {
		//PHP 8 下非数字字符串参与减法会抛 TypeError（用错密钥/篡改 cookie 时必然出现），这里显式转整数
		$wj_expire=intval(substr($result, 0, 10));
		if(($wj_expire == 0 || $wj_expire - time() > 0) && substr($result, 10, 16) == substr(md5(substr($result, 26).$keyb), 0, 16)) {
			return substr($result, 26);
		} else {
			return '';
		}
	} else {
		return $keyc.str_replace('=', '', base64_encode($result));
	}
}
function random($length, $numeric = 0) {
	$seed = base_convert(md5(microtime().wj_server('DOCUMENT_ROOT','/')), 16, $numeric ? 10 : 35);
	$seed = $numeric ? (str_replace('0', '', $seed).'012340567890') : ($seed.'zZ'.strtoupper($seed));
	$hash = '';
	$max = strlen($seed) - 1;
	for($i = 0; $i < $length; $i++) {
		$hash .= $seed[mt_rand(0, $max)];
	}
	return $hash;
}
function sysmsg($msg = '未知的异常',$die = true) {
    $site = defined('PROGRAM_NAME') ? PROGRAM_NAME : '云监控';
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>站点提示 · <?php echo htmlspecialchars($site,ENT_QUOTES);?></title>
<style>
:root{color-scheme:light;--bg:#f6f7fb;--surface:#fff;--ink:#171a26;--ink2:#4d5568;--ink3:#8a92a6;--line:#e8eaf1;--brand:#5b5bd6;--brand2:#8b5cf6;--soft:#eef0ff}
@media(prefers-color-scheme:dark){:root{color-scheme:dark;--bg:#0b0d14;--surface:#12151f;--ink:#f3f4f8;--ink2:#b2b8c8;--ink3:#7f879b;--line:rgba(255,255,255,.08);--brand:#818cf8;--brand2:#a78bfa;--soft:rgba(129,140,248,.13)}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(800px 500px at 10% 0%,rgba(99,102,241,.12),transparent 65%),radial-gradient(700px 500px at 100% 100%,rgba(20,184,166,.09),transparent 65%),var(--bg);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;-webkit-font-smoothing:antialiased}
.shell{width:100%;max-width:660px}
.brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:20px;font-weight:700;letter-spacing:-.02em}
.logo{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--brand),var(--brand2));box-shadow:0 10px 24px -10px rgba(99,102,241,.65)}
.logo svg{width:21px;height:21px}
.card{padding:34px;border:1px solid var(--line);border-radius:24px;background:var(--surface);box-shadow:0 30px 70px -32px rgba(25,31,66,.35);text-align:center}
.icon{width:56px;height:56px;margin:0 auto 18px;border-radius:18px;display:flex;align-items:center;justify-content:center;background:var(--soft);color:var(--brand);font-size:26px;font-weight:700}
.body{color:var(--ink2);font-size:13px;line-height:1.85;text-align:left}
.body h2,.body h3{color:var(--ink);font-size:19px;line-height:1.4;margin:0 0 10px;letter-spacing:-.03em}
.body h4{color:var(--ink);font-size:15px;margin:18px 0 8px}
.body ul{padding-left:20px;margin:8px 0}
.body a{color:var(--brand);font-weight:600;text-decoration:none}
.body a:hover{text-decoration:underline}
.body code{padding:2px 5px;border-radius:5px;background:var(--soft);font-family:Menlo,Consolas,monospace;font-size:12px}
.body font[color="red"],.body .text-bad{color:#dc4d5c}
.actions{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:24px;padding-top:20px;border-top:1px solid var(--line)}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 18px;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink2);font-size:12.5px;font-weight:600;text-decoration:none}
.btn.primary{border-color:transparent;color:#fff;background:linear-gradient(135deg,var(--brand),var(--brand2));box-shadow:0 10px 24px -12px rgba(91,91,214,.6)}
@media(max-width:480px){.card{padding:25px 20px;border-radius:20px}.body{font-size:12.5px}}
</style>
</head>
<body>
<main class="shell">
  <div class="brand"><span class="logo"><svg viewBox="0 0 24 24" fill="none"><path d="M7.5 17.5a4 4 0 0 1-.5-7.97A5 5 0 0 1 16.5 8.5 4.5 4.5 0 0 1 17 17.5h-9.5Z" fill="#fff"/><path d="M8.3 13.1 10.6 15l1.9-3.3 1.6 2" stroke="#5b5bd6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><?php echo htmlspecialchars($site,ENT_QUOTES);?></div>
  <section class="card">
    <div class="icon">!</div>
    <div class="body"><?php echo $msg;?></div>
    <div class="actions"><a class="btn primary" href="./">返回首页</a><a class="btn" href="javascript:history.back(-1)">返回上一页</a></div>
  </section>
</main>
</body>
</html>
    <?php
    if ($die == true) {
        die;
    }
}

//登录令牌解码：支持密钥轮换（ENCRYPT_KEY 为主，ENCRYPT_KEY_OLD 为逗号分隔的旧密钥）
//换 key 后老用户不会被强制退出，解码成功即可继续使用
function wj_authcode_keys(){
	$keys=array();
	if(defined('ENCRYPT_KEY') && ENCRYPT_KEY)$keys[]=ENCRYPT_KEY;
	if(defined('ENCRYPT_KEY_OLD') && ENCRYPT_KEY_OLD){
		foreach(explode(',',ENCRYPT_KEY_OLD) as $k){
			$k=trim($k);
			if($k!=='')$keys[]=$k;
		}
	}
	if(!defined('ENCRYPT_KEY') || !ENCRYPT_KEY)$keys[]='caihong-wjob-5120-default-key';
	return array_values(array_unique($keys));
}

function wj_authcode_decode($token){
	if($token==='')return '';
	foreach(wj_authcode_keys() as $k){
		$r=authcode($token,'DECODE',$k);
		if($r!=='')return $r;
	}
	return '';
}
?>