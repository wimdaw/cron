<?php
/*
 * 后台清空数据
 */
if(!defined('IN_CRONLITE'))exit();
$title="清空与维护";
include_once(TEMPLATE_ROOT."head.php");

$my=isset($_POST['my'])?$_POST['my']:wj_get('my');
if($theme=='default')echo '<div class="col-md-9" role="main">';

if ($isadmin==1)
{
app_page_header('清空与维护','以下操作均不可恢复，请确认影响范围后谨慎执行。','<a class="btn btn-default" href="index.php?mod=admin">'.app_icon('arrow-left').' 返回后台</a>');
if($my == 'sysall'){
echo '<div class="w h"><h3>清空系统所有数据</h3></div><div class="box">';
echo '<span class="text-bad">警告：此项操作将清空本站所有用户数据和任务数据，且不可恢复！</span><br><br>
如果你确定要继续执行清空操作，请在下方输入“ok”并点击确定：<form action="index.php" method="GET"><input type="hidden" name="mod" value="admin-clear"><input type="hidden" name="my" value="sysall_ok">
<input type="text" class="form-control" name="key" value="" maxlength="10"><br/><input type="submit" class="btn btn-primary btn-block"
value="确定清空！"></form>';
echo '</div>';
}

elseif($my == 'sysall_ok' && wj_get('key')=='ok'){
$DB->query("TRUNCATE TABLE `wjob_user`");
$DB->query("TRUNCATE TABLE `wjob_job`");
$DB->query("insert into `wjob_user` (`pass`,`user`,`date`,`last`) values (?,?,?,?)",array($row['pass'],$row['user'],$date,$date));
echo '<div class="box"><span class="text-ok">已清空系统所有数据！</span><br/></div>';
}

elseif($my == 'jobs'){
echo '<div class="w h"><h3>清空全部监控任务</h3></div><div class="box">';
echo '<span class="text-bad">警告：此项操作将清空本站全部监控任务，且不可恢复！</span><br><br>
如果你确定要继续执行清空操作，请在下方输入“ok”并点击确定：<form action="index.php" method="GET"><input type="hidden" name="mod" value="admin-clear"><input type="hidden" name="my" value="jobs_ok">
<input type="text" class="form-control" name="key" value="" maxlength="10"><br/><input type="submit" class="btn btn-primary btn-block"
value="确定清空！"></form>';
echo '</div>';
}

elseif($my == 'jobs_ok' && wj_get('key')=='ok'){
if($DB->query("TRUNCATE TABLE `wjob_job`"))
echo '<div class="box"><span class="text-ok">已清空全部监控任务！</span></div>';
else echo '<div class="box"><span class="text-bad">清空失败！</span>'.$DB->error().'</div>';
}

elseif($my == 'users'){
echo '<div class="w h"><h3>清空无任务用户</h3></div><div class="box">';
echo '<span class="text-bad">警告：此项操作将清空本站没有任何监控任务的用户，且不可恢复！</span><br><br>
如果你确定要继续执行清空操作，请在下方输入“ok”并点击确定：<form action="index.php" method="GET"><input type="hidden" name="mod" value="admin-clear"><input type="hidden" name="my" value="users_ok">
<input type="text" class="form-control" name="key" value="" maxlength="10"><br/><input type="submit" class="btn btn-primary btn-block"
value="确定清空！"></form>';
echo '</div>';
}

elseif($my == 'users_ok' && wj_get('key')=='ok'){
if($DB->query("DELETE FROM wjob_user WHERE num='0' and userid!='1'"))
echo '<div class="box"><span class="text-ok">已清空无任务用户！</span></div>';
else echo '<div class="box"><span class="text-bad">清空失败！</span>'.$DB->error().'</div>';
}

elseif($my == 'qlrw'){
$kw_h=htmlspecialchars(wj_get('kw'),ENT_QUOTES);
echo '<div class="w h"><h3>删除指定任务</h3></div><div class="box">';
echo'您确认要删除所有包含'.$kw_h.'的任务吗？清空后无法恢复！<br><a href="index.php?mod=admin-clear&my=qlrw_ok&kw='.urlencode(wj_get('kw')).'">确认</a> | <a href="javascript:history.back();">返回</a>';
echo '</div>';
}

elseif($my == 'qlrw_ok'){
$kw=trim(wj_get('kw'));
$kw_h=htmlspecialchars($kw,ENT_QUOTES);
$like='%'.$kw.'%';
if($DB->query("delete from `wjob_job` where `url` LIKE ?",array($like)))
echo '<div class="box"><span class="text-ok">已删除所有包含'.$kw_h.'的任务！</span></div>';
else echo '<div class="box"><span class="text-bad">删除失败！</span>'.$DB->error().'</div>';
}

}
else
{
showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
}
echo'<div class="copy">';
echo date("Y年m月d日 H:i:s");
echo'<br>';
echo'<a href="index.php?mod=admin">返回后台管理</a>-<a href="index.php">返回首页</a>';
include(ROOT.'includes/foot.php');
echo'</div></div></div></div></body></html>';
?>
