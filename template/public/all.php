<?php
//运行日志与全站统计
if(!defined('IN_CRONLITE'))exit();
$title="运行日志";
include_once(TEMPLATE_ROOT."head.php");

$sysnum=max(1,intval($conf['sysnum']));
$load=function_exists('sys_getloadavg')?sys_getloadavg():false;
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow">System Insights</div>
    <h1>运行日志</h1>
    <p class="page-sub">全站监控任务、各系统执行状态与服务器负载概览。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="<?php echo $islogin==1?'index.php?mod=index':'index.php';?>"><?php echo app_icon('dashboard');?> 返回<?php echo $islogin==1?'控制台':'首页';?></a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card stat-info">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('users');?></span><span class="stat-label">注册用户</span></div>
    <div class="stat-value"><?php echo intval($users);?><small>人</small></div>
    <div class="stat-extra">全站累计用户</div>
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
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('clock');?></span><span class="stat-label">当前时间</span></div>
    <div class="stat-value" style="font-size:17px;line-height:1.3;"><?php echo htmlspecialchars($date,ENT_QUOTES);?></div>
    <div class="stat-extra">服务器本地时间</div>
  </div>
</div>

<div class="dash-grid">
  <div class="dash-main">
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('server');?> 各系统运行情况</h3></div>
      <div class="panel-body">
        <div class="system-grid">
          <?php for($i=1;$i<=$sysnum;$i++){
            $all_sys=$DB->count("SELECT count(*) FROM wjob_job WHERE sysid='$i'");
            $info_sys=$DB->get_row("SELECT last FROM wjob_info WHERE sysid='$i' LIMIT 1");
            $last=is_array($info_sys)&&!empty($info_sys['last'])?$info_sys['last']:'等待首次运行';
          ?>
          <a class="system-card" href="<?php echo $islogin==1?'index.php?mod=list&sys='.$i:'index.php?mod=login';?>">
            <div class="system-card-top">
              <span class="system-orb"><?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span>
              <span class="system-info">
                <span class="system-name"><span>系统 <?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span></span>
                <span class="system-sub">上次运行 <?php echo htmlspecialchars($last,ENT_QUOTES);?></span>
              </span>
              <span class="system-arrow"><?php echo app_icon('chevron');?></span>
            </div>
            <div class="system-foot"><span>任务数 <span class="system-count"><?php echo $all_sys;?></span></span><span><span class="st st-ok">运行中</span></span></div>
          </a>
          <?php }?>
        </div>
      </div>
    </section>
  </div>

  <div class="dash-side">
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('bolt');?> 全局运行日志</h3></div>
      <div class="panel-body">
        <div class="kv-list">
          <div class="kv-row"><span class="kv-key">任务总数</span><span class="kv-val"><strong><?php echo intval($zongs);?></strong> 条</span></div>
          <div class="kv-row"><span class="kv-key">累计运行</span><span class="kv-val"><strong><?php echo intval($info['times']);?></strong> 次</span></div>
          <div class="kv-row"><span class="kv-key">上次运行</span><span class="kv-val"><?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'-';?></span></div>
          <div class="kv-row"><span class="kv-key">当前时间</span><span class="kv-val"><?php echo htmlspecialchars($date,ENT_QUOTES);?></span></div>
        </div>
      </div>
    </section>

    <?php if($load){?>
    <section class="panel panel-compact">
      <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('activity');?> 服务器负载</h3></div>
      <div class="panel-body">
        <div class="meter">
          <div class="meter-item"><b><?php echo round($load[0],2);?></b><span>1 分钟</span></div>
          <div class="meter-item"><b><?php echo round($load[1],2);?></b><span>5 分钟</span></div>
          <div class="meter-item"><b><?php echo round($load[2],2);?></b><span>15 分钟</span></div>
        </div>
      </div>
    </section>
    <?php }?>
  </div>
</div>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>