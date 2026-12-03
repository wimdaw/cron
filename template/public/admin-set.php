<?php
 /*
　*　后台管理文件
*/
if(!defined('IN_CRONLITE'))exit();
$my=isset($_POST['my'])?$_POST['my']:(isset($_GET['my'])?$_GET['my']:'');
$set_titles=array(
  'set_config'=>'网站信息配置','ad_config'=>'网站信息配置',
  'set_rw'=>'系统管理','ad_rw'=>'系统管理',
  'set_alert'=>'监控告警设置','ad_alert'=>'监控告警设置',
  'set_mailrate'=>'发信限流设置','ad_mailrate'=>'发信限流设置',
  'set_mail'=>'发信邮箱配置','ad_mail'=>'发信邮箱配置','mailtest'=>'发送测试邮件',
  'set_gg'=>'广告与公告管理','ad_gg'=>'广告与公告管理',
  'set_css'=>'外观设置',
  'set_sys'=>'系统管理','sys_edit'=>'系统管理','ad_sys_single'=>'系统管理','ad_sys_save'=>'系统管理','ad_sys_add'=>'系统管理','ad_sys_del'=>'系统管理',
  'logo'=>'更改系统 LOGO','bj'=>'更改背景图片','bj2'=>'更改触屏背景',
  'info'=>'程序信息','help'=>'任务监控说明',
  'set_mm'=>'修改后台密码','ad_mm'=>'修改后台密码'
);
$title=isset($set_titles[$my])?$set_titles[$my]:'系统设置';
include_once(TEMPLATE_ROOT."head.php");

if ($isadmin==1)
{
echo '<div class="page-head"><div class="page-head-copy"><div class="page-eyebrow"><a href="index.php?mod=admin" style="color:var(--ink-3);">后台管理</a> / 系统设置</div><h1>'.htmlspecialchars($title,ENT_QUOTES).'</h1><p class="page-sub">修改后请点击保存；涉及运行频率、告警与发信的配置会立即生效。</p></div><div class="page-actions"><a class="btn btn-default" href="index.php?mod=admin">'.app_icon('arrow-left').' 返回后台</a><a class="btn btn-default" href="index.php?mod=admin-check">'.app_icon('shield').' 环境自检</a></div></div>';
if(in_array($my,array('set_sys','sys_edit','ad_sys_single','ad_sys_save','ad_sys_add','ad_sys_del'),true)){
	admin_system_tabs('systems');
}elseif(in_array($my,array('set_rw','ad_rw'),true)){
	admin_system_tabs('runtime');
}
if($my=='set_config')
{
echo '<div class="w h"><h3>网站信息配置</h3></div><div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_config">
<div class="form-group">
<label>*站点名称:</label><br>
<input type="text" class="form-control" name="sitename" value="'.$conf['sitename'].'">
</div>
<div class="form-group">
<label>*网站标题栏后缀:</label><br>
<input type="text" class="form-control" name="sitetitle" value="'.$conf['sitetitle'].'">
</div>
<div class="form-group">
<label>系统数量管理:</label><br>
<span class="text-ok">当前开启 '.intval($conf['sysnum']).' 个系统，添加/重命名/删除请前往 <a href="index.php?mod=admin-set&my=set_sys">系统管理</a> 页面。</span>
</div>
<div class="form-group">
<label>*单系统任务数上限（默认值，新系统固定为120，已存在的系统可在"系统管理"里单独调整）:</label><br>
<input type="text" class="form-control" name="max" value="'.$conf['max'].'" maxlength="10">
</div>
<div class="form-group">
<label>*列表每页显示个数:</label><br>
<input type="text" class="form-control" name="pagesize" value="'.$conf['pagesize'].'" maxlength="10">
</div>
<div class="form-group">
<label>*批量添加任务上限:</label><br>
<input type="text" class="form-control" name="bulk" value="'.$conf['bulk'].'" maxlength="10">
</div>
<div class="form-group">
<label>注册开关:</label><br><select class="form-control" name="zc""><option value="'.$conf['zc'].'">'.$conf['zc'].'</option><option value="2">2_开放注册(防刷模式)</option><option value="1">1_开放注册</option><option value="0">0_关闭注册</option></select>
<span class="text-ok">建议开启防刷模式，以免被恶意刷注册。主机屋空间请不要开启防刷模式。</span>
</div>
<div class="form-group">
<label>底部随机语录:</label><br><select class="form-control" name="sjyl""><option value="'.$conf['sjyl'].'">'.$conf['sjyl'].'</option><option value="1">1_显示</option><option value="0">0_隐藏</option></select>
<span class="text-ok">开启随机语录可能会影响页面加载效率</span>
</div>
<div class="form-group">
<label>*系统执行频率显示设定:</label><br/><input type="text" class="form-control" name="frequency" value="'.$conf['show'].'"><span class="text-ok">分别对应1～8系统，中间用“|”隔开。此处可以修改用户中心所显示的每个系统的运行频率，实际运行频率由监控频率决定。</span>
</div>
<div class="form-group">
<label>网址关键词屏蔽设定:</label><br/><input type="text" class="form-control" name="block" value="'.$conf['block'].'"><span class="text-ok">每个关键词中间用“|”隔开</span>
</div>
<div class="form-group">
<label>IP地址屏蔽设定:</label><br/><input type="text" class="form-control" name="banned" value="'.$conf['banned'].'"><span class="text-ok">每个IP地址中间用“|”隔开</span><br/>
<input type="submit" class="btn btn-primary btn-block" value="确定修改"></form></div>
';
}
elseif($my=='ad_config'){
$sitename=$_POST['sitename'];
$sitetitle=$_POST['sitetitle'];
$max=$_POST['max'];
$pagesize=$_POST['pagesize'];
$zc=$_POST['zc'];
$sjyl=$_POST['sjyl'];
$bulk=$_POST['bulk'];
$show=$_POST['frequency'];
$block=$_POST['block'];
$banned=$_POST['banned'];
if($sitename==NULL or $max==NULL or $pagesize==NULL or $show==NULL or $bulk==NULL){
showmsg('保存错误,请确保加*项都不为空!',3);
} else {
$ad=$DB->query("update `wjob_config` set `zc` ='$zc',`max` ='$max',`sjyl` ='$sjyl',`pagesize` ='$pagesize',`sitename` ='$sitename',`sitetitle` ='$sitetitle',`show` ='$show',`block` ='$block',`bulk` ='$bulk',`banned` ='$banned' where `id`='1'");
if($ad){showmsg('修改成功!',1);
}else{showmsg('修改失败!'.$DB->error(),4);}
}}

elseif($my=='set_rw')
{
echo '<div class="w h"><h3>任务运行配置</h3></div>
<div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_rw">
<div class="form-group">
<label>监控文件运行密钥:</label><br><input type="text" class="form-control" name="cronkey" value="'.$conf['cronkey'].'">
<span class="text-ok">默认为空。设置密钥后，你需要在所有监控文件后面加上 <u>?key=你的密钥</u> ，例如统一监控地址就是 <u>'.$siteurl.'cron/job.php?key=你的密钥</u> 。这样可以防止监控文件被恶意执行</span>
</div>
<div class="form-group">
<label>多线程运行开关:</label><br><input type="text" class="form-control" name="multi" value="'.$conf['multi'].'">
<span class="text-ok">多线程运行开关。分别对应1～8系统，中间用“-”相连。1为开启，0为关闭。多线程在任务总数过多的情况下建议开启，开启多线程可能会加重服务器负担。</span>
</div>
<div class="form-group">
<label>每次/每线程运行个数:</label><br/><input type="text" class="form-control" name="interval" value="'.$conf['interval'].'" maxlength="10">
<span class="text-ok">每次运行任务数是指在单个系统内，每运行一次监控文件(jobx.php)所能够执行的任务数。如果开启多线程后则为每个线程的任务数。为0则默认全部执行。可以根据自己空间的负载情况进行设置。</span>
</div>
<div class="form-group">
<label><span class="text-bad">[优先级1]</span>有限循环秒刷配置:</label><br/><input type="text" class="form-control" name="seconds" value="'.$conf['seconds'].'">
<span class="text-ok">分别对应1～8系统，中间用“-”相连。0为关闭该系统秒刷功能，大于0的数则为每运行一次监控文件(jobx.php)所连续循环执行的次数。使用秒刷功能可能会导致空间超负载。</span>
</div>
<div class="form-group">
<label><span class="text-bad">[优先级2]</span>无限循环秒刷配置:</label><br/><input type="text" class="form-control" name="loop" value="'.$conf['loop'].'">
<span class="text-ok">分别对应1～8系统，中间用“-”相连。0为关闭该系统秒刷功能，1为开启。开启后，每运行一次监控文件(jobx.php)可不间断地自动循环运行，最大循环次数因空间而异。</span><br/>
<span class="text-bad">优先级说明：开启优先级1的秒刷配置后优先级2的配置将失效</span>
</div>
<input type="submit" class="btn btn-primary btn-block" value="确定修改"></form></div>';
}
elseif($my=='ad_rw'){
$cronkey=$_POST['cronkey'];
$multi=$_POST['multi'];
$interval=$_POST['interval'];
$seconds=$_POST['seconds'];
$loop=$_POST['loop'];
if($interval==NULL or $seconds==NULL or $loop==NULL){
showmsg('保存错误,请确保每项都不为空!',3);
} else {
$ad=$DB->query("update `wjob_config` set `cronkey` ='$cronkey',`multi` ='$multi',`loop` ='$loop',`interval` ='$interval',`seconds` ='$seconds' where `id`='1'");
if($ad){showmsg('修改成功!',1);
}else{showmsg('修改失败!'.$DB->error(),4);}
}}

elseif($my=='set_alert')
{
$ae=isset($conf['alert_enable'])?intval($conf['alert_enable']):0;
$af=isset($conf['alert_fail'])?intval($conf['alert_fail']):3;
$ai=isset($conf['alert_interval'])?intval($conf['alert_interval']):3600;
echo '<div class="w h"><h3>监控告警设置</h3></div>
<div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_alert">
<div class="form-group">
<label>告警开关:</label><br>
<select class="form-control" name="alert_enable">
<option value="1"'.($ae==1?' selected':'').'>开启</option>
<option value="0"'.($ae==0?' selected':'').'>关闭</option>
</select>
<span class="text-ok">开启后，任务连续失败或恢复时向任务创建者绑定的邮箱发送通知。</span>
</div>
<div class="form-group">
<label>连续失败多少次后告警:</label><br>
<input type="text" class="form-control" name="alert_fail" value="'.$af.'">
</div>
<div class="form-group">
<label>同一任务告警最小间隔(秒):</label><br>
<input type="text" class="form-control" name="alert_interval" value="'.$ai.'">
<span class="text-ok">避免持续故障时反复发信，默认 3600 秒。</span>
</div>
<div class="alert alert-info">发信服务器请在 <a href="index.php?mod=admin-set&my=set_mail">发信邮箱配置</a> 中设置；用户可在“用户中心 → 修改邮箱”绑定接收地址。</div>
<input type="submit" class="btn btn-primary btn-block" value="确定修改"></form></div>';
}
elseif($my=='set_mailrate')
{
$rg=intval(isset($conf['mail_rate_global'])?$conf['mail_rate_global']:60);
$ri=intval(isset($conf['mail_rate_ip'])?$conf['mail_rate_ip']:5);
$rw=intval(isset($conf['mail_rate_window'])?$conf['mail_rate_window']:3600);
$sent=0;
if(wj_mail_log_ready($DB)){
$r=$DB->get_row("SELECT COUNT(*) AS c FROM wjob_mail_log WHERE ctime>=?",array(TIMESTAMP-$rw));
$sent=is_array($r)?intval($r['c']):0;
}
echo '<div class="w h"><h3>发信限流设置</h3></div>
<div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_mailrate">
<div class="form-group">
<label>限流窗口(秒):</label><br>
<input type="text" class="form-control" name="mail_rate_window" value="'.$rw.'">
<span class="text-ok">统计周期，默认 3600 秒（1 小时）。</span>
</div>
<div class="form-group">
<label>全站发信上限(封/窗口):</label><br>
<input type="text" class="form-control" name="mail_rate_global" value="'.$rg.'">
<span class="text-ok">防止触发邮箱服务商风控，填 0 表示不限制。</span>
</div>
<div class="form-group">
<label>单 IP 发信上限(封/窗口):</label><br>
<input type="text" class="form-control" name="mail_rate_ip" value="'.$ri.'">
<span class="text-ok">防止被人反复调用找回密码发信，填 0 表示不限制。</span>
</div>
<div class="alert alert-info">当前窗口内已发送 <b>'.$sent.'</b> 封邮件。告警邮件在达到全站上限时仍会尝试发送（保证监控不被静默丢失）。</div>
<input type="submit" class="btn btn-primary btn-block" value="确定修改"></form></div>';
}
elseif($my=='ad_mailrate'){
$rw=intval(wj_post('mail_rate_window')); if($rw<60)$rw=60;
$rg=intval(wj_post('mail_rate_global')); if($rg<0)$rg=0;
$ri=intval(wj_post('mail_rate_ip')); if($ri<0)$ri=0;
$ad=$DB->query("update `wjob_config` set `mail_rate_window`=?,`mail_rate_global`=?,`mail_rate_ip`=? where `id`='1'",array($rw,$rg,$ri));
if($ad){showmsg('修改成功!',1);}else{showmsg('修改失败!'.$DB->error(),4);}
}
elseif($my=='ad_alert'){
$ae=intval(wj_post('alert_enable'))?1:0;
$af=intval(wj_post('alert_fail')); if($af<1)$af=1;
$ai=intval(wj_post('alert_interval')); if($ai<60)$ai=60;
$ad=$DB->query("update `wjob_config` set `alert_enable`=?,`alert_fail`=?,`alert_interval`=? where `id`='1'",array($ae,$af,$ai));
if($ad){showmsg('修改成功!',1);}else{showmsg('修改失败!'.$DB->error(),4);}
}

elseif($my=='set_mail')
{
$mn=htmlspecialchars(isset($conf['mail_name'])?$conf['mail_name']:'',ENT_QUOTES);
$ms=htmlspecialchars(isset($conf['mail_stmp'])?$conf['mail_stmp']:'',ENT_QUOTES);
$mp=htmlspecialchars(isset($conf['mail_port'])?$conf['mail_port']:'',ENT_QUOTES);
echo '<div class="w h"><h3>发信邮箱配置（用于监控告警与找回密码）</h3></div>
<div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_mail">
<div class="form-group">
<label>邮箱账号:</label><br><input type="text" class="form-control" name="mail_name" value="'.$mn.'">
</div>
<div class="form-group">
<label>邮箱密码 / 授权码:</label><br><input type="password" class="form-control" name="mail_pwd" value="">
<span class="text-ok">留空表示不修改已保存的密码。</span>
</div>
<div class="form-group">
<label>邮箱SMTP服务器:</label><br><input type="text" class="form-control" name="mail_stmp" value="'.$ms.'">
</div>
<div class="form-group">
<label>邮箱SMTP端口:</label><br><input type="text" class="form-control" name="mail_port" value="'.$mp.'">
</div>
<span class="text-ok">163 邮箱：smtp.163.com，端口 465（SSL，推荐）或 25；QQ 邮箱：smtp.qq.com，端口 465。<br/>
端口填 465 / 994 时系统会自动启用 SSL，无需额外设置。163 与 QQ 需先在邮箱设置里开启 SMTP 服务并使用「授权码」而非登录密码。</span><br/><br/>
<input type="submit" class="btn btn-primary btn-block" value="确定修改"></form>
<br/>
<a href="index.php?mod=admin-set&my=mailtest" class="btn btn-success btn-block">发送测试邮件</a>
</div>';
}
elseif($my=='ad_mail'){
$mail_name=trim(wj_post('mail_name'));
$mail_pwd=(string)wj_post('mail_pwd');
$mail_stmp=trim(wj_post('mail_stmp'));
$mail_port=intval(wj_post('mail_port'));
if($mail_name=='' || $mail_stmp==''){
showmsg('保存错误,请确保邮箱账号与SMTP服务器都不为空!',3);
exit;
}
if($mail_port<=0 || $mail_port>65535)$mail_port=25;
if($mail_pwd!==''){
//传了新密码才更新，避免留空把已保存的密码清掉；入库前加密
$enc=wj_secret_encrypt($mail_pwd);
if($enc===null){
showmsg('保存错误，密码加密失败！',3);
exit;
}
$ad=$DB->query("update `wjob_config` set `mail_name`=?,`mail_pwd`=?,`mail_stmp`=?,`mail_port`=? where `id`='1'",array($mail_name,$enc,$mail_stmp,$mail_port));
}else{
$ad=$DB->query("update `wjob_config` set `mail_name`=?,`mail_stmp`=?,`mail_port`=? where `id`='1'",array($mail_name,$mail_stmp,$mail_port));
}
if($ad){showmsg('修改成功!',1);
}else{showmsg('修改失败!'.$DB->error(),4);}
}
elseif($my=='mailtest'){
$to=trim(wj_get('to'));
if($to===''){
//默认发给当前管理员绑定的邮箱
$u=$DB->get_row("select * from wjob_user where userid=? limit 1",array(intval($conf['adminid'])));
$to=is_array($u)&&!empty($u['email'])?$u['email']:'';
}
if($to===''){
showmsg('请先在「用户中心 → 告警接收邮箱」绑定接收地址，或在测试时用 &amp;to=xxx@xxx.com 指定收件人。',3);
exit;
}
if(!preg_match('/^[A-z0-9._%+-]+@[A-z0-9.-]+\\.[A-z]{2,}$/',$to)){
showmsg('收件人邮箱格式不正确！',3);
exit;
}
$result=send_mail($to,'【'.PROGRAM_NAME.'】发信测试',
'这是一封发信测试邮件。<br/><br/>发送时间：'.date('Y-m-d H:i:s').'<br/>来自：'.htmlspecialchars(isset($siteurl)?$siteurl:'',ENT_QUOTES),'test');
if($result===true)showmsg('测试邮件已发送到 '.$to.'，请检查收件箱。',1);
else showmsg('发送失败：'.htmlspecialchars((string)$result,ENT_QUOTES),3);
}

elseif($my=='set_mm')
{
$user=$DB->get_row("select * from wjob_user where userid=? limit 1",array(intval($conf['adminid'])));
echo '<div class="w h"><h3>修改后台密码</h3></div><div class="box"><form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_mm">管理员账号:<br><input type="text" class="form-control" name="account" value="'.htmlspecialchars(isset($user['user'])?$user['user']:'',ENT_QUOTES).'"><br>新密码:<br><input type="password" class="form-control" name="pass" value=""><span class="text-ok">留空表示不修改密码（至少 '.PASSWORD_MIN_LENGTH.' 位）</span><br/><input type="submit"
class="btn btn-primary btn-block" value="确定修改"></form></div>';
}

elseif($my=='ad_mm')
{
$account=trim(wj_post('account'));
$pass=(string)wj_post('pass');
if($account==''){
showmsg('用户名不能为空!',3);
} else {
$u=$DB->get_row("select * from wjob_user where user=? limit 1",array($account));
if(!is_array($u)){showmsg('用户不存在!',3);exit;}
if($pass===''){
showmsg('未修改密码。',3);
}else{
$pwd_err=wj_password_check($pass);
if($pwd_err!==''){showmsg(htmlspecialchars($pwd_err),3);exit;}
$ad=$DB->query("update `wjob_user` set `pass`=? where `user`=?",array(wj_password_hash($pass),$account));
if($ad){showmsg('修改成功!',1);
}else{showmsg('修改失败!'.$DB->error(),4);}
}
}
}

elseif($my=='set_gg'){
echo '<div class="w h"><h3>广告与公告管理</h3></div><div class="box">
<form action="index.php?mod=admin-set" method="POST"><input type="hidden" name="my" value="ad_gg">
<div class="form-group">
<label>首页公告栏:</label><br><textarea class="form-control" name="gg" rows="4">'.$conf['gg'].'</textarea>
</div>
<input type="submit" class="btn btn-primary btn-block"
value="确定修改"></form></div>';
}

elseif($my=='ad_gg'){
$gg=$_POST['gg'];
$ad2=$DB->query("update `wjob_config` set `gg` =? where `id`='1'",array($gg));
if($ad2){showmsg('修改成功!',1);
}else{showmsg('修改失败!'.$DB->error(),4);}
}

elseif($my=='set_css'){
//旧版皮肤切换（触屏/电脑多套 UI、手机炫彩版 css1~css6）已停用：
//桌面版与移动版现已统一采用同一套响应式设计（style/app.css + style/mobile.css），不再支持按系统/按设备切换皮肤。
echo '<div class="w h"><h3>系统外观说明</h3></div><div class="box">
当前系统采用统一的响应式设计，桌面端与移动端共用同一套样式，会根据访问设备自动适配，无需也无法再单独切换皮肤。<br/><br/>
如需调整配色、圆角、间距等外观细节，请联系开发人员修改 <code>style/app.css</code>（通用样式）与 <code>style/mobile.css</code>（移动端适配）。
</div>';
}

elseif($my=='set_sys'){
$sysnum=intval($conf['sysnum']);
if($sysnum<1)$sysnum=1;
$names=!empty($conf['sysnames'])?explode('|',$conf['sysnames']):array();
echo '<div class="w h"><h3>系统管理</h3></div><div class="box">
<p class="form-hint">系统全天 24 小时运行。点击某一行右侧的「编辑」可单独修改该系统的名称、任务上限和调度频率。</p>
<div class="data-table">
<div class="data-head system-list-row"><span>系统</span><span>系统名称</span><span>任务上限</span><span>调度频率</span><span>当前任务</span><span style="text-align:right;">操作</span></div>';
for($i=1;$i<=$sysnum;$i++){
$nm=isset($names[$i-1]) && trim($names[$i-1])!==''?$names[$i-1]:'默认名称';
$mx=isset($sysmax[$i])?intval($sysmax[$i]):120;
$sf=isset($sysfreq[$i])?intval($sysfreq[$i]):300;
$cnt=$DB->count("select count(*) from wjob_job where sysid='{$i}'");
echo '<div class="data-row system-list-row">
<div class="data-row-main system-identity"><span class="system-orb">'.htmlspecialchars($sysname[$i],ENT_QUOTES).'</span><strong>系统 '.htmlspecialchars($sysname[$i],ENT_QUOTES).'</strong></div>
<div class="data-col"><span class="data-col-label">系统名称</span><strong style="color:var(--ink);">'.htmlspecialchars($nm,ENT_QUOTES).'</strong></div>
<div class="data-col"><span class="data-col-label">任务上限</span>'.intval($mx).' 条</div>
<div class="data-col"><span class="data-col-label">调度频率</span>'.wj_format_interval($sf).' · 24 小时</div>
<div class="data-col"><span class="data-col-label">当前任务</span><strong style="color:var(--ink);">'.intval($cnt).'</strong> 条</div>
<div class="data-actions"><a class="btn btn-default btn-sm" href="index.php?mod=admin-set&my=sys_edit&id='.$i.'">'.app_icon('edit').' 编辑</a></div>
</div>';
}
echo '</div>
<hr>
<div class="row-actions">';
if($sysnum<20){
echo '<a href="index.php?mod=admin-set&my=ad_sys_add" class="btn btn-success">+ 添加系统（默认上限120条）</a>';
}else{
echo '<span class="text-muted2">已达到系统数量上限(20)</span>';
}
if($sysnum>1){
$lastcnt=$DB->count("select count(*) from wjob_job where sysid='{$sysnum}'");
if($lastcnt>0){
echo ' <a href="index.php?mod=admin-job&sys='.$sysnum.'" class="btn btn-default">系统'.htmlspecialchars($sysname[$sysnum],ENT_QUOTES).'下还有'.intval($lastcnt).'条任务，点此清理</a>';
}else{
echo ' <a href="index.php?mod=admin-set&my=ad_sys_del" class="btn btn-danger" onclick="return confirm(\'确定删除系统'.htmlspecialchars($sysname[$sysnum],ENT_QUOTES).'吗？\');">- 删除最后一个系统'.htmlspecialchars($sysname[$sysnum],ENT_QUOTES).'</a>';
}
}else{
echo ' <span class="text-muted2">至少保留 1 个系统</span>';
}
echo '</div></div>';
}

elseif($my=='sys_edit'){
$id=intval(isset($_GET['id'])?$_GET['id']:0);
$sysnum=intval($conf['sysnum']);
if($id<1 || $id>$sysnum){showmsg('系统不存在。',4);exit;}
$names=!empty($conf['sysnames'])?explode('|',$conf['sysnames']):array();
$nm=isset($names[$id-1]) && trim($names[$id-1])!==''?$names[$id-1]:'';
$mx=isset($sysmax[$id])?intval($sysmax[$id]):120;
$sf=isset($sysfreq[$id])?intval($sysfreq[$id]):300;
$cnt=$DB->count("select count(*) from wjob_job where sysid='{$id}'");
$presets=array(30,60,300,1800);
$custom=!in_array($sf,$presets,true);
$sel=$custom?'custom':(string)$sf;
echo '<div class="form-card narrow">
<div class="section-head" style="margin-bottom:18px;"><h2>'.app_icon('server').' 系统 '.htmlspecialchars($sysname[$id],ENT_QUOTES).'</h2><p>当前 '.intval($cnt).' 条任务，全天 24 小时运行</p></div>
<form action="index.php?mod=admin-set&my=ad_sys_single&id='.$id.'" method="post">
<div class="form-grid">
<div class="form-group"><label>系统名称</label><input type="text" class="form-control" name="name" value="'.htmlspecialchars($nm,ENT_QUOTES).'" maxlength="20" placeholder="例如：国内、备用"></div>
<div class="form-group"><label>任务上限</label><input type="number" class="form-control" name="max" value="'.intval($mx).'" min="'.max(1,$cnt).'" max="99999"><span class="form-hint">不能低于当前已有的 '.intval($cnt).' 条任务。</span></div>
<div class="form-group form-full"><label>调度频率</label><div class="frequency-control" style="max-width:none;"><select class="form-control" name="freq" data-frequency-select data-custom-target="freq_custom_edit" aria-label="系统调度频率">
<option value="30" '.($sel==='30'?'selected':'').'>30 秒</option>
<option value="60" '.($sel==='60'?'selected':'').'>1 分钟</option>
<option value="300" '.($sel==='300'?'selected':'').'>5 分钟</option>
<option value="1800" '.($sel==='1800'?'selected':'').'>30 分钟</option>
<option value="custom" '.($sel==='custom'?'selected':'').'>自定义…</option>
</select><div class="frequency-custom'.($custom?' is-visible':'').'" id="freq_custom_edit-wrap"><input type="number" class="form-control" id="freq_custom_edit" name="freq_custom" value="'.($custom?intval($sf):'').'" min="30" max="86400" step="30" placeholder="30"><span>秒 / 次</span></div></div>
<span class="form-hint">系统按此频率全天调度任务。用户任务还会受自身频率和用户组权限限制。</span></div>
</div>
<div class="form-actions"><button type="submit" class="btn btn-primary">'.app_icon('check').' 保存修改</button><a class="btn btn-ghost" href="index.php?mod=admin-set&my=set_sys">取消</a></div>
</form>
</div>';
}

elseif($my=='ad_sys_single'){
$id=intval(isset($_GET['id'])?$_GET['id']:0);
$sysnum=intval($conf['sysnum']);
if($id<1 || $id>$sysnum){showmsg('系统不存在。',4);exit;}
$cnt=$DB->count("select count(*) from wjob_job where sysid='{$id}'");
$name=trim(isset($_POST['name'])?$_POST['name']:'');
$name=str_replace('|','',$name);
$max=intval(isset($_POST['max'])?$_POST['max']:0);
if($max<max(1,$cnt)){
	showmsg('任务上限不能低于当前已有的 '.$cnt.' 条任务。',3);exit;
}
$mode=isset($_POST['freq'])?trim((string)$_POST['freq']):'300';
$freq=$mode==='custom'?intval(isset($_POST['freq_custom'])?$_POST['freq_custom']:0):intval($mode);
if($freq<30)$freq=30;
if($freq>86400)$freq=86400;
$names=!empty($conf['sysnames'])?explode('|',$conf['sysnames']):array();
$maxs=!empty($conf['sysmax'])?explode('|',$conf['sysmax']):array();
$freqs=!empty($conf['sysfreq'])?explode('|',$conf['sysfreq']):array();
while(count($names)<$sysnum)$names[]='';
while(count($maxs)<$sysnum)$maxs[]=120;
while(count($freqs)<$sysnum)$freqs[]=300;
$names[$id-1]=$name;
$maxs[$id-1]=$max;
$freqs[$id-1]=$freq;
$ok=$DB->query("update `wjob_config` set `sysnames`=?,`sysmax`=?,`sysfreq`=? where `id`='1'",array(implode('|',$names),implode('|',$maxs),implode('|',$freqs)));
if($ok!==false){
	showmsg('系统 '.htmlspecialchars($sysname[$id],ENT_QUOTES).' 已更新。',1);
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-set&my=set_sys">返回系统列表</a></div>';
}else{
	showmsg('保存失败：'.htmlspecialchars($DB->error(),ENT_QUOTES),4);
}
}

elseif($my=='ad_sys_save'){
$sysnum=intval($conf['sysnum']);
if($sysnum<1)$sysnum=1;
$names=array();$maxs=array();$freqs=array();
for($i=1;$i<=$sysnum;$i++){
$v=isset($_POST['name_'.$i])?trim($_POST['name_'.$i]):'';
$v=str_replace('|','',$v);
$names[]=$v;
$m=isset($_POST['max_'.$i])?intval($_POST['max_'.$i]):0;
if($m<1)$m=isset($sysmax[$i])?$sysmax[$i]:120;
$maxs[]=$m;
$fm=isset($_POST['freq_'.$i])?trim((string)$_POST['freq_'.$i]):'300';
if($fm==='custom')$fv=intval(isset($_POST['freq_custom_'.$i])?$_POST['freq_custom_'.$i]:0);
else $fv=intval($fm);
if($fv<30)$fv=30;
if($fv>86400)$fv=86400;
$freqs[]=$fv;
}
$ad=$DB->query("update `wjob_config` set `sysnames`=?,`sysmax`=?,`sysfreq`=? where `id`='1'",array(implode('|',$names),implode('|',$maxs),implode('|',$freqs)));
if($ad!==false){showmsg('系统信息保存成功!',1);
}else{showmsg('保存失败!'.$DB->error(),4);}
}

elseif($my=='ad_sys_add'){
$sysnum=intval($conf['sysnum']);
if($sysnum>=20){
showmsg('已达到系统数量上限(20)，无法继续添加!',3);
}else{
$names=!empty($conf['sysnames'])?explode('|',$conf['sysnames']):array();
$maxs=!empty($conf['sysmax'])?explode('|',$conf['sysmax']):array();
$freqs=!empty($conf['sysfreq'])?explode('|',$conf['sysfreq']):array();
//补齐旧数组长度，保证按系统编号位置一一对应
while(count($names)<$sysnum)$names[]='';
while(count($maxs)<$sysnum)$maxs[]=120;
while(count($freqs)<$sysnum)$freqs[]=300;
$names[]='';
$maxs[]=120; //新系统固定默认单系统任务上限120条
$freqs[]=300;
$sysnum++;
$ad=$DB->query("update `wjob_config` set `sysnum`=?,`sysnames`=?,`sysmax`=?,`sysfreq`=? where `id`='1'",array($sysnum,implode('|',$names),implode('|',$maxs),implode('|',$freqs)));
if($ad!==false){
	if($DB->count("SELECT count(*) FROM wjob_info WHERE sysid='{$sysnum}'")<1){
		@$DB->query("INSERT INTO `wjob_info` (`sysid`,`times`) VALUES ('{$sysnum}','0')");
	}
	showmsg('已添加系统'.htmlspecialchars($sysname[$sysnum],ENT_QUOTES).'，默认调度频率 5 分钟、全天 24 小时运行!',1);
}else{showmsg('添加失败!'.$DB->error(),4);}
}
}

elseif($my=='ad_sys_del'){
$sysnum=intval($conf['sysnum']);
if($sysnum<=1){
showmsg('至少保留 1 个系统，无法删除!',3);
}else{
$cnt=$DB->count("select count(*) from wjob_job where sysid='{$sysnum}'");
if($cnt>0){
showmsg('系统'.htmlspecialchars($sysname[$sysnum],ENT_QUOTES).'下还有'.intval($cnt).'条任务，请先清空该系统的任务后再删除!',3);
}else{
$names=!empty($conf['sysnames'])?explode('|',$conf['sysnames']):array();
$maxs=!empty($conf['sysmax'])?explode('|',$conf['sysmax']):array();
$freqs=!empty($conf['sysfreq'])?explode('|',$conf['sysfreq']):array();
if(count($names)>=$sysnum)array_splice($names,$sysnum-1,1);
if(count($maxs)>=$sysnum)array_splice($maxs,$sysnum-1,1);
if(count($freqs)>=$sysnum)array_splice($freqs,$sysnum-1,1);
$newnum=$sysnum-1;
$ad=$DB->query("update `wjob_config` set `sysnum`=?,`sysnames`=?,`sysmax`=?,`sysfreq`=? where `id`='1'",array($newnum,implode('|',$names),implode('|',$maxs),implode('|',$freqs)));
if($ad!==false){
	@$DB->query("DELETE FROM `wjob_info` WHERE sysid='{$sysnum}'");
	showmsg('系统已删除!',1);
}else{showmsg('删除失败!'.$DB->error(),4);}
}
}
}

elseif($my=='logo'){
echo '<div class="w h"><h3>更改系统LOGO</h3></div><div class="box">';
if($_POST['s']==1){
copy($_FILES['file']['tmp_name'], ROOT.'images/logo.png');
echo "成功上传文件!<br>（可能需要清空浏览器缓存才能看到效果）";
}
echo '<br><form action="index.php?mod=admin-set&my=logo" method="POST" enctype="multipart/form-data"><label for="file"></label><input type="file" name="file" id="file" /><input type="hidden" name="s" value="1" /><br><input type="submit" class="btn btn-primary btn-block" value="确认更改LOGO" /></form><br>现在的LOGO：<br><img src="images/logo.png">';
echo '</div>';
}

elseif($my == 'bj'){
echo '<div class="w h"><h3>更改背景图片</h3></div><div class="box">';
if($_POST['s']==1){
copy($_FILES['file']['tmp_name'], ROOT.'images/b.gif');
echo "成功上传文件!<br>（可能需要清空浏览器缓存才能看到效果）";
}
echo '<br><form action="index.php?mod=admin-set&my=bj" method="POST" enctype="multipart/form-data"><label for="file"></label><input type="file" name="file" id="file" /><input type="hidden" name="s" value="1" /><br><input type="submit" class="btn btn-primary btn-block" value="确认更改背景" /></form><br>现在的背景：<br><img src="images/b.gif"><br>';
echo '</div>';
}

elseif($my == 'bj2'){
echo '<div class="w h"><h3>更改触屏版背景图片</h3></div><div class="box">';
if($_POST['s']==1){
copy($_FILES['file']['tmp_name'], ROOT.'images/fzbeijing.png');
echo "成功上传文件!<br>（可能需要清空浏览器缓存才能看到效果）";
}
echo '<br><form action="index.php?mod=admin-set&my=bj2" method="POST" enctype="multipart/form-data"><label for="file"></label><input type="file" name="file" id="file" /><input type="hidden" name="s" value="1" /><br><input type="submit" class="btn btn-primary btn-block" value="确认更改背景" /></form><br>现在的背景：<br><img src="images/fzbeijing.png"><br>';
echo '</div>';
}

elseif($my == 'info'){
echo'<div class="w h"><h3>程序信息</h3></div>';
echo'<div class="box">';
echo'程序名称：云监控<br/>当前版本：V'.(defined('VERSION_NAME')?VERSION_NAME:VERSION).' (Build '.VERSION.')';
echo'</div>';
}

elseif($my == 'help'){
echo'<div class="panel panel-primary">
<div class="panel-heading w h"><h3 class="panel-title">任务监控说明</h3></div>';
echo'<div class="panel-body box">';
if(!empty($conf['cronkey']))$ext='&key='.$conf['cronkey'];
else $ext='';
echo '推荐只使用一个统一监控入口：<br/><span class="text-ok">';
echo "<li class=\"list-group-item\">{$siteurl}cron/job.php{$ext}</li>";
echo "</span>一次请求会按各系统频率全天自动调度，无需为每个系统单独配置。<br/><br/>";
echo '<details style="margin:8px 0 14px;"><summary style="cursor:pointer;color:var(--ink-3);font-size:12px;">需要单独调试单个系统？</summary><span class="text-warn" style="display:block;margin-top:8px;">';
for($i=1;$i<=$conf['sysnum'];$i++) {
	echo "<li class=\"list-group-item\">{$siteurl}cron/job.php?sys={$i}{$ext}</li>";
}
echo "</span></details>";
echo'
监控完监控网址后即可执行任务！<br/>
<span class="text-bad">如果你的空间开启了防CC攻击，或者使用了加速乐等CDN，请将本站服务器IP:'.$_SERVER["SERVER_ADDR"].' 加入到白名单中，否则任务将无法执行。</span><br/>
推荐监控系统:<br/>
<a target="_blank" href="http://console.aliyun.com/jiankong/">http://console.aliyun.com/jiankong/</a>（需实名认证）<br/>
<a target="_blank" href="http://jk.cloud.360.cn/">http://jk.cloud.360.cn/</a><br/>
<a target="_blank" href="http://bce.baidu.com/product/bcm.html">http://bce.baidu.com/product/bcm.html</a><br/>
<span class="text-ok">要使用 30 秒频率，请用支持秒级的外部监控每 30 秒请求一次；传统 crontab 最快为每分钟（示例）：<br/>
* * * * * curl -s "'.$siteurl.'cron/job.php'.$ext.'" &gt; /dev/null</span><br/>
';
echo'</div></div>';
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