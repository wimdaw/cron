<?php
define('IN_CRONLITE', true);
define('IN_CRONJOB', true);
define('SYSTEM_ROOT', dirname(__FILE__).'/');
define('ROOT', dirname(SYSTEM_ROOT).'/');

require_once(SYSTEM_ROOT.'compat.php');

function curl_run($url) {
	$curl=curl_init($url);
	curl_setopt($curl,CURLOPT_SSL_VERIFYPEER,false);
	curl_setopt($curl,CURLOPT_SSL_VERIFYHOST,false);
	curl_setopt($curl,CURLOPT_TIMEOUT,2);
	curl_setopt($curl,CURLOPT_RETURNTRANSFER,1);
	curl_exec($curl);
	return true;
}

/* 并行触发内部系统，父请求只负责派发，不等待各系统完成全部检测 */
function wj_dispatch_urls($urls){
	if(!count($urls))return 0;
	if(!function_exists('curl_multi_init')){
		foreach($urls as $u)curl_run($u);
		return count($urls);
	}
	$mh=curl_multi_init();
	$hs=array();
	foreach($urls as $u){
		$ch=curl_init($u);
		curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,false);
		curl_setopt($ch,CURLOPT_SSL_VERIFYHOST,false);
		curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
		curl_setopt($ch,CURLOPT_TIMEOUT_MS,900);
		curl_setopt($ch,CURLOPT_CONNECTTIMEOUT_MS,900);
		curl_multi_add_handle($mh,$ch);
		$hs[]=$ch;
	}
	$deadline=microtime(true)+1.5;
	do{
		$mrc=curl_multi_exec($mh,$running);
		if($running)curl_multi_select($mh,0.15);
	}while($running && $mrc==CURLM_OK && microtime(true)<$deadline);
	foreach($hs as $ch){
		curl_multi_remove_handle($mh,$ch);
		curl_close($ch);
	}
	curl_multi_close($mh);
	return count($urls);
}

/* 任务执行 + 状态记录 + 告警
 * 返回 true 表示已执行，false 表示因频率/暂停等原因跳过
 */
function wj_run_job($row) {
	global $DB,$date,$siteurl,$conf,$wj_mail_cache,$wj_has_status,$sysfreq;

	$time=time();
	$eff_interval=intval($row['pl']);
	$min_interval=wj_user_min_interval(isset($row['lx'])?$row['lx']:'');
	$sys_interval=isset($sysfreq[intval($row['sysid'])])?intval($sysfreq[intval($row['sysid'])]):30;
	if($sys_interval<30)$sys_interval=30;
	if($eff_interval<$min_interval)$eff_interval=$min_interval;
	if($eff_interval<$sys_interval)$eff_interval=$sys_interval;
	if($eff_interval<30)$eff_interval=30;
	if ($row['time']+$eff_interval>$time) return false;

	$url=$row['url'];
	$curl=curl_init();
	if($row['usep']==1) curl_setopt($curl,CURLOPT_PROXY,$row['proxy']);
	curl_setopt($curl,CURLOPT_URL,$url);
	curl_setopt($curl,CURLOPT_CONNECTTIMEOUT,3);
	curl_setopt($curl,CURLOPT_TIMEOUT,5);
	curl_setopt($curl,CURLOPT_NOBODY,1);
	curl_setopt($curl,CURLOPT_RETURNTRANSFER,1);
	curl_setopt($curl,CURLOPT_AUTOREFERER,1);
	curl_setopt($curl,CURLOPT_SSL_VERIFYPEER,false);
	curl_setopt($curl,CURLOPT_SSL_VERIFYHOST,false);
	if ($row['referer']!='') curl_setopt($curl,CURLOPT_REFERER,$row['referer']);
	if ($row['useragent']!='') curl_setopt($curl,CURLOPT_USERAGENT,$row['useragent']);
	if ($row['cookie']!='') curl_setopt($curl,CURLOPT_COOKIE,$row['cookie']);
	if($row['post']==1){
		$postfields=str_replace('[时间]',$date,$row['postfields']);
		curl_setopt($curl,CURLOPT_POST,1);
		curl_setopt($curl,CURLOPT_POSTFIELDS,$postfields);
	}

	$t0=microtime(true);
	curl_exec($curl);
	$code=intval(@curl_getinfo($curl,CURLINFO_HTTP_CODE));
	$rt=intval((microtime(true)-$t0)*1000);

	$ok=($code>=200 && $code<400);
	$jobid=intval($row['jobid']);

	if(!$wj_has_status){
		//旧库尚未升级：只更新原有字段，保证监控不中断
		$DB->query("update `wjob_job` set `times`=`times`+1,`timeb`=?,`time`=? where `jobid`=?",array($date,$time,$jobid));
		return true;
	}

	$was_bad=(isset($row['st']) && $row['st']==2);
	$alerted=isset($row['alerted'])?intval($row['alerted']):0;
	$alerttime=isset($row['alerttime'])?intval($row['alerttime']):0;
	$fail=isset($row['fail'])?intval($row['fail']):0;

	if($ok){
		//从异常恢复：发一次恢复通知
		if($was_bad && $alerted==1 && !empty($conf['alert_enable'])){
			wj_alert_mail($row,'recover',$code);
		}
		//恢复正常：同时清掉告警时间戳，让下一轮故障能立刻再次告警（否则站点抖动时会被间隔限频吞掉）
		$DB->query("update `wjob_job` set `times`=`times`+1,`timeb`=?,`time`=?,`st`=1,`fail`=0,`lastcode`=?,`rt`=?,`alerted`=0,`alerttime`=0 where `jobid`=?",
			array($date,$time,$code,$rt,$jobid));
	}else{
		$fail++;
		$need_alert=(
			!empty($conf['alert_enable'])
			&& $fail>=max(1,intval(isset($conf['alert_fail'])?$conf['alert_fail']:3))
			&& $alerted==0
			&& ($alerttime==0 || $alerttime+max(60,intval(isset($conf['alert_interval'])?$conf['alert_interval']:3600))<=time())
		);
		if($need_alert){
			$row['fail']=$fail;
			if(wj_alert_mail($row,'fail',$code)){
				$alerted=1;
				$alerttime=time();
			}
		}
		$DB->query("update `wjob_job` set `times`=`times`+1,`timeb`=?,`time`=?,`st`=2,`fail`=?,`lastcode`=?,`rt`=?,`alerted`=?,`alerttime`=? where `jobid`=?",
			array($date,$time,$fail,$code,$rt,$alerted,$alerttime,$jobid));
	}
	return true;
}

/* 发送告警邮件（失败/恢复），收件人为任务创建者绑定的邮箱 */
function wj_alert_mail($row,$type,$code){
	global $DB,$wj_mail_cache,$conf;
	$owner=isset($row['lx'])?$row['lx']:'';
	if($owner==='')return false;
	if(!isset($wj_mail_cache[$owner])){
		$u=$DB->get_row("SELECT email FROM wjob_user WHERE user=? limit 1",array($owner));
		$wj_mail_cache[$owner]=(is_array($u) && !empty($u['email']))?$u['email']:'';
	}
	$to=$wj_mail_cache[$owner];
	if($to==='')return false;

	$name=isset($conf['sitename'])?$conf['sitename']:'监控站点';
	$mc=$row['mc']!==''?$row['mc']:'未命名任务';
	$code_txt=$code>0?('HTTP '.$code):'无法连接';
	$when=date('Y-m-d H:i:s');
	if($type=='recover'){
		$sub='【已恢复】'.$mc;
		$body="任务已恢复正常访问。<br/><br/>任务：".htmlspecialchars($mc,ENT_QUOTES)
			."<br/>网址：".htmlspecialchars($row['url'],ENT_QUOTES)
			."<br/>状态：".$code_txt
			."<br/>时间：".$when."<br/><br/>—— ".$name;
	}else{
		$sub='【监控告警】'.$mc.' 访问异常';
		$body="任务连续 ".intval($row['fail'])." 次访问失败，请及时检查。<br/><br/>任务：".htmlspecialchars($mc,ENT_QUOTES)
			."<br/>网址：".htmlspecialchars($row['url'],ENT_QUOTES)
			."<br/>状态：".$code_txt
			."<br/>时间：".$when."<br/><br/>—— ".$name;
	}
	//告警邮件跳过全局限流（保证监控不被静默丢失），但仍受单 IP 限制
	$r=@send_mail($to,$sub,$body,'alert',true);
	return $r===true;
}

function run_fast($sysid) {//秒刷模式运行
	global $DB,$t,$seconds;
	for($i=1;$i<=$seconds;$i++){
		$rs=$DB->query("select * from `wjob_job` where sysid='$sysid' and zt='0' and start<=$t and stop>=$t");
		while ($row = $DB->fetch($rs)) {
			wj_run_job($row);
		}
	}
}

function run_basic($sysid) {//普通模式运行
	global $DB,$rs;
	if(!$rs)return;
	while ($row = $DB->fetch($rs)) {
		wj_run_job($row);
	}
}

function dojob($sysid=0){
$host=wj_server('HTTP_HOST');
$port=wj_server('SERVER_PORT',80);
if(strpos($host,':')!==false){$p=explode(':',$host);$host=$p[0];if(!empty($p[1]))$port=$p[1];}
$fp=@fsockopen($host,intval($port),$errno,$errstr,2);
if(!$fp)return false;
$out="GET {$_SERVER['PHP_SELF']}?key=".urlencode(isset($_GET['key'])?$_GET['key']:'')."&sys=".intval($sysid)." HTTP/1.0".PHP_EOL;
$out.="Host: {$_SERVER['HTTP_HOST']}".PHP_EOL;
$out.="Connection: Close".PHP_EOL.PHP_EOL;
fputs($fp,$out);
fclose($fp);
return true;
}

if (function_exists("set_time_limit"))
{
	@set_time_limit(0);
}
if (function_exists("ignore_user_abort"))
{
	@ignore_user_abort(true);
}

include_once ROOT.'config.php';

wj_init_error_reporting();

if(function_exists('date_default_timezone_set'))date_default_timezone_set("PRC");
$date=date("Y-m-j H:i:s");
$t=date("H");

if(!isset($port))$port='3306';
//连接数据库
include_once(ROOT."includes/db.class.php");
if(defined('SQLITE'))$DB=new DB($db_file);
else $DB=new DB($host,$user,$pwd,$dbname,$port);

if(!$DB->link){
	if(defined('DEBUG') && DEBUG)exit('DB Connect Error: '.$DB->connect_error);
	exit('DB Connect Error');
}

$conf=$DB->get_row("SELECT * FROM wjob_config WHERE id='1' limit 1");//获取系统配置
if(!is_array($conf))exit('Database is not installed.');

//老库兼容：SMTP 密码曾是明文存储，这里一次性升级为加密存储
if(!empty($conf['mail_pwd']) && !wj_secret_is_encrypted($conf['mail_pwd'])){
	$enc=wj_secret_encrypt($conf['mail_pwd']);
	if($enc!==null && $DB->query("update `wjob_config` set `mail_pwd`=? where `id`='1'",array($enc))){
		$conf['mail_pwd']=$enc;
	}
}

$siteurl=isset($conf['siteurl'])?$conf['siteurl']:(isset($siteurl)?$siteurl:'');
$szie=$conf['interval'];

$seconds=explode('-',$conf['seconds']);
$loop=explode('-',$conf['loop']);
$multi=explode('-',$conf['multi']);
//系统可扩展到 20 个，旧配置只有 8 段时自动补 0
$seconds=array_pad($seconds,20,0);
$loop=array_pad($loop,20,0);
$multi=array_pad($multi,20,0);

//每个系统的调度频率（秒），系统全天 24 小时运行
$sysnum=max(1,intval(isset($conf['sysnum'])?$conf['sysnum']:1));
$sysfreq=array();
for($si=1;$si<=20;$si++)$sysfreq[$si]=300;
if(!empty($conf['sysfreq'])){
	$arr=explode('|',$conf['sysfreq']);
	foreach($arr as $i=>$v){
		$v=intval($v);
		if($v<30)$v=30;
		if($v>86400)$v=86400;
		$sysfreq[$i+1]=$v;
	}
}
unset($arr,$i,$v,$si);

include_once(ROOT."includes/function.php");

//旧库未执行升级时自动降级（不记录状态、不发告警），避免监控中断
$wj_has_status=($DB->query("SELECT `st` FROM `wjob_job` LIMIT 1")!==false);
$wj_mail_cache=array();

$wj_key=isset($_GET['key'])?$_GET['key']:'';
if(!empty($conf['cronkey']) && $conf['cronkey']!=$wj_key)
exit("CronKey Access Denied!");
?>
