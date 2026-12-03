<?php
//注册表单（由 reg.php 引入）
if(!defined('IN_CRONLITE'))exit();
if($verifyswich==1){
	$displyver='<div class="field">
  <label for="reg-verify">验证码</label>
  <div class="captcha-row">
    <div class="input-icon">'.app_icon('shield').'<input type="text" class="form-control" id="reg-verify" name="verify" autocomplete="off" placeholder="输入右侧验证码" required></div>
    <img title="点击刷新验证码" src="verifycode.php" onclick="this.src=\'verifycode.php?\'+Math.random();" alt="验证码">
  </div>
</div>';
}else{
	$displyver='';
}
?>
<form action="index.php?mod=reg" method="post" class="auth-form">
  <input type="hidden" name="my" value="reg">
  <div class="field">
    <label for="reg-user">用户名</label>
    <div class="input-icon"><?php echo app_icon('user');?><input type="text" class="form-control" id="reg-user" name="user" autocomplete="username" placeholder="英文、数字或汉字" value="<?php echo htmlspecialchars(wj_post('user'),ENT_QUOTES);?>" required></div>
  </div>
  <div class="field">
    <label for="reg-pass">密码</label>
    <div class="input-icon"><?php echo app_icon('lock');?><input type="password" class="form-control" id="reg-pass" name="pass" autocomplete="new-password" placeholder="设置登录密码" required><button class="input-action" type="button" data-password-toggle data-target="reg-pass" aria-label="显示密码"><?php echo app_icon('eye');?></button></div>
  </div>
  <div class="field">
    <label for="reg-pass2">确认密码</label>
    <div class="input-icon"><?php echo app_icon('shield');?><input type="password" class="form-control" id="reg-pass2" name="pass2" autocomplete="new-password" placeholder="再次输入密码" required></div>
  </div>
  <div class="field">
    <label for="reg-email">告警邮箱</label>
    <div class="input-icon"><?php echo app_icon('mail');?><input type="email" class="form-control" id="reg-email" name="email" autocomplete="email" placeholder="用于接收告警与找回密码" value="<?php echo htmlspecialchars(wj_post('email'),ENT_QUOTES);?>" required></div>
    <span class="form-hint">任务连续失败或恢复时，系统会向此邮箱发送通知。</span>
  </div>
  <?php echo $displyver;?>
  <button type="submit" class="btn btn-primary btn-block btn-lg">创建账号 <?php echo app_icon('arrow-right');?></button>
  <div class="auth-sep"><span>已有账号</span></div>
  <a href="index.php?mod=login" class="btn btn-default btn-block">返回登录</a>
  <div class="auth-trust"><?php echo app_icon('shield');?> 密码经哈希加密存储 · 邮箱仅用于监控通知</div>
</form>
<style>
.captcha-row{display:flex;align-items:center;gap:9px;}
.captcha-row .input-icon{flex:1;min-width:0;}
.captcha-row img{height:44px;width:118px;border:1px solid var(--line);border-radius:10px;cursor:pointer;background:var(--surface-2);object-fit:cover;}
</style>