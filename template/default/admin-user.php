<?php
if(!defined('IN_CRONLITE'))exit();
$title="用户与组";
include_once(TEMPLATE_ROOT."head.php");

$my=isset($_POST['my'])?$_POST['my']:(isset($_GET['my'])?$_GET['my']:null);

if($isadmin!=1){
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

if($my===null){
	if(isset($_GET['kw'])) {
		$kw=daddslashes(trim($_GET['kw']));
		$sql=" `user` LIKE '%{$kw}%'";
		$link='&kw='.urlencode($kw);
		$kw_txt=htmlspecialchars($kw,ENT_QUOTES);
	}else{
		$kw='';
		$sql=' 1';
		$link='';
		$kw_txt='';
	}
	$numrows=$DB->count("SELECT count(*) FROM wjob_user WHERE".$sql);
	$pagesize=max(1,intval($conf['pagesize']));
	$pages=max(1,ceil($numrows/$pagesize));
	$page=isset($_GET['page'])?max(1,intval($_GET['page'])):1;
	if($page>$pages)$page=$pages;
	$offset=$pagesize*($page-1);
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=admin" style="color:var(--ink-3);">后台管理</a> / 用户与权限</div>
    <h1>用户与组</h1>
    <p class="page-sub">共 <?php echo $numrows;?> 位<?php echo $kw_txt!==''?'包含 “'.$kw_txt.'” 的':'';?>用户。可查看资料、调整用户组、清空任务或删除账号。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=admin-upuser"><?php echo app_icon('refresh');?> 刷新任务数</a>
    <a class="btn btn-primary" href="index.php?mod=reg"><?php echo app_icon('plus');?> 添加用户</a>
  </div>
</div>
<?php admin_user_tabs('users');?>

<div class="toolbar">
  <form class="toolbar-search" action="index.php" method="get" style="display:flex;gap:8px;max-width:420px;width:100%;">
    <input type="hidden" name="mod" value="admin-user">
    <div style="position:relative;flex:1;">
      <?php echo app_icon('search');?>
      <input type="text" class="form-control" name="kw" value="<?php echo $kw_txt;?>" placeholder="搜索用户名…" style="padding-left:35px;">
    </div>
    <button class="btn btn-default" type="submit">搜索</button>
    <?php if($kw_txt!==''){?><a class="btn btn-ghost" href="index.php?mod=admin-user">重置</a><?php }?>
  </form>
  <div class="toolbar-spacer"></div>
  <span style="color:var(--ink-3);font-size:11px;">第 <?php echo $page;?> / <?php echo $pages;?> 页</span>
</div>

<?php
$rs=$DB->query("SELECT * FROM wjob_user WHERE{$sql} ORDER BY userid DESC LIMIT $offset,$pagesize");
$rows=array();
while($r=$DB->fetch($rs))$rows[]=$r;
if(count($rows)>0){
?>
<div class="data-table">
  <div class="data-head admin-user-row">
    <span>UID</span><span>用户</span><span>注册 / 登录</span><span>任务</span><span style="text-align:right;">操作</span>
  </div>
  <?php foreach($rows as $myrow){
    $is_admin=(isset($conf['adminid'])&&$conf['adminid']==$myrow['userid']);
  ?>
  <div class="data-row admin-user-row">
    <div class="data-col"><span class="data-col-label">UID</span><strong style="color:var(--ink);font-variant-numeric:tabular-nums;">#<?php echo intval($myrow['userid']);?></strong></div>
    <div class="data-row-main">
      <div class="data-title" style="gap:10px;"><?php echo app_avatar($myrow['user'],'sm');?><span><?php echo htmlspecialchars($myrow['user'],ENT_QUOTES);?></span>
        <?php if($is_admin){?><span class="badge badge-brand">管理员</span><?php }else{?><span class="badge"><?php echo htmlspecialchars(wj_group_name($myrow['groupid']),ENT_QUOTES);?></span><?php }?>
      </div>
      <div class="data-url" style="margin-top:3px;"><?php echo app_icon('mail');?><span><?php echo htmlspecialchars(!empty($myrow['email'])?$myrow['email']:'未绑定邮箱',ENT_QUOTES);?></span></div>
    </div>
    <div class="data-col"><span class="data-col-label">注册 / 登录</span>注册于 <?php echo htmlspecialchars($myrow['date'],ENT_QUOTES);?><div class="cell-sub">最后登录 <?php echo htmlspecialchars($myrow['last'],ENT_QUOTES);?></div></div>
    <div class="data-col"><span class="data-col-label">任务</span><strong style="color:var(--ink);"><?php echo intval($myrow['num']);?></strong> 条</div>
    <div class="data-actions">
      <a class="btn btn-default btn-sm" href="index.php?mod=admin-user&my=user&uid=<?php echo intval($myrow['userid']);?>"><?php echo app_icon('user');?> 资料</a>
      <a class="btn btn-text btn-sm" href="index.php?mod=user&user=<?php echo urlencode($myrow['user']);?>"><?php echo app_icon('activity');?> 任务</a>
      <a class="btn btn-text btn-sm danger" href="index.php?mod=admin-user&my=del&uid=<?php echo intval($myrow['userid']);?>" onclick="return confirm('确定删除该用户及其全部任务吗？');"><?php echo app_icon('trash');?> 删除</a>
    </div>
  </div>
  <?php }?>
</div>
<?php
	app_pagination($page,$pages,'index.php?mod=admin-user',$link);
}else{
?>
<section class="panel"><div class="panel-body"><div class="empty-state"><div class="empty-icon"><?php echo app_icon('users');?></div><p>没有找到符合条件的用户</p><a class="btn btn-default" href="index.php?mod=admin-user">清除筛选</a></div></div></section>
<?php }?>

<?php
}
elseif($my=='user'){
	$userid=intval($_GET['uid']);
	$urow=$DB->get_row("SELECT * FROM wjob_user WHERE userid='$userid' LIMIT 1");
	if(!is_array($urow))$urow=array('userid'=>$userid,'user'=>'-','email'=>'-','date'=>'-','last'=>'-','zcip'=>'-','dlip'=>'-','num'=>0);
	$is_admin=(isset($conf['adminid'])&&$conf['adminid']==$urow['userid']);
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=admin-user" style="color:var(--ink-3);">用户管理</a> / 资料</div>
    <h1>用户资料</h1>
    <p class="page-sub">查看该用户的账号信息、登录 IP 与任务数量。</p>
  </div>
  <div class="page-actions"><a class="btn btn-default" href="index.php?mod=admin-user"><?php echo app_icon('arrow-left');?> 返回用户列表</a></div>
</div>
<div class="profile-layout">
  <section class="profile-card">
    <div class="profile-hero">
      <?php echo app_avatar($urow['user'],'lg');?>
      <div><h2><?php echo htmlspecialchars($urow['user'],ENT_QUOTES);?> <?php echo $is_admin?'<span class="badge badge-brand">管理员</span>':'<span class="badge">'.htmlspecialchars(wj_group_name($urow['groupid']),ENT_QUOTES).'</span>';?></h2><p>UID #<?php echo intval($urow['userid']);?> · <?php echo htmlspecialchars($urow['email'],ENT_QUOTES);?></p></div>
    </div>
    <div class="detail-list">
      <div class="detail-item"><div class="detail-label">注册日期</div><div class="detail-value"><?php echo htmlspecialchars($urow['date'],ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">最后登录</div><div class="detail-value"><?php echo htmlspecialchars($urow['last'],ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">注册 IP</div><div class="detail-value"><?php echo htmlspecialchars($urow['zcip'],ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">登录 IP</div><div class="detail-value"><?php echo htmlspecialchars($urow['dlip'],ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">任务数量</div><div class="detail-value"><?php echo intval($urow['num']);?> 条</div></div>
      <div class="detail-item"><div class="detail-label">告警邮箱</div><div class="detail-value"><?php echo htmlspecialchars(!empty($urow['email'])?$urow['email']:'未绑定',ENT_QUOTES);?> <?php echo !empty($urow['email_verified'])?'<span class="badge badge-ok">已验证</span>':'<span class="badge badge-warn">未验证</span>';?></div></div>
      <div class="detail-item"><div class="detail-label">用户组</div><div class="detail-value"><?php echo htmlspecialchars(wj_group_name($urow['groupid']),ENT_QUOTES);?> · 最快 <?php echo wj_format_interval(wj_group_min_interval($urow['groupid']));?></div></div>
      <div class="detail-item"><div class="detail-label">邮箱验证</div><div class="detail-value"><?php echo !empty($urow['email_verified'])?'<span class="text-ok">已验证</span>':'<span class="text-bad">未验证</span>';?></div></div>
    </div>
    <div class="account-actions">
      <a class="btn btn-primary" href="index.php?mod=user&user=<?php echo urlencode($urow['user']);?>"><?php echo app_icon('activity');?> 管理任务</a>
      <a class="btn btn-default" href="index.php?mod=admin-user&my=qk&uid=<?php echo intval($urow['userid']);?>"><?php echo app_icon('trash');?> 清空任务</a>
      <a class="btn btn-danger" href="index.php?mod=admin-user&my=del&uid=<?php echo intval($urow['userid']);?>" onclick="return confirm('确定删除该用户及其全部任务吗？');">删除用户</a>
    </div>
  </section>
  <aside style="display:flex;flex-direction:column;gap:16px;">
    <section class="panel panel-compact" style="margin:0;">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('users');?> 用户组与验证</h3></div>
      <div class="panel-body">
        <form action="index.php?mod=admin-user" method="post" style="margin-bottom:12px;">
          <input type="hidden" name="my" value="setgroup"><input type="hidden" name="uid" value="<?php echo intval($urow['userid']);?>">
          <label style="font-size:12px;font-weight:600;margin-bottom:6px;display:block;">用户组</label>
          <div style="display:flex;gap:7px;">
            <select class="form-control" name="groupid">
              <?php $grs=$DB->query("SELECT * FROM wjob_group ORDER BY groupid ASC"); while($gr=$DB->fetch($grs)){?>
              <option value="<?php echo intval($gr['groupid']);?>" <?php echo intval($urow['groupid'])===intval($gr['groupid'])?'selected':'';?>><?php echo htmlspecialchars($gr['name'],ENT_QUOTES);?>（<?php echo wj_format_interval($gr['min_interval']);?>）</option>
              <?php }?>
            </select>
            <button class="btn btn-default btn-sm" type="submit">保存</button>
          </div>
        </form>
        <?php if(empty($urow['email_verified']) && !empty($urow['email'])){?>
        <a class="btn btn-success btn-block btn-sm" href="index.php?mod=admin-user&my=verifyemail&uid=<?php echo intval($urow['userid']);?>"><?php echo app_icon('check');?> 手动标记邮箱已验证</a>
        <?php }?>
      </div>
    </section>
    <section class="panel panel-compact" style="margin:0;">
    <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('shield');?> 操作提示</h3></div>
    <div class="panel-body">
      <ol class="notice-list">
        <li>删除用户会同时删除其全部监控任务，且不可恢复。</li>
        <li>「清空任务」仅删除任务，保留账号。</li>
        <li>管理员账号不建议删除。</li>
      </ol>
      <a class="btn btn-default btn-block btn-sm" href="index.php?mod=admin-user" style="margin-top:13px;">返回用户列表</a>
    </div>
    </section>
  </aside>
</div>
<?php
}
elseif($my=='setgroup'){
	$userid=intval(isset($_POST['uid'])?$_POST['uid']:0);
	$gid=intval(isset($_POST['groupid'])?$_POST['groupid']:0);
	$g=$DB->get_row("SELECT * FROM wjob_group WHERE groupid=? LIMIT 1",array($gid));
	if(!is_array($g))showmsg('用户组不存在。',4);
	else{
		$ok=$DB->query("UPDATE wjob_user SET groupid=? WHERE userid=?",array($gid,$userid));
		showmsg($ok?'用户组已更新。':'保存失败。',$ok?1:4);
	}
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-user&my=user&uid='.$userid.'">返回用户资料</a></div>';
}
elseif($my=='verifyemail'){
	$userid=intval($_GET['uid']);
	$ok=$DB->query("UPDATE wjob_user SET email_verified=1,email_token=NULL,email_expire=0 WHERE userid=?",array($userid));
	showmsg($ok?'已手动标记邮箱为已验证。':'操作失败。',$ok?1:4);
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-user&my=user&uid='.$userid.'">返回用户资料</a></div>';
}
elseif($my=='del'){
	$userid=intval($_GET['uid']);
	if($userid==1)exit('你不能删除管理员！');
?>
<div class="message-card msg-danger">
  <div class="message-icon"><?php echo app_icon('trash');?></div>
  <h2>删除用户</h2>
  <div class="message-body">该操作将删除该用户及其全部监控任务，且不可恢复。</div>
  <div class="message-actions"><a class="btn btn-danger" href="index.php?mod=admin-user&my=del_ok&uid=<?php echo $userid;?>">确认删除</a><a class="btn btn-default" href="index.php?mod=admin-user">取消</a></div>
</div>
<?php
}
elseif($my=='del_ok'){
	$userid=intval($_GET['uid']);
	if($userid==1)exit('你不能删除管理员！');
	$row2=$DB->get_row("SELECT * FROM wjob_user WHERE userid='$userid' LIMIT 1");
	$sql=$DB->query("DELETE FROM wjob_user WHERE user='{$row2['user']}'");
	$DB->query("DELETE FROM wjob_job WHERE lx='{$row2['user']}'");
	showmsg($sql?'用户及其任务已删除。':'删除失败。',$sql?1:4);
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-user">返回用户列表</a></div>';
}
elseif($my=='qk'){
	$userid=intval($_GET['uid']);
	$urow=$DB->get_row("SELECT * FROM wjob_user WHERE userid='$userid' LIMIT 1");
?>
<div class="message-card msg-warning">
  <div class="message-icon"><?php echo app_icon('trash');?></div>
  <h2>清空该用户全部任务</h2>
  <div class="message-body">用户 UID <?php echo $userid;?>（<?php echo htmlspecialchars(isset($urow['user'])?$urow['user']:'-',ENT_QUOTES);?>）的任务将被全部删除，且不可恢复。</div>
  <div class="message-actions"><a class="btn btn-danger" href="index.php?mod=admin-user&my=qk2&uid=<?php echo $userid;?>">确认清空</a><a class="btn btn-default" href="index.php?mod=admin-user">取消</a></div>
</div>
<?php
}
elseif($my=='qk2'){
	$userid=intval($_GET['uid']);
	$row2=$DB->get_row("SELECT * FROM wjob_user WHERE userid='$userid' LIMIT 1");
	$ok=$DB->query("DELETE FROM wjob_job WHERE lx='{$row2['user']}'");
	if($ok)$DB->query("UPDATE wjob_user SET num='0' WHERE user=?",array($row2['user']));
	showmsg($ok?'该用户的任务已清空。':'清空失败。',$ok?1:4);
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-user">返回用户列表</a></div>';
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>