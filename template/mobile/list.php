<?php
/*
 * 任务列表（触屏版）
 */
if(!defined('IN_CRONLITE'))exit();
if($islogin==1 && !isset($_GET['sys'])){
	header('Location: index.php?mod=user'.(isset($link)?$link:''));
	exit;
}
$title="任务列表";
include_once(TEMPLATE_ROOT."head.php");

if($islogin==1){

if(isset($conf['active']) && $conf['active']==1 && function_exists('phone_check'))phone_check();

$sysid=(int)$_GET['sys'];
if($sysid>$conf['sysnum'] || $sysid<=0)exit('参数错误！');

$gls=$DB->count("SELECT count(*) from ".DBQZ."_job WHERE lx='{$gl}' and sysid='{$sysid}'");

$my_job=$DB->count("SELECT count(*) from ".DBQZ."_job WHERE lx='{$gl}'");//更新任务总数
if(!isset($row['num']) || $row['num']!=$my_job){
$DB->query("UPDATE ".DBQZ."_user SET num= '$my_job' WHERE user = '$gl'");}

echo '<div class="w h">★系统'.$sysname[$sysid].'任务列表★[<a href="index.php?mod=user&'.$link.'">切换系统</a>]</div>';
echo '<div class="box">你总共建立了'.$gls.'个任务！<br/><a href="index.php?mod=sc&my=add&sys='.$sysid.$link.'">创建一个新任务</a>|<a href="index.php?mod=sc&my=bulk&sys='.$sysid.$link.'">批量添加任务</a><br/><a href="index.php?mod=set&my=qk&sys='.$sysid.$link.'">清空所有</a>|<a href="index.php?mod=output&sys='.$sysid.$link.'">导出所有</a>|<a href="index.php?mod=sc&my=upload&sys='.$sysid.$link.'">文件导入</a></div>';

$sql="sysid='".$sysid."'";
$pagelink='&sys='.$sysid;

$pagesize=$conf['pagesize'];
if (!isset($_GET['page'])) {
	$page = 1;
	$pageu = 0;
} else {
	$page = intval($_GET['page']);
	if($page<1)$page=1;
	$pageu = ($page - 1) * $pagesize;
}

$i=0;
$rs=$DB->query("SELECT * FROM ".DBQZ."_job WHERE lx='{$gl}' and {$sql} order by jobid desc limit $pageu,$pagesize");
while($myrow = $DB->fetch($rs))
{
$i++;
$pagesl = $i + ($page - 1) * $pagesize;
$st=isset($myrow['st'])?intval($myrow['st']):0;
$code=isset($myrow['lastcode'])?intval($myrow['lastcode']):0;
if($st==1)$st_txt='<span class="text-ok">正常</span>';
elseif($st==2)$st_txt='<span class="text-bad">异常</span>';
else $st_txt='未检测';

echo '<div class="box">';
echo $pagesl.'.'.htmlspecialchars($myrow['mc'],ENT_QUOTES).'<br>网址:<a href="'.htmlspecialchars($myrow['url'],ENT_QUOTES).'" target="_blank" rel="noreferrer">'.htmlspecialchars($myrow['url'],ENT_QUOTES).'</a>';
echo '<br>状态:'.$st_txt.($st!=0?' (HTTP '.($code>0?$code:'-').')':'');
echo '<br>创建时间:'.$myrow['timea'].'<br>执行次数:'.$myrow['times'].'<br>上次执行:'.dgmdate($myrow['timeb']).'<br>运行时间:';
if ($myrow['zt'] == '1'){
echo '暂停运行...';
}else{
echo $myrow['start'].'时 - '.$myrow['stop'].'时';
if($myrow['pl']!=0)
echo '<br>运行频率:'.$myrow['pl'].'秒/次';
echo '<br>已开启:';
}
if($myrow['usep']==1)echo '代理IP.';
if($myrow['post']==1)echo '模拟POST.';
if($myrow['cookie']!='')echo '模拟Cookie.';
if($myrow['referer']!='')echo '模拟来源.';
if($myrow['useragent']!='')echo '模拟浏览器.';
echo '<br>';
echo '<a href="index.php?mod=sc&my=edit&jobid='.$myrow['jobid'].$link.'">编辑任务</a>|';
if ($myrow['zt'] == '1') {
echo '<a href="index.php?mod=sc&my=kq&jobid='.$myrow['jobid'].$link.'">开启运行</a>';
}else{
echo '<a href="index.php?mod=sc&my=zt&jobid='.$myrow['jobid'].$link.'">暂停运行</a>';}
echo '|<a href="index.php?mod=sc&my=del&jobid='.$myrow['jobid'].$link.'">删除任务</a></div>';}

echo'<div class="row">';
$s = ceil($gls / $pagesize);
if($s<1)$s=1;
echo "共有" . $s . "页(" . $page . "/" . $s . ")<br>";
$pagea = $page - 1;
$pageb = $page + 1;
if ($page != 1) {
echo'<a href="index.php?mod=list'.$pagelink.'&page='.$pagea.$link.'">上一页</a> ';
}
if($page!=$s){
echo'<a href="index.php?mod=list'.$pagelink.'&page='.$pageb.$link.'">下一页</a>';
}
if($opuser==1)
	echo '<form action="index.php" method="get"><input type="hidden" name="mod" value="list"><input type="hidden" name="sys" value="'.$sysid.'"><input type="hidden" name="user" value="'.$gl.'"><input type="text" name="page" value="'.$page.'"><br><input type="submit" value="跳转"></form>';
else
	echo '<form action="index.php" method="get"><input type="hidden" name="mod" value="list"><input type="hidden" name="sys" value="'.$sysid.'"><input type="text" name="page" value="'.$page.'"><br><input type="submit" value="跳转"></form>';
echo'</div>';

echo '<div class="w h">运行日志:&nbsp&nbsp<a href="index.php?mod=all">详细>></a></div><div class="box">系统共有'.$zongs.'条任务<br>系统累计运行了'.$info['times'].'次<br>上次运行:'.$info['last'].'<br>当前时间:'.$date.'</div>';
if(function_exists('sys_getloadavg')){
$f=sys_getloadavg();
echo '<div class="w h">系统负载:</div><div class="box">';
echo"1min：{$f[0]}";
echo"|5min：{$f[1]}";
echo"|15min：{$f[2]}";
echo'</div>';
}
}
else{
showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);}



echo'<div class="copy"><a href="index.php">返回首页</a>';
include(ROOT.'includes/foot.php');
echo'</div>';
if($conf['sjyl']==1)
{$txt=file(ROOT.'includes/content/content.db');
shuffle($txt);
echo"$txt[0]";}
echo'</body></html>';
?>
