<?php
 /*
　*　用户中心文件
*/ 
if(!defined('IN_CRONLITE'))exit();
$title="任务管理";
include_once(TEMPLATE_ROOT."head.php");


if($islogin==1){

$gls=$DB->count("SELECT count(*) from wjob_job WHERE lx='$gl'");
if($row['num']==$gls){}else{
$DB->query("UPDATE wjob_user SET num= '$gls' WHERE user = '$gl'");}

navi();
if(OPEN_CRON==0) {
	showmsg('当前站点未开启此功能。',2);exit;
}

echo'<div class="w h">云监控任务控制面板</div>';
echo'<div class="row">请从以下'.$conf['sysnum'].'个系统中选择一个总任务数较少的来添加你的网址监控任务。<br/>本系统有以下功能：自定义运行时间,自定义使用代理,自定义代理ip及端口号,自定义POST模拟,自定义POST数据,自定义COOKIE,自定义来源地址,自定义模拟浏览器。</div>';
echo'<div class="box">你总共建立了'.$gls.'条任务<hr/>';

$show=explode('|',$conf['show']);
//一次性分组统计，避免每个系统各查两次 count(*)
$all_count=array();
$my_count=array();
$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job GROUP BY sysid");
while($r=$DB->fetch($rs))$all_count[$r['sysid']]=$r['c'];
$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job WHERE lx='".$DB->escape($gl)."' GROUP BY sysid");
while($r=$DB->fetch($rs))$my_count[$r['sysid']]=$r['c'];
for($i=1;$i<=$conf['sysnum'];$i++) {
	$addstr='';
	$all_sys=isset($all_count[$i])?$all_count[$i]:0;
	$my_sys=isset($my_count[$i])?$my_count[$i]:0;
	echo'【系统'.$sysname[$i].'】'.$addstr.'<a href="index.php?mod=list&sys='.$i.$link.'">>>点击进入</a><br/>系统'.$sysname[$i].'总任务数：'.$all_sys.'/'.$sysmax[$i].'<br/>你的任务数：'.$my_sys.'<br/>执行频率：<span class="text-info">'.(isset($show[($i-1)])?$show[($i-1)]:'').'</span><hr/>';
}
echo'</div>';
echo '<div class="w h">运行日志:&nbsp&nbsp<a href="index.php?mod=all">详细>></a></div><div class="box">系统共有'.$zongs.'条任务<br>系统累计运行了'.$info['times'].'次<br>上次运行:'.$info['last'].'<br>当前时间:'.$date.'</div>';
if(function_exists("sys_getloadavg")){
$arr=sys_getloadavg();
echo '<div class="w h">系统负载:</div>';
$f=sys_getloadavg();
echo'<div class="box">';
echo"1min：{$f[0]}";
echo"|5min：{$f[1]}";
echo"|15min：{$f[2]}";
echo'</div>';
	}
  }
else{
showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);}

echo'<div class="copy"><a href="index.php">返回首页</a>-<a href="index.php?mod=help">功能介绍</a>-<a href="index.php?my=loginout">退出</a>';
include(ROOT.'includes/foot.php');
echo'</div>';
if($conf['sjyl']==1)
{$txt=file(ROOT.'includes/content/content.db');
shuffle($txt);
echo"$txt[0]";}
echo'</body></html>';
?>