<?php
/*
　*　登录文件
*/
if(!defined('IN_CRONLITE'))exit();
$title="登录";
include_once(TEMPLATE_ROOT."head.php");

if($islogin==1){
	showlogin();
}else{
?>
<div class="auth-layout">
  <aside class="auth-aside">
    <span class="hero-pill"><span class="pulse-dot"></span> Secure access · 安全登录</span>
    <h1>欢迎回来，<br><span class="grad">继续守护你的网站。</span></h1>
    <p>登录云监控控制台，查看任务状态、响应耗时与异常告警，随时掌握每一个站点的可用性。</p>
    <ul class="auth-points">
      <li><span class="point-icon"><?php echo app_icon('activity');?></span><span>任务状态与 HTTP 响应耗时实时可见</span></li>
      <li><span class="point-icon"><?php echo app_icon('bell');?></span><span>异常与恢复通知直达告警邮箱</span></li>
      <li><span class="point-icon"><?php echo app_icon('shield');?></span><span>登录凭据加密存储，支持 30 天免登录</span></li>
    </ul>
    <div class="auth-quote"><strong>稳定监测，及时告警。</strong><br>把「网站是否在线」交给系统，把时间留给更重要的事。</div>
  </aside>
  <div class="auth-page-card">
    <?php showlogin();?>
  </div>
</div>
<?php
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>