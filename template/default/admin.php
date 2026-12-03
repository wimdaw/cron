<?php
/*
 * 后台管理首页
 */
if(!defined('IN_CRONLITE'))exit();

if(isset($_GET['type'])){
	if($_GET['type']=='user')
		exit('<script>window.location.href="index.php?mod=admin-user&kw='.urlencode(isset($_GET['kw'])?$_GET['kw']:'').'";</script>');
	elseif($_GET['type']=='job')
		exit('<script>window.location.href="index.php?mod=admin-job&kw='.urlencode(isset($_GET['kw'])?$_GET['kw']:'').'";</script>');
	elseif($_GET['type']=='qq')
		exit('<script>window.location.href="index.php?mod=qqlist&super=1&qq='.urlencode(isset($_GET['kw'])?$_GET['kw']:'').'";</script>');
}

$title="后台管理";
include_once(TEMPLATE_ROOT."head.php");

if($isadmin==1){
	$sysnum=max(1,intval($conf['sysnum']));
	$alert_on=!empty($conf['alert_enable']);
	$mail_ok=(!empty($conf['mail_stmp'])&&!empty($conf['mail_name']));
	$load=false;
	if(function_exists('sys_getloadavg'))$load=sys_getloadavg();
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow">Administration</div>
    <h1>后台管理</h1>
    <p class="page-sub">管理站点用户、监控任务与系统配置。当前以管理员身份登录。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=admin-check"><?php echo app_icon('shield');?> 环境自检</a>
    <a class="btn btn-primary" href="index.php?mod=admin-job"><?php echo app_icon('activity');?> 任务管理</a>
  </div>
</div>

<section class="panel panel-compact" style="margin-bottom:18px;">
  <div class="panel-body" style="padding:14px;">
    <form class="admin-search" action="index.php" method="get">
      <input type="hidden" name="mod" value="admin">
      <?php echo app_icon('search');?>
      <input type="text" class="form-control" name="kw" placeholder="搜索用户或任务网址…" aria-label="搜索内容">
      <label class="radio-inline"><input type="radio" name="type" value="user" checked> 用户</label>
      <label class="radio-inline"><input type="radio" name="type" value="job"> 任务</label>
      <button type="submit" class="btn btn-default btn-sm">开始搜索</button>
    </form>
  </div>
</section>

<div class="stat-grid">
  <div class="stat-card stat-info">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('users');?></span><span class="stat-label">注册用户</span></div>
    <div class="stat-value"><?php echo intval($users);?><small>人</small></div>
    <div class="stat-extra"><a href="index.php?mod=admin-user">管理用户 <?php echo app_icon('arrow-right');?></a></div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('activity');?></span><span class="stat-label">监控任务</span></div>
    <div class="stat-value"><?php echo intval($zongs);?><small>条</small></div>
    <div class="stat-extra">分布在 <?php echo $sysnum;?> 个系统</div>
  </div>
  <div class="stat-card stat-ok">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('bolt');?></span><span class="stat-label">累计检测</span></div>
    <div class="stat-value"><?php echo intval($info['times']);?><small>次</small></div>
    <div class="stat-extra">上次运行 <?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'-';?></div>
  </div>
  <div class="stat-card stat-warn">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('bell');?></span><span class="stat-label">告警状态</span></div>
    <div class="stat-value" style="font-size:22px;"><?php echo $alert_on?'已开启':'已关闭';?></div>
    <div class="stat-extra"><?php echo $mail_ok?'发信邮箱已配置':'<span class="text-bad">发信邮箱未配置</span>';?></div>
  </div>
</div>

<div class="dash-grid">
  <div class="dash-main">
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('database');?> 内容管理</h3></div>
      <div class="panel-body">
        <div class="shortcut-grid">
          <a class="shortcut-card" href="index.php?mod=admin-user">
            <span class="shortcut-icon"><?php echo app_icon('users');?></span>
            <span><span class="shortcut-title">用户与组</span><span class="shortcut-desc">用户、用户组与监控权限</span></span>
            <span class="shortcut-arrow"><?php echo app_icon('chevron');?></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-job">
            <span class="shortcut-icon"><?php echo app_icon('activity');?></span>
            <span><span class="shortcut-title">任务数据管理</span><span class="shortcut-desc">全部监控任务与状态</span></span>
            <span class="shortcut-arrow"><?php echo app_icon('chevron');?></span>
          </a>

          <a class="shortcut-card" href="index.php?mod=all">
            <span class="shortcut-icon"><?php echo app_icon('list');?></span>
            <span><span class="shortcut-title">运行日志与统计</span><span class="shortcut-desc">执行次数与系统负载</span></span>
            <span class="shortcut-arrow"><?php echo app_icon('chevron');?></span>
          </a>
        </div>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line);">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span style="color:var(--ink-3);font-size:10.5px;font-weight:650;letter-spacing:.08em;text-transform:uppercase;">按系统查看</span>
            <?php for($i=1;$i<=$sysnum;$i++){?>
            <a class="system-chip" href="index.php?mod=admin-job&sys=<?php echo $i;?>"><?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></a>
            <?php }?>
          </div>
        </div>
      </div>
    </section>

    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('sliders');?> 系统设置</h3></div>
      <div class="panel-body">
        <div class="shortcut-grid">
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_config">
            <span class="shortcut-icon"><?php echo app_icon('settings');?></span>
            <span><span class="shortcut-title">网站信息配置</span><span class="shortcut-desc">站点名称、注册与分页</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_sys">
            <span class="shortcut-icon"><?php echo app_icon('server');?></span>
            <span><span class="shortcut-title">系统管理</span><span class="shortcut-desc">添加、重命名、删除系统</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_rw">
            <span class="shortcut-icon stat-warn"><?php echo app_icon('refresh');?></span>
            <span><span class="shortcut-title">任务运行配置</span><span class="shortcut-desc">频率、线程与循环参数</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_alert">
            <span class="shortcut-icon stat-ok"><?php echo app_icon('bell');?></span>
            <span><span class="shortcut-title">监控告警设置</span><span class="shortcut-desc">开关、阈值与间隔</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_mail">
            <span class="shortcut-icon"><?php echo app_icon('mail');?></span>
            <span><span class="shortcut-title">发信邮箱配置</span><span class="shortcut-desc">SMTP 与测试邮件</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_mailrate">
            <span class="shortcut-icon"><?php echo app_icon('filter');?></span>
            <span><span class="shortcut-title">发信限流设置</span><span class="shortcut-desc">全站与单 IP 上限</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_gg">
            <span class="shortcut-icon"><?php echo app_icon('bell');?></span>
            <span><span class="shortcut-title">广告与公告</span><span class="shortcut-desc">首页公告栏内容</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=set_css">
            <span class="shortcut-icon"><?php echo app_icon('sparkles');?></span>
            <span><span class="shortcut-title">外观设置</span><span class="shortcut-desc">主题与品牌资源</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-set&my=help">
            <span class="shortcut-icon"><?php echo app_icon('book');?></span>
            <span><span class="shortcut-title">任务监控说明</span><span class="shortcut-desc">定时入口与部署提示</span></span>
          </a>
          <a class="shortcut-card" href="index.php?mod=admin-update">
            <span class="shortcut-icon"><?php echo app_icon('refresh');?></span>
            <span><span class="shortcut-title">版本更新</span><span class="shortcut-desc">检查 Release、备份并更新</span></span>
          </a>
        </div>
      </div>
    </section>
  </div>

  <div class="dash-side">
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('wifi');?> 运行状态</h3></div>
      <div class="panel-body">
        <div class="kv-list">
          <div class="kv-row"><span class="kv-key">监控引擎</span><span class="kv-val"><span class="st st-ok">运行中</span></span></div>
          <div class="kv-row"><span class="kv-key">上次运行</span><span class="kv-val"><strong><?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'-';?></strong></span></div>
          <div class="kv-row"><span class="kv-key">当前时间</span><span class="kv-val"><?php echo htmlspecialchars($date,ENT_QUOTES);?></span></div>
          <?php if($load){?>
          <div class="kv-row"><span class="kv-key">系统负载</span><span class="kv-val"><?php echo round($load[0],2);?> / <?php echo round($load[1],2);?> / <?php echo round($load[2],2);?></span></div>
          <?php }?>
          <div class="kv-row"><span class="kv-key">发信限流</span><span class="kv-val"><?php echo intval(isset($conf['mail_rate_global'])?$conf['mail_rate_global']:60);?> 封 / <?php echo intval(isset($conf['mail_rate_window'])?$conf['mail_rate_window']:3600);?> 秒</span></div>
        </div>
      </div>
    </section>

    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('trash');?> 清空与维护</h3></div>
      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-link" href="index.php?mod=admin-upuser"><?php echo app_icon('refresh');?> 刷新任务数</a>
          <a class="quick-link" href="index.php?mod=admin-clear&my=users"><?php echo app_icon('users');?> 无任务用户</a>
          <a class="quick-link danger" href="index.php?mod=admin-clear&my=jobs"><?php echo app_icon('trash');?> 全部任务</a>
          <a class="quick-link danger" href="index.php?mod=admin-clear&my=sysall"><?php echo app_icon('alert');?> 全站数据</a>
        </div>
      </div>
    </section>

    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('shield');?> 安全建议</h3></div>
      <div class="panel-body">
        <ol class="notice-list">
          <li>上线后删除或改名 <code>install</code> 目录。</li>
          <li>为定时入口设置 <code>cronkey</code>。</li>
          <li>定期备份数据库与 <code>config.php</code>。</li>
          <li>保持 PHP 与依赖扩展为受支持版本。</li>
        </ol>
        <a class="btn btn-default btn-block btn-sm" href="index.php?mod=admin-check" style="margin-top:13px;"><?php echo app_icon('shield');?> 运行环境自检</a>
      </div>
    </section>
  </div>
</div>
<?php
}else{
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>