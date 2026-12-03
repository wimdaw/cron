<?php
if(!defined('IN_CRONLITE'))exit();
if(!isset($_GET['my']))$_GET['my']='';
$sc_my=(string)$_GET['my'];
$sc_titles=array(
  'add'=>'创建任务','add1'=>'创建任务','edit'=>'编辑任务','edit1'=>'编辑任务',
  'bulk'=>'批量添加任务','bulk1'=>'批量添加结果','upload'=>'从文件导入任务',
  'gn'=>'国内代理地址','gw'=>'国外代理地址','ua'=>'常用浏览器 UA','sj'=>'运行频率说明',
  'kq'=>'任务操作','zt'=>'任务操作','del'=>'删除任务'
);
$title=isset($sc_titles[$sc_my])?$sc_titles[$sc_my]:'任务管理';
include_once(TEMPLATE_ROOT."head.php");

$sysid=intval($_GET['sys']);
$jobid=isset($_GET['jobid'])?intval($_GET['jobid']):null;
$ks=isset($_REQUEST['start'])?intval($_REQUEST['start']):null;
$js=isset($_REQUEST['stop'])?intval($_REQUEST['stop']):null;
$sc_help=array('gn'=>'国内代理地址','gw'=>'国外代理地址','ua'=>'常用浏览器 UA','sj'=>'运行频率说明');
if(isset($sc_help[$sc_my])){
  app_page_header($sc_help[$sc_my],'以下内容来自系统内置资料，复制后填入任务的高级请求设置即可。','<a class="btn btn-default" href="index.php?mod=user">'.app_icon('arrow-left').' 返回任务管理</a>');
}

if($sc_my=='gn'){
echo'<div class="panel panel-info">
<div class="panel-heading w h"><h3 class="panel-title">国内代理服务器地址:</h3></div>';
echo'<div class="panel-body box">';
echo"<pre>";
include(ROOT."includes/content/gndl.php");
echo"</pre></div></div>";
}
if($sc_my=='gw'){
echo'<div class="panel panel-info">
<div class="panel-heading w h"><h3 class="panel-title">国外代理服务器地址:</h3></div>';
echo'<div class="panel-body box">';
echo"<pre>";
include(ROOT."includes/content/gwdl.php");
echo"</pre></div></div>";
} 
if($sc_my=='ua'){
echo'<div class="panel panel-info">
<div class="panel-heading w h"><h3 class="panel-title">常见浏览器UA:</h3></div>';
echo'<div class="panel-body box">';
echo"<pre>";
include(ROOT."includes/content/ua.php");
echo"</pre></div></div>";
}
if($sc_my=='sj'){
echo'<div class="panel panel-info">
<div class="panel-heading w h"><h3 class="panel-title">时间公式:</h3></div>';
echo'<div class="panel-body box">';
echo"<pre>";
include(ROOT."includes/content/sj.php");
echo"</pre></div></div>";
}


if($islogin==1){

if($ks>$js)//运行时间判断
{
showmsg('运行时间格式错误:<br><span class="text-bad">开始时间大于结束时间!</span>');
exit();
}

if(!$jobid){}else{//获取jobid任务数据
$row1=$DB->get_row("SELECT *FROM wjob_job where jobid='{$jobid}' limit 1");
if($isadmin==1)$gl=$row1['lx'];
$sysid=$row1['sysid'];
}

if ($_GET['my'] == 'kq') {//任务开启暂停
	$sds = $DB->query("update `wjob_job` set `zt` ='0' where `jobid`='{$jobid}'");
	if ($sds) {
		showmsg('开启成功!',1,'rw');
	} else {
		showmsg('开启失败!'.$DB->error(),4,'rw');
	}
}
if ($_GET['my'] == 'zt') {
	$sds = $DB->query("update `wjob_job` set `zt` ='1' where `jobid`='{$jobid}'");
	if ($sds) {
		showmsg('暂停成功!',1,'rw');
	} else {
		showmsg('暂停失败!'.$DB->error(),4,'rw');
	}
}

if($_GET['my']=='add'){//添加任务
include(TEMPLATE_ROOT."addrw.php");
}

if($_GET['my']=='add1'){//添加任务结果
$type=0; //QQ挂机与自动签到功能已移除，监控任务类型恒为 0（避免伪造 type 写入无效任务）
$mc=daddslashes($_POST['mc']);
if(!$mc)$mc='网址挂刷任务';
$url=daddslashes($_POST['url']);
$post=daddslashes($_POST['post']);
$postfields=daddslashes($_POST['postfields']);
$cookie=daddslashes($_POST['cookie']);
$usep=daddslashes($_POST['usep']);
$proxy=daddslashes($_POST['proxy']);
$referer=daddslashes($_POST['referer']);
$useragent=daddslashes($_POST['useragent']);
$start=isset($_POST['start']) ? intval($_POST['start']) : '0';
$stop=isset($_POST['stop']) ? intval($_POST['stop']) : '24';
$pl_error='';
$pl=wj_task_interval_input($sysid,$gl,$pl_error);
if($pl_error!==''){showmsg(htmlspecialchars($pl_error,ENT_QUOTES),3);exit();}

$urlp='!^https?://(.+\.)+.+!i';

if(preg_match($urlp,$url,$r))
{
if($conf['block'] && preg_match('/('.$conf['block'].')/',$url)){//关键词屏蔽
showmsg('添加任务失败！<br>错误原因:<br>网址中包含系统禁止的关键词！');
exit();
}

$rowm1=$DB->get_row("SELECT * FROM wjob_job WHERE url='{$url}' limit 1");
if($rowm1['url']==''){}else{showmsg('添加任务失败！<br>错误原因:<br>每个网址只能添加一次，此任务网址已存在于系统中!');
exit();
}

if ($usep=='1' && !preg_match('!.+:\d{2,}!i',$proxy)){
showmsg('如果你想使用代理请设置正确的代理ip及端口哦！',3);
exit; 
}

if ($post=='1' && !preg_match('!.+=.+!i',$postfields)){
showmsg('如果你想POST数据请填写格式正确的POST数据哦，例如:user=***&pass=***',3);
exit; 
}

if($pl && !preg_match('/[0-9]/',$pl)){
showmsg('运行频率只能是数字哦！',3);
exit; 
}

$servernum2=$DB->count("SELECT count(*) FROM wjob_job WHERE sysid='{$sysid}'");
if($servernum2<(isset($sysmax[$sysid])?$sysmax[$sysid]:120)){}else{showmsg('添加任务失败！<br>错误原因:<br>该系统任务数量已饱和！',3);
exit();
}

$sql18="insert into `wjob_job` (`sysid`,`mc`,`type`,`url`,`post`,`postfields`,`cookie`,`lx`,`timea`,`timeb`,`usep`,`proxy`,`referer`,`useragent`,`start`,`stop`,`pl`) values ('".$sysid."','".$mc."','".$type."','".$url."','".$post."','".$postfields."','".$cookie."','".$gl."','".$date."','".$date."','".$usep."','".$proxy."','".$referer."','".$useragent."','".$start."','".$stop."','".$pl."')";

$sds=$DB->query($sql18);

if($sds){
showmsg('任务已成功添加!',1,'addrw');
}else{
showmsg('任务添加失败!<br/>'.$DB->error(),4);
}
}
else{
showmsg('网址不合法！必须以 http:// 或 https:// 开头',3);
}}



if($_GET['my']=='bulk'){//批量添加任务
include(TEMPLATE_ROOT."addrw.php");
}

if($_GET['my']=='upload'){//从文件导入任务
include(TEMPLATE_ROOT."addrw.php");
}

if($_GET['my']=='bulk1'){//批量添加任务结果
if(isset($_FILES['file']))
{$url=file_get_contents($_FILES['file']['tmp_name']);
} else {
$mc=daddslashes($_POST['mc']);
$url=daddslashes($_POST['url']);
}
$start=isset($_POST['start']) ? intval($_POST['start']) : '0';
$stop=isset($_POST['stop']) ? intval($_POST['stop']) : '24';
$pl_error='';
$pl=wj_task_interval_input($sysid,$gl,$pl_error);
if($pl_error!==''){showmsg(htmlspecialchars($pl_error,ENT_QUOTES),3);exit();}

$url = str_replace(array("\r\n", "\r", "\n"), "[br]", $url);
$match=explode("[br]",$url);

$servernum2=$DB->count("SELECT count(*) FROM wjob_job WHERE sysid='{$sysid}'");
if($servernum2<(isset($sysmax[$sysid])?$sysmax[$sysid]:120)){}else{showmsg('添加任务失败！<br>错误原因:<br>该系统任务数量已饱和！',3);
exit();
}

app_page_header('批量添加结果','逐条显示每个网址的导入结果，可继续添加或返回任务列表。','<a class="btn btn-default" href="index.php?mod=list&sys='.intval($sysid).htmlspecialchars(isset($link)?$link:'',ENT_QUOTES).'">'.app_icon('arrow-left').' 返回任务列表</a>');
echo '<div class="box">';
if(count($match)>$conf['bulk'] && $isadmin==0){
echo '网址数量超过'.$conf['bulk'].'个了！</div>';
exit;
}

$urlp='!^https?://(.+\.)+.+!i';
foreach($match as $val)
{
if($val!=''){
if(preg_match($urlp,$val))
{

if($conf['block'] && preg_match('/('.$conf['block'].')/',$val)){//关键词屏蔽
echo $val.'<br/><span class="text-bad">网址中包含系统禁止的关键词！</span><hr/>';continue;
}

if(!$mc)$mc='批量添加的任务';
$rowm1=$DB->get_row("SELECT * FROM wjob_job WHERE url='{$val}' limit 1");
if($rowm1['url']==''){
$sql18="insert into `wjob_job` (`sysid`,`mc`,`url`,`lx`,`timea`,`timeb`,`start`,`stop`,`pl`) values ('".$sysid."','".$mc."','".daddslashes($val)."','".$gl."','".$date."','".$date."','".$start."','".$stop."','".$pl."')";

$sds=$DB->query($sql18);

if($sds)
echo $val.'<br/><span class="text-ok">已成功添加!</span><hr/>';
else
echo $val.'<br/><span class="text-bad">任务添加失败!</span><br/>'.$DB->error().'<hr/>';
}

else
echo $val.'<br/><span class="text-bad">任务添加失败!此网址已存在于系统中!</span><hr/>';
}
else
echo $val.'<br/><span class="text-bad">网址不合法！必须以 http:// 或 https:// 开头</span><hr/>';
}
}
if(isset($_FILES['file']))echo '<hr/><a href="index.php?mod=sc&my=upload&sys='.$sysid.$link.'">>>继续添加</a><br/><a href="index.php?mod=list&sys='.$sysid.$link.'"><< 返回我的任务列表</a></div>';
else echo '<hr/><a href="index.php?mod=sc&my=bulk&sys='.$sysid.$link.'">>>继续添加</a><br/><a href="index.php?mod=list&sys='.$sysid.$link.'"><< 返回我的任务列表</a></div>';
}


if($_GET['my']=='del'){//删除任务
if($row1['lx']==$gl){

$sql18="DELETE FROM wjob_job WHERE jobid='$jobid'";
$sds=$DB->query($sql18);
if($sds){
showmsg('任务删除成功!',1,'rw');
}else{
showmsg('任务删除失败!<br/>'.$DB->error(),4,'rw');
}
}
else{
showmsg('你只能删除自己的任务哦！',3,'rw');
}
}



if($_GET['my']=='edit'){//编辑任务
if($row1['lx']==$gl){
include(TEMPLATE_ROOT."addrw.php");
}
else{
showmsg('你只能编辑自己的任务哦！',3,'rw');
}
}

if($_GET['my']=='edit1'){//编辑任务结果
if($row1['lx']==$gl){
$mc=daddslashes($_POST['mc']);
if(!$mc)$mc='网址挂刷任务';
$url=daddslashes($_POST['url']);
$post=daddslashes($_POST['post']);
$postfields=daddslashes($_POST['postfields']);
$cookie=daddslashes($_POST['cookie']);
$usep=daddslashes($_POST['usep']);
$proxy=daddslashes($_POST['proxy']);
$referer=daddslashes($_POST['referer']);
$useragent=daddslashes($_POST['useragent']);
$start=isset($_POST['start']) ? intval($_POST['start']) : '0';
$stop=isset($_POST['stop']) ? intval($_POST['stop']) : '24';
$pl_error='';
$pl=wj_task_interval_input($sysid,$gl,$pl_error);
if($pl_error!==''){showmsg(htmlspecialchars($pl_error,ENT_QUOTES),3);exit();}

$urlp='!^https?://(.+\.)+.+!i';
if(preg_match($urlp,$url,$r))
{
if($conf['block'] && preg_match('/('.$conf['block'].')/',$url)){//关键词屏蔽
showmsg('添加任务失败！<br>错误原因:<br>网址中包含系统禁止的关键词！');
exit();
}

$url2=$DB->count("SELECT count(*) FROM wjob_job WHERE url='{$url}' ");
if($url2<='1'){}else{showmsg('添加任务失败！<br>错误原因:<br>每个网址只能添加一次，此任务网址已存在于系统中!');
exit();
}

if ($usep=='1' && !preg_match('!.+:\d{2,}!i',$proxy)){
showmsg('如果你想使用代理请设置正确的代理ip及端口哦！',3);
exit; 
}

if ($post=='1' && !preg_match('!.+=.+!i',$postfields)){
showmsg('如果你想POST数据请填写格式正确的POST数据哦，例如:user=***&pass=***',3);
exit; 
}

if($pl && !preg_match('/[0-9]/',$pl)){
showmsg('运行频率只能是数字哦！',3);
exit; 
}

if($isadmin==1)
$sql18="update `wjob_job` set `mc` ='$mc',`url` ='$url',`post` ='$post',`postfields` ='$postfields',`cookie` ='$cookie',`usep` ='$usep',`proxy` ='$proxy',`referer` ='$referer',`useragent` ='$useragent',`start`='$start',`stop`='$stop',`pl`='$pl' where `jobid`='$jobid'";
else
$sql18="update `wjob_job` set `mc` ='$mc',`url` ='$url',`post` ='$post',`postfields` ='$postfields',`cookie` ='$cookie',`usep` ='$usep',`proxy` ='$proxy',`referer` ='$referer',`useragent` ='$useragent',`start`='$start',`stop`='$stop',`pl`='$pl',`timea`='$date' where `jobid`='$jobid'";
$sds=$DB->query($sql18);
if($sds){
	showmsg('任务已成功修改!',1,'addrw');
}else{
	showmsg('任务修改失败!<br/>'.$DB->error());
}
}
else{
showmsg('网址不合法！必须以 http:// 或 https:// 开头');
}
}
else{
showmsg('你只能编辑自己的任务哦！');
}
}



}

else{
showmsg('你还没登录哦，请先<a href="index.php?mod=login">登录</a>！',2);
}


echo'<div class="copy">';
echo date("Y年m月d日 H:i:s");
include(ROOT.'includes/foot.php');
echo'</div></div></div></div></body></html>';
?>