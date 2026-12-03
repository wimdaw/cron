<?php
/* 统一监控入口：
 *   /cron/job.php                   -> 一次请求，内部按监控时段调度全部系统
 *   /cron/job.php?sys=1             -> 仅运行指定系统（兼容旧入口）
 */
@chdir(dirname(__FILE__));
include_once("../includes/cron.inc.php");

if(!isset($_GET['sys']) || intval($_GET['sys'])<=0){
	$scheme=(isset($_SERVER['SERVER_PORT']) && intval($_SERVER['SERVER_PORT'])==443)?'https':'http';
	$host=isset($_SERVER['HTTP_HOST'])?$_SERVER['HTTP_HOST']:'localhost';
	if(!empty($siteurl)){
		$endpoint=rtrim($siteurl,'/').'/cron/job.php';
	}else{
		$script=isset($_SERVER['SCRIPT_NAME'])?$_SERVER['SCRIPT_NAME']:'/cron/job.php';
		$root=rtrim(dirname(dirname($script)),'/');
		$endpoint=$scheme.'://'.$host.$root.'/cron/job.php';
	}
	$key=isset($_GET['key'])?$_GET['key']:'';
	$dispatched=array();
	$urls=array();
	$now=time();
	for($i=1;$i<=$sysnum;$i++){
		$freq=isset($sysfreq[$i])?max(30,intval($sysfreq[$i])):300;
		$row_last=$DB->get_row("SELECT last FROM wjob_info WHERE sysid=? LIMIT 1",array($i));
		if(!is_array($row_last)){
			@$DB->query("INSERT INTO `wjob_info` (`sysid`,`times`) VALUES (?,0)",array($i));
			$row_last=array('last'=>null);
		}
		$last_ts=!empty($row_last['last'])?strtotime($row_last['last']):0;
		if($last_ts>0 && ($now-$last_ts)<$freq)continue;
		$urls[]=$endpoint.'?sys='.$i.'&key='.urlencode($key).'&internal=1';
		$dispatched[]=$i;
		//先占位，避免外部每 30 秒触发时重复派发尚未完成的长任务
		$DB->query("update wjob_info set last=? where sysid=?",array($date,$i));
	}
	wj_dispatch_urls($urls);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'dispatched:'.(count($dispatched)?implode(',',$dispatched):'none').' at '.$date;
	exit;
}

$sysid=intval($_GET['sys']);
if($sysid<1 || $sysid>intval($sysnum))exit('Invalid system');
$seconds=$seconds[$sysid-1];
$loop=$loop[$sysid-1];
$multi=$multi[$sysid-1];
$start=intval(isset($_GET['start'])?$_GET['start']:0);
$num=intval(isset($_GET['num'])?$_GET['num']:30);
if($num<=0)$num=30;

if($multi==1) {
	if(isset($_GET['multi']))
		$rs=$DB->query("select * from `wjob_job` where sysid='$sysid' and zt='0' and start<=$t and stop>=$t limit $start,$num");
	else {
		$szie=$szie==0 ? 30 :$szie;
		$nump=$DB->count("select count(*) from wjob_job WHERE sysid='$sysid'");
		$xz=ceil($nump/$szie);
		for($i=0;$i<=$xz;$i++){
			$start=$i*$szie;
			curl_run(($_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'].'?sys='.$sysid.'&key='.urlencode(isset($_GET['key'])?$_GET['key']:'').'&multi=on&start='.$start.'&num='.$szie);
		}
		exit("Successful opening of {$xz} threads!");
	}
} else {
if($szie!=0) {
	$nump=$DB->count("select count(*) from wjob_job WHERE sysid='$sysid'");
	$xz=ceil($nump/$szie);
	$shu=$DB->get_row("SELECT * FROM wjob_info WHERE sysid='$sysid' limit 1");
	$shu=$shu['times'];
	$up_shu=$shu+1;
	if($shu>=$xz)
	{
		$DB->query("update wjob_info set times='1' where sysid='$sysid'");
		$shu=0;
	}
	else
	{
		$DB->query("update wjob_info set times='".$up_shu."' where sysid='$sysid'");
	}
	$shu=$shu*$szie;
	$rs=$DB->query("select * from `wjob_job` where sysid='$sysid' and zt='0' and start<=$t and stop>=$t limit $shu,$szie");
}
else{
	$rs=$DB->query("select * from `wjob_job` where sysid='$sysid' and zt='0' and start<=$t and stop>=$t");
}
}

if($seconds>0){
run_fast($sysid);
}
else
{
run_basic($sysid);
}
$DB->query("update `wjob_info` set `last`='$date' where sysid='$sysid'");
$DB->query("update `wjob_info` set `times`=`times`+1,`last`='$date' where sysid='0'");

echo '<head><title>success in run</title></head>';
echo $date;


if($loop==1 && $seconds==0 && !isset($_GET['multi']))
dojob($sysid);
?>