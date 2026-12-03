<?php
/* 邮箱验证：注册后必须验证；支持重新发送 */
if(!defined('IN_CRONLITE'))exit();
$title="邮箱验证";
include_once(TEMPLATE_ROOT."head.php");

$act=(string)wj_request('my');
$uname=trim((string)wj_request('user'));
$token=trim((string)wj_request('token'));
$view='form';
$msg='';
$msgtype=1;

if($token!=='' && $uname!==''){
	$u=$DB->get_row("SELECT * FROM wjob_user WHERE user=? LIMIT 1",array($uname));
	if(!is_array($u) || empty($u['email_token']) || intval($u['email_expire'])<time()){
		$view='msg';$msgtype=3;$msg='验证链接无效或已过期。<br/>请重新发送验证邮件。';
	}elseif(!hash_equals($u['email_token'],hash('sha256',$token))){
		$view='msg';$msgtype=3;$msg='验证链接无效。<br/>请重新发送验证邮件。';
	}else{
		$ok=$DB->query("UPDATE wjob_user SET email_verified=1,email_token=NULL,email_expire=0 WHERE userid=?",array(intval($u['userid'])));
		if($ok){$view='msg';$msgtype=1;$msg='邮箱验证成功，现在可以正常登录了。<br/><a href="index.php?mod=login">前往登录</a>';}
		else{$view='msg';$msgtype=4;$msg='验证失败，请稍后重试。';}
	}
}elseif($act==='send'){
	$view='msg';
	if(!wj_mail_configured()){
		$msgtype=3;$msg='站点尚未配置发信邮箱，暂时无法发送验证邮件，请联系管理员。';
	}elseif($uname===''){
		$msgtype=3;$msg='请输入用户名。';
	}else{
		$u=$DB->get_row("SELECT * FROM wjob_user WHERE user=? LIMIT 1",array($uname));
		if(is_array($u) && !empty($u['email']) && empty($u['email_verified'])){
			if(time()-intval($u['email_send'])<60){
				$msgtype=3;$msg='发送过于频繁，请 60 秒后再试。';
			}else{
				$r=wj_send_verification($u['user'],$u['email']);
				if($r===true){$msgtype=1;$msg='验证邮件已发送到绑定邮箱，请查收（含垃圾邮件目录）。';}
				else{$msgtype=3;$msg='发送失败：'.htmlspecialchars((string)$r,ENT_QUOTES);}
			}
		}elseif(is_array($u) && !empty($u['email_verified'])){
			$msgtype=2;$msg='该账号的邮箱已经验证过，可以直接登录。';
		}else{
			//不暴露账号是否存在
			$msgtype=1;$msg='如果该账号存在且尚未验证，验证邮件会发送到绑定邮箱。';
		}
	}
}elseif($islogin==1){
	$view='msg';
	if(!empty($row['email_verified'])){$msgtype=1;$msg='当前账号邮箱已验证。';}
	else{$msgtype=3;$msg='当前账号邮箱尚未验证，请重新发送验证邮件。';}
}

if($view==='msg'){
	showmsg($msg,$msgtype);
	?>
	<div style="text-align:center;margin-top:-20px;">
	  <a class="btn btn-default" href="index.php?mod=verify<?php echo $uname!==''?'&user='.urlencode($uname):'';?>">重新发送验证邮件</a>
	  <a class="btn btn-ghost" href="index.php?mod=login">返回登录</a>
	</div>
	<?php
}else{
?>
<div class="auth-layout">
  <aside class="auth-aside">
    <span class="hero-pill"><span class="pulse-dot"></span> Email verification · 邮箱验证</span>
    <h1>验证邮箱，<br><span class="grad">启用告警与找回密码。</span></h1>
    <p>完成邮箱验证后才能登录控制台。验证链接 24 小时内有效，使用后立即失效。</p>
    <ul class="auth-points">
      <li><span class="point-icon"><?php echo app_icon('mail');?></span><span>验证邮件发送到注册时绑定的邮箱</span></li>
      <li><span class="point-icon"><?php echo app_icon('bell');?></span><span>验证后才能接收监控告警</span></li>
      <li><span class="point-icon"><?php echo app_icon('shield');?></span><span>同时用于找回密码，请使用常用邮箱</span></li>
    </ul>
    <div class="auth-quote">没收到邮件？请检查垃圾邮件目录，或稍后在这里重新发送。</div>
  </aside>
  <div class="auth-page-card">
    <section class="auth-card">
      <div class="auth-card-head">
        <span class="auth-orb"><?php echo app_icon('mail');?></span>
        <h2>验证你的邮箱</h2>
        <p>输入用户名，向绑定邮箱重新发送验证链接</p>
      </div>
      <?php if(!wj_mail_configured()){?><div class="alert alert-warning">站点尚未配置发信邮箱，暂时无法发送验证邮件，请联系管理员。</div><?php }?>
      <form action="index.php?mod=verify" method="post" class="auth-form">
        <input type="hidden" name="my" value="send">
        <div class="field">
          <label for="verify-user">用户名</label>
          <div class="input-icon"><?php echo app_icon('user');?><input type="text" class="form-control" id="verify-user" name="user" value="<?php echo htmlspecialchars($uname,ENT_QUOTES);?>" autocomplete="username" placeholder="输入注册用户名" required></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">重新发送验证邮件</button>
        <div class="form-hint" style="text-align:center;margin-top:12px;">验证邮件会发送到该账号绑定的邮箱。</div>
      </form>
      <div class="auth-sep"><span>已经验证</span></div>
      <a href="index.php?mod=login" class="btn btn-default btn-block">返回登录</a>
    </section>
  </div>
</div>
<?php
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>
