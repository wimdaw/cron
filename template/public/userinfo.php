<?php
/*
 * 用户资料
 */
if(!defined('IN_CRONLITE'))exit();
$title="个人资料";
include_once(TEMPLATE_ROOT."head.php");

if($islogin==1){
	$email_ok=!empty($row['email']);
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow">Account Profile</div>
    <h1>个人资料</h1>
    <p class="page-sub">查看账号信息与安全状态，管理告警邮箱和登录密码。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=index"><?php echo app_icon('dashboard');?> 返回控制台</a>
    <a class="btn btn-primary" href="index.php?mod=set&my=mail"><?php echo app_icon('mail');?> 修改告警邮箱</a>
  </div>
</div>

<div class="profile-layout">
  <section class="profile-card">
    <div class="profile-hero">
      <?php echo app_avatar($row['user'],'lg');?>
      <div>
        <h2><?php echo htmlspecialchars($row['user'],ENT_QUOTES);?> <span class="badge badge-brand"><?php echo usergroup();?></span></h2>
        <p>UID #<?php echo intval($row['userid']);?> · 注册于 <?php echo htmlspecialchars($row['date'],ENT_QUOTES);?></p>
      </div>
    </div>
    <div class="detail-list">
      <div class="detail-item"><div class="detail-label">用户 ID</div><div class="detail-value">#<?php echo intval($row['userid']);?></div></div>
      <div class="detail-item"><div class="detail-label">用户组</div><div class="detail-value"><?php echo usergroup();?></div></div>
      <div class="detail-item"><div class="detail-label">注册日期</div><div class="detail-value"><?php echo htmlspecialchars($row['date'],ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">最后登录</div><div class="detail-value"><?php echo htmlspecialchars(isset($row['last'])?$row['last']:'-',ENT_QUOTES);?></div></div>
      <div class="detail-item"><div class="detail-label">告警邮箱</div><div class="detail-value"><?php echo $email_ok?htmlspecialchars($row['email'],ENT_QUOTES):'<span class="text-bad">未绑定</span>';?> <?php if($email_ok){?><span class="badge badge-ok">已绑定</span><?php }?> <?php if(!empty($row['email_verified'])){?><span class="badge badge-ok">已验证</span><?php }?></div></div>
      <div class="detail-item"><div class="detail-label">监控任务</div><div class="detail-value"><?php echo intval($row['num']);?> 条</div></div>
    </div>
    <div class="account-actions">
      <a class="btn btn-primary" href="index.php?mod=set&my=mail"><?php echo app_icon('mail');?> 修改告警邮箱</a>
      <a class="btn btn-default" href="index.php?mod=set&my=mm"><?php echo app_icon('lock');?> 修改密码</a>
      <a class="btn btn-default" href="index.php?mod=user"><?php echo app_icon('activity');?> 任务管理</a>
    </div>
  </section>

  <aside style="display:flex;flex-direction:column;gap:16px;">
    <section class="panel panel-compact" style="margin:0;">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('shield');?> 账号安全</h3></div>
      <div class="panel-body">
        <div class="kv-list">
          <div class="kv-row"><span class="kv-key">登录状态</span><span class="kv-val"><span class="st st-ok">已登录</span></span></div>
          <div class="kv-row"><span class="kv-key">密码存储</span><span class="kv-val">哈希加密</span></div>
          <div class="kv-row"><span class="kv-key">告警邮箱</span><span class="kv-val"><?php echo $email_ok?'<span class="text-ok">已绑定</span>':'<span class="text-bad">未绑定</span>';?></span></div>
        </div>
      </div>
    </section>
    <section class="panel panel-compact" style="margin:0;">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('info');?> 小提示</h3></div>
      <div class="panel-body">
        <p style="margin:0;color:var(--ink-3);font-size:11.5px;line-height:1.8;">绑定常用邮箱后，任务异常与恢复通知才能送达。邮箱同时用于找回密码。</p>
        <?php if(!$email_ok){?><a class="btn btn-primary btn-block btn-sm" href="index.php?mod=set&my=mail" style="margin-top:13px;">立即绑定邮箱</a><?php }?>
      </div>
    </section>
  </aside>
</div>
<?php
}else{
	showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>