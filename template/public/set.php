<?php
/*
 * 用户设置：清空任务 / 修改密码 / 绑定告警邮箱
 */
if(!defined('IN_CRONLITE'))exit();
$my=wj_get('my');
$set_titles=array('mm'=>'修改密码','mm2'=>'修改密码','mail'=>'告警接收邮箱','mail2'=>'告警接收邮箱','mailtest'=>'发送测试邮件','qk'=>'清空任务','qk2'=>'清空任务');
$title=isset($set_titles[$my])?$set_titles[$my]:'账号设置';
include_once(TEMPLATE_ROOT."head.php");

if($islogin!=1){
	showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

$email_ok=!empty($row['email']);
$page_title='账号设置';
$page_sub='管理登录密码、告警邮箱与任务数据。';
if($my=='mm'||$my=='mm2'){$page_title='修改密码';$page_sub='设置一个新的登录密码。';}
if($my=='mail'||$my=='mail2'||$my=='mailtest'){$page_title='告警接收邮箱';$page_sub='任务异常与恢复通知会发送到该邮箱。';}
if($my=='qk'||$my=='qk2'){$page_title='清空任务';$page_sub='清空指定系统下的全部监控任务。';}
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow">Account Settings</div>
    <h1><?php echo $page_title;?></h1>
    <p class="page-sub"><?php echo $page_sub;?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=userinfo"><?php echo app_icon('user');?> 个人资料</a>
    <a class="btn btn-default" href="index.php?mod=index"><?php echo app_icon('dashboard');?> 返回控制台</a>
  </div>
</div>

<?php if($my=='qk'){ //清空任务确认
	$sysid=intval(wj_get('sys'));
	$sysname_txt=isset($sysname[$sysid])?$sysname[$sysid]:$sysid;
?>
<div class="message-card msg-warning">
  <div class="message-icon"><?php echo app_icon('trash');?></div>
  <h2>清空系统 <?php echo htmlspecialchars($sysname_txt,ENT_QUOTES);?> 的全部任务</h2>
  <div class="message-body">该操作会删除此系统下你创建的全部监控任务，且不可恢复。请确认后继续。</div>
  <div class="message-actions"><a class="btn btn-danger" href="index.php?mod=set&my=qk2&sys=<?php echo $sysid.$link;?>">确认清空</a><a class="btn btn-default" href="index.php?mod=list&sys=<?php echo $sysid.$link;?>">取消</a></div>
</div>
<?php
}
elseif($my=='qk2'){ //清空结果
	$sysid=intval(wj_get('sys'));
	$ok=$DB->query("DELETE FROM wjob_job WHERE lx=? and sysid=?",array($gl,$sysid))===true;
	if($ok){
		showmsg('任务已清空，正在返回任务列表…',1);
		echo '<meta http-equiv="refresh" content="2;url=index.php?mod=list&sys='.$sysid.$link.'">';
	}else{
		showmsg('清空失败，请稍后重试。',4);
	}
}
elseif($my=='mm'){ //修改密码表单
?>
<div class="form-card narrow">
  <form action="index.php" method="get">
    <input type="hidden" name="my" value="mm2"><input type="hidden" name="mod" value="set">
    <div class="form-section">
      <h2 class="form-section-title"><?php echo app_icon('lock');?> 设置新密码</h2>
      <div class="form-group"><label for="old-pass">当前密码</label><div class="input-icon"><?php echo app_icon('key');?><input type="password" class="form-control" id="old-pass" name="m" autocomplete="current-password" placeholder="输入当前登录密码" required></div></div>
      <div class="form-group"><label for="new-pass">新密码</label><div class="input-icon"><?php echo app_icon('lock');?><input type="password" class="form-control" id="new-pass" name="mm" autocomplete="new-password" placeholder="输入新密码" required><button class="input-action" type="button" data-password-toggle data-target="new-pass" aria-label="显示密码"><?php echo app_icon('eye');?></button></div></div>
      <div class="form-group"><label for="new-pass2">确认新密码</label><div class="input-icon"><?php echo app_icon('shield');?><input type="password" class="form-control" id="new-pass2" name="mm2" autocomplete="new-password" placeholder="再次输入新密码" required></div></div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?php echo app_icon('check');?> 确认修改</button><a class="btn btn-ghost" href="index.php?mod=set">取消</a></div>
  </form>
</div>
<?php
}
elseif($my=='mm2'){ //修改密码处理
	$m=(string)wj_get('m');
	$mm=(string)wj_get('mm');
	$mm2=(string)wj_get('mm2');
	if($mm!==$mm2){showmsg('两次输入的新密码不一致。',4);}
	elseif($mm==''||$mm2==''){showmsg('新密码不能为空。',4);}
	elseif(($pwd_err=wj_password_check($mm))!==''){showmsg(htmlspecialchars($pwd_err,ENT_QUOTES).'。',4);}
	elseif(!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$mm)){showmsg('密码只能包含英文、数字与汉字。',4);}
	elseif(wj_password_verify($m,$row['pass'])){
		$newhash=wj_password_hash($mm);
		$sds=$DB->query("UPDATE `wjob_user` SET `pass`=? WHERE `user`=?",array($newhash,$gl));
		if($sds){
			showmsg('密码修改成功，请使用新密码<a href="index.php?mod=login">重新登录</a>。',1);
		}else{
			showmsg('密码修改失败，请稍后重试。',4);
		}
	}else{
		showmsg('当前密码不正确，修改失败。',4);
	}
}
elseif($my=='mail'){ //修改邮箱表单
?>
<div class="form-card narrow">
  <form action="index.php" method="get">
    <input type="hidden" name="my" value="mail2"><input type="hidden" name="mod" value="set">
    <div class="form-section">
      <h2 class="form-section-title"><?php echo app_icon('mail');?> 告警接收邮箱</h2>
      <div class="form-group">
        <label for="alert-email">邮箱地址</label>
        <div class="input-icon"><?php echo app_icon('mail');?><input type="email" class="form-control" id="alert-email" name="email" value="<?php echo htmlspecialchars(isset($row['email'])?$row['email']:'',ENT_QUOTES);?>" placeholder="name@example.com"></div>
        <span class="form-hint">任务连续失败或恢复时，系统会向此邮箱发送通知。留空并提交可关闭本账号的邮件通知。</span>
      </div>
      <div class="alert alert-info">尚未配置发信服务？请联系管理员在后台完成 SMTP 设置。<?php if($email_ok){?><a href="index.php?mod=set&my=mailtest">发送测试邮件</a><?php }?></div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?php echo app_icon('check');?> 保存邮箱</button><a class="btn btn-ghost" href="index.php?mod=set">取消</a></div>
  </form>
</div>
<?php
}
elseif($my=='mailtest'){
	if(!empty($row['email'])){
		$result=send_mail($row['email'],'邮件发送测试。','这是一封测试邮件！<br/><br/>来自：'.htmlspecialchars($siteurl,ENT_QUOTES),'test');
		if($result===true)showmsg('测试邮件已发送到 '.htmlspecialchars($row['email'],ENT_QUOTES).'，请检查收件箱。',1);
		else showmsg('邮件发送失败：'.htmlspecialchars((string)$result,ENT_QUOTES),3);
	}else{
		showmsg('你还没有设置告警邮箱。',3);
	}
}
elseif($my=='mail2'){
	$email=trim(wj_get('email'));
	if($email!==''&&!preg_match('/^[A-z0-9._-]+@[A-z0-9._-]+\.[A-z0-9._-]+$/',$email)){
		showmsg('邮箱格式不正确。',4);
	}else{
		$old_email=isset($row['email'])?$row['email']:'';
		if($email===$old_email){
			showmsg('告警邮箱未发生变化。',2);
		}else{
			$sds=$DB->query("UPDATE `wjob_user` SET `email`=?,`email_verified`=0,`email_token`=NULL,`email_expire`=0 WHERE `user`=?",array($email,$gl));
			if(!$sds){showmsg('修改失败，请稍后重试。',4);}
			elseif($email===''){
				showmsg('告警邮箱已清空，本账号将不再接收监控邮件。',1);
			}else{
				$r=wj_send_verification($gl,$email);
				if($r===true)showmsg('邮箱已更新，验证邮件已发送到 '.htmlspecialchars($email,ENT_QUOTES).'，请完成验证。',1);
				else showmsg('邮箱已更新，但验证邮件发送失败：'.htmlspecialchars((string)$r,ENT_QUOTES).'<br/><a href="index.php?mod=verify&user='.urlencode($gl).'">重新发送</a>',3);
			}
		}
	}
}
else{ //设置总览
?>
<div class="profile-layout">
  <section class="profile-card">
    <div class="profile-hero">
      <?php echo app_avatar($row['user'],'lg');?>
      <div><h2><?php echo htmlspecialchars($row['user'],ENT_QUOTES);?></h2><p>UID #<?php echo intval($row['userid']);?> · <?php echo usergroup();?></p></div>
    </div>
    <div class="profile-card" style="padding:0;border:0;box-shadow:none;margin-top:6px;">
      <div class="kv-list">
        <div class="kv-row"><span class="kv-key">告警邮箱</span><span class="kv-val"><?php echo $email_ok?htmlspecialchars($row['email'],ENT_QUOTES):'<span class="text-bad">未绑定</span>';?></span></div>
        <div class="kv-row"><span class="kv-key">监控任务</span><span class="kv-val"><strong><?php echo intval($row['num']);?></strong> 条</span></div>
        <div class="kv-row"><span class="kv-key">登录状态</span><span class="kv-val"><span class="st st-ok">已登录</span></span></div>
      </div>
    </div>
    <div class="account-actions">
      <a class="btn btn-primary" href="index.php?mod=set&my=mail"><?php echo app_icon('mail');?> <?php echo $email_ok?'修改告警邮箱':'绑定告警邮箱';?></a>
      <a class="btn btn-default" href="index.php?mod=set&my=mm"><?php echo app_icon('lock');?> 修改密码</a>
      <a class="btn btn-default" href="index.php?mod=userinfo"><?php echo app_icon('user');?> 个人资料</a>
    </div>
  </section>

  <aside style="display:flex;flex-direction:column;gap:16px;">
    <section class="panel panel-compact" style="margin:0;">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('shield');?> 安全建议</h3></div>
      <div class="panel-body">
        <ol class="notice-list">
          <li>使用不易猜测的密码，并定期更换。</li>
          <li>告警邮箱建议使用常用邮箱，以免漏收通知。</li>
          <li>不要在公共设备上勾选长期保持登录。</li>
        </ol>
      </div>
    </section>
    <section class="panel panel-compact" style="margin:0;">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('trash');?> 任务数据</h3></div>
      <div class="panel-body">
        <p style="margin:0 0 12px;color:var(--ink-3);font-size:11.5px;line-height:1.75;">如需清理某个系统中的全部任务，请进入任务列表后使用「任务操作 → 清空本系统任务」。</p>
        <a class="btn btn-default btn-block btn-sm" href="index.php?mod=user">前往任务管理</a>
      </div>
    </section>
  </aside>
</div>
<?php
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>