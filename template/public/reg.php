<?php
if(!defined('IN_CRONLITE'))exit();
$title="注册";
include_once(TEMPLATE_ROOT."head.php");

/****注册限制设定****/
$timelimit = 86400; //时间周期(秒)
$iplimit = 3; //相同IP在1个时间周期内限制注册的个数
$verifyswich = 1; //验证码开关
if($isadmin==1)$verifyswich = 0;

function reg_end($content,$type=4){
	showmsg($content,$type);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

if($islogin==1 && $isadmin!=1){
	reg_end('你已经是登录状态，无需重复注册。',3);
}
if($conf['zc']==0 && $isadmin!=1){
	reg_end('站点已停止开放注册，请联系管理员。',2);
}
if(!wj_mail_configured() && $isadmin!=1){
	reg_end('站点暂未配置发信邮箱，无法发送验证邮件，注册暂不可用。请联系管理员。',3);
}

$gl_raw=strip_tags(wj_post('user'));
$gl=daddslashes($gl_raw);
$pa=strip_tags(wj_post('pass'));
$pa2=strip_tags(wj_post('pass2'));
$verifycode=daddslashes(strip_tags(wj_post('verify')));
$email=trim(strip_tags(wj_post('email')));

if(wj_post('my')=='reg'){
	if($gl_raw=='' || $pa==''){
		reg_end('账号或密码不能为空。');
	}
	if(strlen($gl_raw)>150){
		reg_end('用户名过长，最多 150 个字节。');
	}
	if($pa!==$pa2){
		reg_end('两次输入的密码不一致。');
	}
	$pwd_err=wj_password_check($pa);
	if($pwd_err!==''){
		reg_end(htmlspecialchars($pwd_err,ENT_QUOTES));
	}
	if(!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$gl_raw)){
		reg_end('用户名只能包含英文、数字与汉字。');
	}
	if(!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$pa)){
		reg_end('密码只能包含英文、数字与汉字。');
	}
	if($email===''){
		reg_end('请填写邮箱，用于接收监控告警和找回密码。');
	}
	if(!preg_match('/^[A-z0-9._%+-]+@[A-z0-9.-]+\.[A-z]{2,}$/',$email)){
		reg_end('邮箱格式不正确。');
	}
	if(strlen($email)>150){
		reg_end('邮箱地址过长。');
	}
	if($verifyswich==1 && (!isset($_SESSION['verifycode']) || strcasecmp($verifycode,$_SESSION['verifycode'])!==0)){
		reg_end('验证码不正确，请重新输入。');
	}

	$row2=$DB->get_row("SELECT * FROM wjob_user WHERE user=? limit 1", array($gl_raw));
	if(is_array($row2) && isset($row2['user']) && $row2['user']!==''){
		reg_end('此用户名已被使用，请换一个。');
	}

	if($conf['zc']==2 && $isadmin!=1){
		$timelimits=date("Y-m-j H:i:s",TIMESTAMP-$timelimit);
		$ipcount=$DB->count("SELECT count(*) FROM wjob_user WHERE `date`>'$timelimits' and `zcip`='".$DB->escape($clientip)."'");
		if($ipcount>=$iplimit){
			reg_end('当前网络注册过于频繁，请稍后再试。');
		}
	}

	$hash=wj_password_hash($pa);
	$sql="insert into `wjob_user` (`pass`,`user`,`date`,`last`,`zcip`,`dlip`,`email`) values (?,?,?,?,?,?,?)";
	$sds=$DB->query($sql, array($hash,$gl_raw,$date,$date,$clientip,$clientip,$email));
	if($sds){
		unset($_SESSION['verifycode']);
		if($isadmin==1){
			$DB->query("UPDATE wjob_user SET email_verified=1 WHERE user=?",array($gl_raw));
			reg_end('用户创建成功。<a href="index.php?mod=admin-user">返回用户管理</a>',1);
		}
		$sent=wj_send_verification($gl_raw,$email);
		if($sent===true){
			reg_end('注册成功，验证邮件已发送到 <b>'.htmlspecialchars($email,ENT_QUOTES).'</b>。<br/>请先完成邮箱验证再登录。<br/><a href="index.php?mod=verify&user='.urlencode($gl_raw).'">没收到？重新发送</a>',1);
		}else{
			reg_end('账号已创建，但验证邮件发送失败：'.htmlspecialchars((string)$sent,ENT_QUOTES).'<br/><a href="index.php?mod=verify&user='.urlencode($gl_raw).'">重新发送验证邮件</a>',3);
		}
	}else{
		reg_end('注册失败，请稍后重试。');
	}
}
?>
<div class="auth-layout">
  <aside class="auth-aside">
    <span class="hero-pill"><span class="pulse-dot"></span> Get started · 免费注册</span>
    <h1>从今天起，<br><span class="grad">不再错过一次宕机。</span></h1>
    <p>创建一个账号，即可添加网址监控任务。系统会按你设定的频率持续巡检，并在异常时发送邮件告警。</p>
    <ul class="auth-points">
      <li><span class="point-icon"><?php echo app_icon('activity');?></span><span>自定义运行时段与检测频率</span></li>
      <li><span class="point-icon"><?php echo app_icon('mail');?></span><span>绑定邮箱接收异常与恢复通知</span></li>
      <li><span class="point-icon"><?php echo app_icon('sliders');?></span><span>支持代理、Cookie、POST 等高级场景</span></li>
    </ul>
    <div class="auth-quote"><strong>已经有账号？</strong><br><a href="index.php?mod=login">直接登录控制台 →</a></div>
  </aside>
  <div class="auth-page-card auth-wide">
    <section class="auth-card" aria-labelledby="reg-title">
      <div class="auth-card-head">
        <span class="auth-orb"><?php echo app_icon('sparkles');?></span>
        <h2 id="reg-title">创建你的账号</h2>
        <p>填写基本信息，开始免费监控</p>
      </div>
      <?php include_once(PUBLIC_ROOT."zhuce.php");?>
    </section>
  </div>
</div>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>