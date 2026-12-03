<?php
/*
 * 找回密码：通过用户绑定的邮箱发送一次性重置链接
 *
 * 流程：
 *   1. mod=findpw            输入用户名，发送重置邮件
 *   2. my=send               处理发送（无论账号是否存在都返回同样的提示，避免枚举用户）
 *   3. my=reset&user=&token= 校验链接，显示设置新密码表单
 *   4. my=do                 校验并写入新密码，同时作废令牌
 *
 * 安全要点：令牌只存 sha256、默认 30 分钟过期、用后即废、60 秒内不重复发信，
 *          改密后旧的登录 Cookie 会自动失效（token 由密码哈希参与签名）。
 */
if(!defined('IN_CRONLITE'))exit();
$title='找回密码';
include_once(TEMPLATE_ROOT."head.php");
navi();

$reset_ttl = defined('RESET_TOKEN_TTL') ? intval(RESET_TOKEN_TTL) : 1800;
if($reset_ttl < 300) $reset_ttl = 300;
$reset_minutes = ceil($reset_ttl / 60);

//发信邮箱是否可用（站点级状态，与具体账号无关，不会泄露用户信息）
$mail_ready = (!empty($conf['mail_stmp']) && !empty($conf['mail_name']) && !empty($conf['mail_pwd']) && intval($conf['mail_port']) > 0);

//生成随机令牌
function findpw_token() {
	return bin2hex(random_bytes(32));
}

//按用户名 + 令牌查找有效的重置记录
function findpw_lookup($user, $token) {
	global $DB;
	if($user === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
	$row = $DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($user));
	if(!is_array($row) || empty($row['reset_token']) || empty($row['reset_expire'])) return null;
	if(intval($row['reset_expire']) < TIMESTAMP) return null;
	if(!hash_equals($row['reset_token'], hash('sha256', $token))) return null;
	return $row;
}

$act = (string)wj_request('my');
$view = 'form';
$msg = '';
$msgtype = 1;
$reset_row = null;
$reset_token = '';

//老库未执行 upgrade_db.php 时，字段不存在，这里给出明确提示而不是报“系统繁忙”
$reset_ready = (bool)$DB->query("SELECT reset_token,reset_expire,reset_send FROM wjob_user LIMIT 1");
if(!$reset_ready) {
	$view = 'msg';
	$msgtype = 3;
	$msg = '数据库尚未升级，暂时无法自助找回密码。<br/>请管理员执行 <code>php tools/upgrade_db.php</code> 后重试，或直接联系管理员重置。';
}
elseif($islogin == 1) {
	$view = 'msg';
	$msg = '你已登录为 '.htmlspecialchars($gl, ENT_QUOTES).'，如需修改密码请前往 <a href="index.php?mod=set&my=mm">管理中心 → 修改密码</a>。';
	$msgtype = 2;
}
elseif($act == 'send') {
	$view = 'msg';
	$u = trim(wj_post('user'));
	$error = '';
	if(!$mail_ready) {
		$error = '本站尚未配置发信邮箱，暂时无法自助找回密码，请联系管理员重置。';
	} elseif($u === '') {
		$error = '请输入要找回的用户名。';
	} else {
		$row = $DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($u));
		//限流预检：命中风控阈值时给出明确提示，而不是笼统的“发送失败”
		$ip = function_exists('real_ip') ? real_ip() : '';
		$rate = wj_mail_rate_check('findpw', $ip);
		//账号不存在、未绑定邮箱、60 秒内已发过、命中限流：都返回同样的提示，不暴露账号差异
		if(is_array($row) && !empty($row['email']) && (TIMESTAMP - intval($row['reset_send'])) >= 60 && $rate[0]!==1) {
			$token = findpw_token();
			$ok = $DB->query("UPDATE wjob_user SET reset_token=?,reset_expire=?,reset_send=? WHERE userid=?",
				array(hash('sha256', $token), TIMESTAMP + $reset_ttl, TIMESTAMP, intval($row['userid'])));
			if(!$ok) {
				$error = '系统繁忙，请稍后重试。';
			} else {
				$link = $siteurl.'index.php?mod=findpw&my=reset&user='.urlencode($row['user']).'&token='.$token;
				$sitename_txt = PROGRAM_NAME;
				$body = '您好，'.$row['user'].'：<br/><br/>'
					.'我们收到了你在 <b>'.htmlspecialchars($sitename_txt, ENT_QUOTES).'</b> 的密码重置请求。<br/>'
					.'请在 <b>'.$reset_minutes.' 分钟</b>内点击下面的链接设置新密码：<br/><br/>'
					.'<a href="'.htmlspecialchars($link, ENT_QUOTES).'" target="_blank">'.htmlspecialchars($link, ENT_QUOTES).'</a><br/><br/>'
					.'链接只能使用一次，且过期后自动失效。<br/>'
					.'如果不是你本人操作，请忽略本邮件，你的密码不会被修改。<br/><br/>'
					.'—— '.htmlspecialchars($sitename_txt, ENT_QUOTES).'（本邮件由系统自动发送，请勿直接回复）';
				$result = send_mail($row['email'], '【'.$sitename_txt.'】找回密码', $body, 'findpw');
				if($result !== true) {
					//发信失败时作废令牌，避免留下一个收不到却有效的链接
					$DB->query("UPDATE wjob_user SET reset_token=NULL,reset_expire=0 WHERE userid=?", array(intval($row['userid'])));
					$error = '邮件发送失败，请联系管理员重置密码。';
				}
			}
		} elseif($rate[0]===1) {
			//限流：这是站点级状态，与账号是否存在无关，同样不暴露账号信息
			$error = '发信频率已达上限，请稍后再试。';
		}
	}
	if($error !== '') {
		$msgtype = 3;
		$msg = htmlspecialchars($error, ENT_QUOTES);
	} else {
		$msgtype = 1;
		$msg = '如果该用户名存在且已绑定邮箱，我们已向它发送了一封包含重置链接的邮件（'.$reset_minutes.' 分钟内有效）。<br/>'
			.'没收到？请检查垃圾邮件目录，或 <a href="index.php?mod=findpw">稍后重试</a>。';
	}
}
elseif($act == 'reset') {
	$reset_row = findpw_lookup(trim(wj_get('user')), trim(wj_get('token')));
	if($reset_row) {
		$view = 'reset';
		$reset_token = trim(wj_get('token'));
	} else {
		$view = 'msg';
		$msgtype = 3;
		$msg = '重置链接无效或已过期。<br/>请 <a href="index.php?mod=findpw">重新申请</a>。';
	}
}
elseif($act == 'do') {
	$u = trim(wj_post('user'));
	$reset_token = trim(wj_post('token'));
	$reset_row = findpw_lookup($u, $reset_token);
	$p1 = (string)wj_post('pass');
	$p2 = (string)wj_post('pass2');
	if(!$reset_row) {
		$view = 'msg';
		$msgtype = 3;
		$msg = '重置链接无效或已过期。<br/>请 <a href="index.php?mod=findpw">重新申请</a>。';
	} elseif($p1 !== $p2) {
		$view = 'reset';
		$msgtype = 3;
		$msg = '两次输入的密码不一致。';
	} elseif($p1 === '') {
		$view = 'reset';
		$msgtype = 3;
		$msg = '新密码不能为空。';
	} elseif(($pwd_err = wj_password_check($p1)) !== '') {
		$view = 'reset';
		$msgtype = 3;
		$msg = htmlspecialchars($pwd_err, ENT_QUOTES).'。';
	} elseif(!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/', $p1)) {
		$view = 'reset';
		$msgtype = 3;
		$msg = '密码只能为英文、数字与汉字。';
	} else {
		$ok = $DB->query("UPDATE wjob_user SET pass=?,reset_token=NULL,reset_expire=0,reset_send=0 WHERE userid=?",
			array(wj_password_hash($p1), intval($reset_row['userid'])));
		if($ok) {
			$view = 'msg';
			$msgtype = 1;
			$msg = '密码已重置成功，请使用新密码 <a href="index.php?mod=login">登录</a>。<br/>其它设备上的登录状态已同时失效。';
		} else {
			$view = 'reset';
			$msgtype = 3;
			$msg = '重置失败：'.htmlspecialchars($DB->error(), ENT_QUOTES);
		}
	}
}

if($view == 'msg') {
	showmsg($msg, $msgtype);
}
else {
?>
<div class="auth-layout">
  <aside class="auth-aside">
    <span class="hero-pill"><span class="pulse-dot"></span> Account recovery · 账号恢复</span>
    <h1>忘记密码，<br><span class="grad">也能安全回来。</span></h1>
    <p>通过账号绑定的邮箱获取一次性重置链接，链接在 <?php echo $reset_minutes;?> 分钟内有效，使用后立即失效。</p>
    <ul class="auth-points">
      <li><span class="point-icon"><?php echo app_icon('mail');?></span><span>重置链接仅发送到绑定邮箱</span></li>
      <li><span class="point-icon"><?php echo app_icon('clock');?></span><span><?php echo $reset_minutes;?> 分钟自动过期，用后即废</span></li>
      <li><span class="point-icon"><?php echo app_icon('shield');?></span><span>改密后其它设备的登录状态同步失效</span></li>
    </ul>
    <div class="auth-quote">还没绑定邮箱？请先 <a href="index.php?mod=login">登录</a>，在「账号设置 → 告警接收邮箱」中填写。</div>
  </aside>
  <div class="auth-page-card">
    <section class="auth-card">
      <div class="auth-card-head">
        <span class="auth-orb"><?php echo app_icon('key');?></span>
        <h2><?php echo $view=='reset'?'设置新密码':'找回密码';?></h2>
        <p><?php echo $view=='reset'?'为账号设置一个新的登录密码':'输入用户名，获取一次性重置链接';?></p>
      </div>
      <?php if($msg !== '') echo '<div class="alert alert-warning">'.$msg.'</div>';?>
      <?php if($view == 'reset'){?>
      <form action="index.php?mod=findpw" method="post" class="auth-form">
        <input type="hidden" name="my" value="do">
        <input type="hidden" name="user" value="<?php echo htmlspecialchars($reset_row['user'], ENT_QUOTES);?>">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($reset_token, ENT_QUOTES);?>">
        <div class="field">
          <label for="fp-user">用户名</label>
          <div class="input-icon"><?php echo app_icon('user');?><input type="text" class="form-control" id="fp-user" value="<?php echo htmlspecialchars($reset_row['user'], ENT_QUOTES);?>" disabled></div>
        </div>
        <div class="field">
          <label for="fp-pass">新密码</label>
          <div class="input-icon"><?php echo app_icon('lock');?><input type="password" class="form-control" id="fp-pass" name="pass" autocomplete="new-password" placeholder="输入新密码" required><button class="input-action" type="button" data-password-toggle data-target="fp-pass" aria-label="显示密码"><?php echo app_icon('eye');?></button></div>
        </div>
        <div class="field">
          <label for="fp-pass2">确认新密码</label>
          <div class="input-icon"><?php echo app_icon('shield');?><input type="password" class="form-control" id="fp-pass2" name="pass2" autocomplete="new-password" placeholder="再次输入新密码" required></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">确认重置密码</button>
      </form>
      <?php } else {?>
        <?php if(!$mail_ready){?>
        <div class="alert alert-warning">本站尚未配置发信邮箱，暂时无法自助找回密码，请联系管理员重置。</div>
        <?php }else{?>
        <form action="index.php?mod=findpw" method="post" class="auth-form">
          <input type="hidden" name="my" value="send">
          <div class="field">
            <label for="fp-account">用户名</label>
            <div class="input-icon"><?php echo app_icon('user');?><input type="text" class="form-control" id="fp-account" name="user" autocomplete="username" placeholder="输入你的用户名" required></div>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">发送重置邮件</button>
          <div class="form-hint" style="text-align:center;margin-top:12px;">重置链接会发送到账号绑定的邮箱，<?php echo $reset_minutes;?> 分钟内有效且只能使用一次。</div>
        </form>
        <?php }?>
      <?php }?>
      <div class="auth-sep"><span>想起密码了</span></div>
      <a href="index.php?mod=login" class="btn btn-default btn-block">返回登录</a>
    </section>
  </div>
</div>
<?php
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>