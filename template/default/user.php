<?php
/*
 * 用户中心：选择监控系统
 */
if(!defined('IN_CRONLITE'))exit();
$title="监控任务";
include_once(TEMPLATE_ROOT."head.php");

if($islogin==1){
	$gls=$DB->count("SELECT count(*) from wjob_job WHERE lx='$gl'");
	if($row['num']!=$gls){
		$DB->query("UPDATE wjob_user SET num= '$gls' WHERE user = '$gl'");
	}
	if(OPEN_CRON==0){showmsg('当前站点未开启监控功能。',2);exit;}

	$my_ok=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='$gl' AND st='1'");
	$my_bad=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='$gl' AND st='2'");
	$my_pause=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='$gl' AND zt='1'");
	$show=explode('|',isset($conf['show'])?$conf['show']:'');
	$all_count=array();$my_count=array();
	$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job GROUP BY sysid");
	while($r=$DB->fetch($rs))$all_count[intval($r['sysid'])]=intval($r['c']);
	$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job WHERE lx='".$DB->escape($gl)."' GROUP BY sysid");
	while($r=$DB->fetch($rs))$my_count[intval($r['sysid'])]=intval($r['c']);
	$sysnum=max(1,intval($conf['sysnum']));
	$link_q=isset($link)?$link:'';
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow">Monitoring Systems</div>
    <h1>监控任务</h1>
    <p class="page-sub">选择一个任务较少的系统添加网址。每个系统独立调度，可有效分散检测压力。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=output"><?php echo app_icon('download');?> 导出任务</a>
    <a class="btn btn-primary" href="index.php?mod=list&sys=1<?php echo $link_q;?>"><?php echo app_icon('plus');?> 添加任务</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('activity');?></span><span class="stat-label">我的任务</span></div>
    <div class="stat-value"><?php echo $gls;?><small>条</small></div>
    <div class="stat-extra">分布在 <?php echo $sysnum;?> 个监控系统中</div>
  </div>
  <div class="stat-card stat-ok">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('check');?></span><span class="stat-label">正常运行</span></div>
    <div class="stat-value"><?php echo $my_ok;?><small>条</small></div>
    <div class="stat-extra">状态码与响应正常</div>
  </div>
  <div class="stat-card stat-bad">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('alert');?></span><span class="stat-label">异常任务</span></div>
    <div class="stat-value"><?php echo $my_bad;?><small>条</small></div>
    <div class="stat-extra"><?php echo $my_bad>0?'请检查目标站点':'暂无异常';?></div>
  </div>
  <div class="stat-card stat-warn">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('pause');?></span><span class="stat-label">已暂停</span></div>
    <div class="stat-value"><?php echo $my_pause;?><small>条</small></div>
    <div class="stat-extra">暂停的任务不会执行检测</div>
  </div>
</div>

<div class="dash-grid">
  <div class="dash-main">
    <section class="panel panel-compact">
      <div class="panel-heading">
        <h3 class="panel-title"><?php echo app_icon('server');?> 选择监控系统</h3>
        <span style="margin-left:auto;color:var(--ink-3);font-size:11px;">共 <?php echo $sysnum;?> 个系统</span>
      </div>
      <div class="panel-body">
        <div class="system-overview">
        <?php for($i=1;$i<=$sysnum;$i++){
          $total=isset($all_count[$i])?$all_count[$i]:0;
          $mine=isset($my_count[$i])?$my_count[$i]:0;
          $cap=isset($sysmax[$i])?max(1,intval($sysmax[$i])):120;
          $pct=min(100,round($total/$cap*100));
          $tone=$pct>=100?'capacity-full':($pct>=80?'capacity-tight':'');
          $bar=$pct>=100?'is-full':($pct>=80?'is-warm':'');
          $freq=isset($show[$i-1])&&trim($show[$i-1])!==''?trim($show[$i-1]):'按计划巡检';
          $sf=isset($sysfreq[$i])?intval($sysfreq[$i]):300;
        ?>
        <a class="system-card <?php echo $tone;?>" href="index.php?mod=list&sys=<?php echo $i.$link_q;?>">
          <div class="system-card-top">
            <span class="system-orb"><?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span>
            <span class="system-info">
              <span class="system-name"><span>系统 <?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span><?php if($pct>=100){?><span class="badge badge-bad">已满</span><?php }?></span>
              <span class="system-sub"><?php echo app_icon('clock');?> 系统频率 <?php echo wj_format_interval($sf);?> · 24 小时</span>
            </span>
            <span class="system-arrow"><?php echo app_icon('arrow-right');?></span>
          </div>
          <div class="system-foot"><span>全网任务 <span class="system-count"><?php echo $total;?>/<?php echo $cap;?></span></span><span>我的 <span class="system-count"><?php echo $mine;?></span> 条</span></div>
          <div class="capacity-bar"><span class="<?php echo $bar;?>" style="width:<?php echo $pct;?>%"></span></div>
        </a>
        <?php }?>
        </div>
      </div>
    </section>
  </div>

  <div class="dash-side">
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('sparkles');?> 快捷操作</h3></div>
      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-link" href="index.php?mod=output"><?php echo app_icon('download');?> 导出任务</a>
          <a class="quick-link" href="index.php?mod=set&my=mail"><?php echo app_icon('mail');?> 告警邮箱</a>
          <a class="quick-link" href="index.php?mod=userinfo"><?php echo app_icon('user');?> 个人资料</a>
          <a class="quick-link" href="index.php?mod=set&my=mm"><?php echo app_icon('lock');?> 修改密码</a>
        </div>
      </div>
    </section>

    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('info');?> 使用提示</h3></div>
      <div class="panel-body">
        <ol class="notice-list">
          <li>优先选择「任务较少」的系统，检测更稳定。</li>
          <li>添加任务后请确认邮箱已绑定，才能收到告警。</li>
          <li>需要登录态或代理的站点，可在任务高级设置中配置。</li>
          <li>暂停任务会停止检测，但不会删除任务数据。</li>
        </ol>
      </div>
    </section>

    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('wifi');?> 运行状态</h3></div>
      <div class="panel-body">
        <div class="kv-list">
          <div class="kv-row"><span class="kv-key">监控引擎</span><span class="kv-val"><span class="st st-ok">运行中</span></span></div>
          <div class="kv-row"><span class="kv-key">全站任务</span><span class="kv-val"><strong><?php echo intval($zongs);?></strong> 条</span></div>
          <div class="kv-row"><span class="kv-key">上次运行</span><span class="kv-val"><?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'-';?></span></div>
          <div class="kv-row"><span class="kv-key">当前时间</span><span class="kv-val"><?php echo htmlspecialchars($date,ENT_QUOTES);?></span></div>
        </div>
      </div>
    </section>
  </div>
</div>
<?php
}else{
	showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>