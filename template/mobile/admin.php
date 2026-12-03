<?php
 /*
　*　后台管理文件
*/
if(!defined('IN_CRONLITE'))exit();

if(isset($_GET['type'])){
	if($_GET['type']=='user')
		exit('<script>window.location.href="index.php?mod=admin-user&kw='.$_GET['kw'].'";</script>');
	elseif($_GET['type']=='job')
		exit('<script>window.location.href="index.php?mod=admin-job&kw='.$_GET['kw'].'";</script>');
}

$title="后台管理";
include_once(TEMPLATE_ROOT."head.php");
if($conf['css']!='2')
{
echo'<div class="w h Header">
<img src="images/logo.png"><br>'.$conf['sitename'].'</div>';}

if ($isadmin==1)
{
$ntime=date("G"); //取得现在的时间
if($ntime>=0 and $ntime<4){echo'<div class="w nav"><em>午夜好！</em>';}
if($ntime>=4 and $ntime<11){echo'<div class="w nav"><em>早上好！</em>';}
if($ntime>=11 and $ntime<14){echo'<div class="w nav"><em>中午好！</em>';}
if($ntime>=14 and $ntime<18){echo'<div class="w nav"><em>下午好！</em>';}
if($ntime>=18 and $ntime<24){echo'<div class="w nav"><em>晚上好！</em>';}
echo'<em>管理员</em></div>';
echo '<div class="w h">后台管理</div><div class="box">';
echo '<label>搜索：</label><br/><form action="index.php" medhod="get"><input type="hidden" name="mod" value="admin"><input type="text" name="kw" value="" placeholder= "输入搜索内容"><br/>
<label class="radio-inline"><input type="radio" name="type" value="user" checked="checked"/>用户</label>&nbsp;<label class="radio-inline"><input type="radio" name="type" value="job"/>任务</label><br/>
<input type="submit" value="搜索管理"></form>';
echo '</div>';
echo '<div class="w h">基本操作</div><div class="box">';
echo '<a style="color:green" href="index.php?mod=admin-job">任务数据管理</a>';
echo '<br>【';
for($i=1;$i<=$conf['sysnum'];$i++){
echo '<a href="index.php?mod=admin-job&sys='.$i.'">系统'.$sysname[$i].'</a>'.($i<$conf['sysnum']?'|':'');
}
echo '】<hr>';

echo '</div><div class="w h">系统设置</div><div class="box">';
echo '●<a href="index.php?mod=admin-set&my=set_config">网站信息配置</a><br>
●<a href="index.php?mod=admin-set&my=set_sys">系统管理（添加/编辑/删除）</a><br>

●<a href="index.php?mod=admin-set&my=set_rw">任务运行配置</a><br>
●<a href="index.php?mod=admin-set&my=help">任务监控说明</a><br>

●<a href="index.php?mod=admin-set&my=set_gg">广告与公告配置</a></div>';

echo '</div><div class="w h">外观设置</div><div class="box">';
echo '●<a href="index.php?mod=admin-set&my=set_css">系统外观说明</a><br>
●<a href="index.php?mod=admin-set&my=logo">更改系统LOGO</a><br>
●<a href="index.php?mod=admin-set&my=bj">更改背景图片</a></div>';

echo '<div class="w h">清空相关</div><div class="box">';
echo '


●<a href="index.php?mod=admin-clear&my=users">清空无挂机用户</a><br>
●<a href="index.php?mod=admin-clear&my=jobs">清空全部挂机任务</a><br>
●<a href="index.php?mod=admin-clear&my=sysall">清空全站所有数据</a></div>';



echo '<div class="w h">运行日志:&nbsp&nbsp<a href="index.php?mod=all">详细>></a></div><div class="box">系统共有'.$zongs.'条任务<br>系统累计运行了'.$info['times'].'次<br>上次运行:'.$info['last'].'<br>当前时间:'.$date.'</div>';
if(function_exists("sys_getloadavg")){
echo'<div class="w h">系统负载:</div>';
$f=sys_getloadavg();
echo'<div class="box">';
echo"1min:{$f[0]}";
echo"|5min:{$f[1]}";
echo"|15min:{$f[2]}";
echo'</div>';}
echo'<div class="w h">数据统计:</div>';
echo'<div class="box">';
echo'系统共有'.$users.'个用户<br/>';
include(ROOT."includes/content/tongji.php");
echo'</div>';
}
else
{
showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
}
echo'<div class="copy">';
echo date("Y年m月d日 H:i:s");
echo'<br>';
echo'<a href="index.php">返回首页</a>-<a href="index.php?mod=help">功能介绍</a>';
include(ROOT.'includes/foot.php');
echo'</div>';
if($conf['sjyl']==1)
{$txt=file(ROOT.'includes/content/content.db');
shuffle($txt);
echo"$txt[0]";}
echo'</body></html>';
?>