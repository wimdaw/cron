<?php
if(!defined('IN_CRONLITE'))exit();
$title="首页";
include_once(TEMPLATE_ROOT."head.php");

$gg=isset($conf['gg'])?trim($conf['gg']):'';
$sysnum=max(1,intval($conf['sysnum']));
$show=explode('|',isset($conf['show'])?$conf['show']:'');
$hour=intval(date('G'));
if($hour<5)$greet='夜深了';
elseif($hour<9)$greet='早上好';
elseif($hour<12)$greet='上午好';
elseif($hour<14)$greet='中午好';
elseif($hour<18)$greet='下午好';
else $greet='晚上好';
$week=array('日','一','二','三','四','五','六');
$date_cn=date('n月j日').' · 星期'.$week[intval(date('w'))];

if($islogin!=1){
?>
<div class="home-stack guest-home">
  <?php if($gg!==''){?>
  <div class="guest-announce">
    <?php echo app_icon('bell');?>
    <div><strong>站点公告</strong><?php echo $gg;?></div>
  </div>
  <?php }?>

  <section class="hero">
    <div class="hero-copy">
      <span class="hero-pill"><span class="pulse-dot"></span> Uptime Monitoring · 实时可用性监控</span>
      <h1>让每一个网站，<br><span class="grad">始终在线。</span></h1>
      <p class="hero-lead">按小时段与秒级频率持续巡检你的网址，记录 HTTP 状态与响应耗时；连续失败时自动发送邮件告警，让问题在用户发现之前被看见。</p>
      <div class="hero-actions">
        <a href="index.php?mod=reg" class="btn btn-primary btn-lg">开始免费监控 <?php echo app_icon('arrow-right');?></a>
        <a href="#features" class="btn btn-default btn-lg">了解功能</a>
      </div>
      <div class="hero-proof">
        <div class="avatars">
          <span class="avatar">A</span><span class="avatar">M</span><span class="avatar">K</span><span class="avatar">+</span>
        </div>
        <span>已有 <strong><?php echo intval($users);?></strong> 位用户，正在守护 <strong><?php echo intval($zongs);?></strong> 个监控任务</span>
      </div>
    </div>
    <div class="hero-visual">
      <?php showlogin();?>
    </div>
  </section>

  <section class="landing-stats" id="stats" aria-label="站点运行数据">
    <div class="landing-stat"><b><?php echo intval($users);?></b><span>注册用户</span></div>
    <div class="landing-stat"><b><?php echo intval($zongs);?></b><span>监控任务</span></div>
    <div class="landing-stat"><b><?php echo intval($info['times']);?></b><span>累计检测次数</span></div>
    <div class="landing-stat"><b><?php echo $sysnum;?></b><span>独立监控系统</span></div>
  </section>

  <section class="landing-section" id="features">
    <div class="landing-section-head">
      <div class="kicker">Built for reliability</div>
      <h2>把「网站是否在线」这件事，做扎实。</h2>
      <p>从定时访问、状态记录到异常告警，一条完整的可用性监控链路。</p>
    </div>
    <div class="feature-grid">
      <article class="feature-card">
        <div class="feature-icon"><?php echo app_icon('activity');?></div>
        <h3>定时巡检</h3>
        <p>自定义运行时段与频率，系统按计划访问网址并记录 HTTP 状态码与响应耗时。</p>
      </article>
      <article class="feature-card">
        <div class="feature-icon"><?php echo app_icon('bell');?></div>
        <h3>异常告警</h3>
        <p>连续失败达到阈值后自动发送邮件，恢复正常时也会收到通知，并避免重复轰炸。</p>
      </article>
      <article class="feature-card">
        <div class="feature-icon"><?php echo app_icon('server');?></div>
        <h3>多系统分流</h3>
        <p>任务按多个独立系统分片调度，单点压力更小，容量与状态一目了然。</p>
      </article>
      <article class="feature-card wide">
        <div class="feature-icon"><?php echo app_icon('sliders');?></div>
        <h3>高级请求模拟，覆盖真实场景</h3>
        <p>需要登录、鉴权或特定网络环境的站点，也可以被准确监测。</p>
        <ul class="feature-list">
          <li><?php echo app_icon('check');?> 代理 IP</li>
          <li><?php echo app_icon('check');?> POST 数据</li>
          <li><?php echo app_icon('check');?> Cookie</li>
          <li><?php echo app_icon('check');?> Referer 来源</li>
          <li><?php echo app_icon('check');?> 自定义 User-Agent</li>
          <li><?php echo app_icon('check');?> 批量导入与导出</li>
        </ul>
      </article>
      <article class="feature-card">
        <div class="feature-icon"><?php echo app_icon('shield');?></div>
        <h3>清晰、可追溯</h3>
        <p>每次检测都有状态、耗时与失败次数记录，排障时不再靠猜。</p>
      </article>
    </div>
  </section>

  <section class="landing-section" id="how">
    <div class="landing-section-head">
      <div class="kicker">Three steps</div>
      <h2>三步开始你的第一项监控</h2>
      <p>无需部署探针，也不需要改动目标站点。</p>
    </div>
    <div class="how-grid">
      <article class="how-card"><div class="how-num">01</div><h3>创建任务</h3><p>填写网址、运行时段与检测频率，可选配置代理、Cookie 等高级参数。</p></article>
      <article class="how-card"><div class="how-num">02</div><h3>持续巡检</h3><p>系统按计划自动访问并记录状态码、响应耗时与连续失败次数。</p></article>
      <article class="how-card"><div class="how-num">03</div><h3>及时告警</h3><p>异常达到阈值后邮件通知你，恢复时同样会收到提醒。</p></article>
    </div>
  </section>

  <section class="cta-band">
    <h2>把网站的「在线状态」，交给云监控。</h2>
    <p>免费注册，几分钟内完成第一条监控任务。</p>
    <a href="index.php?mod=reg" class="btn btn-lg">立即创建账号 <?php echo app_icon('arrow-right');?></a>
  </section>
</div>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
exit;
}

/* ------------------------------------------------------------------
 * 登录后：控制台仪表盘
 * ------------------------------------------------------------------ */
$my_total=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='".$DB->escape($gl)."'");
$my_ok=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='".$DB->escape($gl)."' AND st='1'");
$my_bad=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='".$DB->escape($gl)."' AND st='2'");
$my_pause=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='".$DB->escape($gl)."' AND zt='1'");

$all_count=array();$my_count=array();
$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job GROUP BY sysid");
while($r=$DB->fetch($rs))$all_count[intval($r['sysid'])]=intval($r['c']);
$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job WHERE lx='".$DB->escape($gl)."' GROUP BY sysid");
while($r=$DB->fetch($rs))$my_count[intval($r['sysid'])]=intval($r['c']);

$recent=array();
$rs=$DB->query("SELECT * FROM wjob_job WHERE lx='".$DB->escape($gl)."' ORDER BY timeb DESC, jobid DESC LIMIT 4");
while($r=$DB->fetch($rs))$recent[]=$r;

$load=false;
if(function_exists('sys_getloadavg'))$load=sys_getloadavg();
?>
<div class="dashboard">
  <section class="dash-hero">
    <div class="dash-hero-copy">
      <span class="live-pill"><span class="pulse-dot"></span> Live monitoring · <?php echo $date_cn;?></span>
      <h1><?php echo $greet;?>，<span><?php echo htmlspecialchars($row['user'],ENT_QUOTES);?></span></h1>
      <p><?php echo $my_total>0?'你有 '.$my_total.' 个监控任务正在持续巡检。':'还没有监控任务，创建第一条任务开始守护你的网站。';?> 最近一次系统运行于 <?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'等待首次检测';?>。</p>
      <div class="dash-hero-actions">
        <a href="index.php?mod=user" class="btn btn-primary"><?php echo app_icon('plus');?> 新建监控任务</a>
        <a href="index.php?mod=all" class="btn btn-glass"><?php echo app_icon('list');?> 查看运行日志</a>
      </div>
    </div>
    <div class="hero-metrics">
      <div class="hero-metric"><span>我的任务</span><strong><?php echo $my_total;?><small>个</small></strong></div>
      <div class="hero-metric"><span>正常运行</span><strong><?php echo $my_ok;?><small>个</small></strong></div>
      <div class="hero-metric"><span>待处理</span><strong><?php echo $my_bad;?><small>个</small></strong></div>
      <div class="hero-metric"><span>监控系统</span><strong><?php echo $sysnum;?><small>个</small></strong></div>
      <div class="hero-metric wide"><span class="mini-ring"></span><div><span><?php echo $my_bad==0?'全部监控系统运行正常':'有任务需要关注';?></span><strong><?php echo $my_bad==0?'No incidents · 状态平稳':'请前往任务列表查看异常详情';?></strong></div></div>
    </div>
  </section>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-top"><span class="stat-icon"><?php echo app_icon('activity');?></span><span class="stat-label">我的监控任务</span></div>
      <div class="stat-value"><?php echo $my_total;?><small>条</small></div>
      <div class="stat-extra"><?php echo app_icon('check');?> 其中 <?php echo $my_ok;?> 条正常运行</div>
    </div>
    <div class="stat-card stat-bad">
      <div class="stat-top"><span class="stat-icon"><?php echo app_icon('alert');?></span><span class="stat-label">异常任务</span></div>
      <div class="stat-value"><?php echo $my_bad;?><small>条</small></div>
      <div class="stat-extra"><?php if($my_bad>0){?><span class="text-bad">建议尽快检查</span><?php }else{?><span class="text-ok">暂无需处理</span><?php }?></div>
    </div>
    <div class="stat-card stat-info">
      <div class="stat-top"><span class="stat-icon"><?php echo app_icon('globe');?></span><span class="stat-label">全站任务</span></div>
      <div class="stat-value"><?php echo intval($zongs);?><small>条</small></div>
      <div class="stat-extra"><?php echo intval($users);?> 位用户共同使用</div>
    </div>
    <div class="stat-card stat-ok">
      <div class="stat-top"><span class="stat-icon"><?php echo app_icon('bolt');?></span><span class="stat-label">累计检测</span></div>
      <div class="stat-value"><?php echo intval($info['times']);?><small>次</small></div>
      <div class="stat-extra">上次运行 <?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'-';?></div>
    </div>
  </div>

  <div class="dash-grid">
    <div class="dash-main">
      <section class="panel panel-compact">
        <div class="panel-heading">
          <h3 class="panel-title"><?php echo app_icon('server');?> 监控系统</h3>
          <a href="index.php?mod=user" style="margin-left:auto;font-size:12px;font-weight:600;">管理任务 <?php echo app_icon('arrow-right');?></a>
        </div>
        <div class="panel-body">
          <div class="system-grid">
            <?php for($i=1;$i<=$sysnum;$i++){
              $total=isset($all_count[$i])?$all_count[$i]:0;
              $mine=isset($my_count[$i])?$my_count[$i]:0;
              $cap=isset($sysmax[$i])?max(1,intval($sysmax[$i])):120;
              $pct=min(100,round($total/$cap*100));
              $tone=$pct>=100?'capacity-full':($pct>=80?'capacity-tight':'');
              $bar=$pct>=100?'is-full':($pct>=80?'is-warm':'');
            ?>
            <a class="system-card <?php echo $tone;?>" href="index.php?mod=list&sys=<?php echo $i;?><?php echo isset($link)?$link:'';?>">
              <div class="system-card-top">
                <span class="system-orb"><?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span>
                <span class="system-info">
                  <span class="system-name"><span>系统 <?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></span></span>
                  <span class="system-sub"><?php echo isset($show[$i-1])&&trim($show[$i-1])!==''?htmlspecialchars(trim($show[$i-1]),ENT_QUOTES):'按计划巡检';?></span>
                </span>
                <span class="system-arrow"><?php echo app_icon('chevron');?></span>
              </div>
              <div class="system-foot"><span>全网 <span class="system-count"><?php echo $total;?>/<?php echo $cap;?></span></span><span>我的 <?php echo $mine;?> 条</span></div>
              <div class="capacity-bar"><span class="<?php echo $bar;?>" style="width:<?php echo $pct;?>%"></span></div>
            </a>
            <?php }?>
          </div>
        </div>
      </section>

      <section class="panel panel-compact">
        <div class="panel-heading">
          <h3 class="panel-title"><?php echo app_icon('clock');?> 最近任务</h3>
          <a href="index.php?mod=user" style="margin-left:auto;font-size:12px;font-weight:600;">全部任务 <?php echo app_icon('arrow-right');?></a>
        </div>
        <div class="panel-body">
          <?php if(count($recent)>0){?>
          <div class="recent-list">
            <?php foreach($recent as $r){
              $st=intval(isset($r['st'])?$r['st']:0);
              $cls=$st==1?'ok':($st==2?'bad':'unknown');
              $label=$st==1?'正常':($st==2?'异常':'未检测');
            ?>
            <a class="recent-item" href="index.php?mod=sc&my=edit&jobid=<?php echo intval($r['jobid']);?>&sys=<?php echo intval($r['sysid']);?>">
              <span class="recent-dot <?php echo $cls;?>"></span>
              <span class="recent-copy">
                <strong><?php echo htmlspecialchars($r['mc'],ENT_QUOTES);?></strong>
                <small><?php echo htmlspecialchars($r['url'],ENT_QUOTES);?></small>
              </span>
              <span class="recent-side">
                <span class="st st-<?php echo $cls==='ok'?'ok':($cls==='bad'?'bad':'unknown');?>"><?php echo $label;?></span>
                <small>HTTP <?php echo intval($r['lastcode'])>0?intval($r['lastcode']):'-';?> · <?php echo intval($r['rt']);?>ms</small>
              </span>
            </a>
            <?php }?>
          </div>
          <?php }else{?>
          <div class="empty-state" style="padding:34px 12px;">
            <div class="empty-icon"><?php echo app_icon('activity');?></div>
            <p>还没有监控任务，先创建第一条吧</p>
            <a class="btn btn-primary btn-sm" href="index.php?mod=user">创建监控任务</a>
          </div>
          <?php }?>
        </div>
      </section>
    </div>

    <div class="dash-side">
      <?php if($gg!==''){?>
      <section class="panel panel-compact">
        <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('bell');?> 站点公告</h3></div>
        <div class="panel-body" style="font-size:12.5px;color:var(--ink-2);line-height:1.8;"><?php echo $gg;?></div>
      </section>
      <?php }?>

      <section class="panel panel-compact">
        <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('sparkles');?> 快捷操作</h3></div>
        <div class="panel-body">
          <div class="quick-grid">
            <a class="quick-link" href="index.php?mod=user"><?php echo app_icon('plus');?> 任务管理</a>
            <a class="quick-link" href="index.php?mod=output"><?php echo app_icon('download');?> 导出任务</a>
            <a class="quick-link" href="index.php?mod=set&my=mail"><?php echo app_icon('mail');?> 告警邮箱</a>
            <a class="quick-link" href="index.php?mod=userinfo"><?php echo app_icon('user');?> 个人资料</a>
            <?php if($isadmin==1){?>
            <a class="quick-link" href="index.php?mod=admin"><?php echo app_icon('shield');?> 后台管理</a>
            <?php }?>
            <a class="quick-link danger" href="index.php?my=loginout"><?php echo app_icon('logout');?> 退出登录</a>
          </div>
        </div>
      </section>

      <section class="panel panel-compact">
        <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('wifi');?> 运行状态</h3></div>
        <div class="panel-body">
          <div class="kv-list">
            <div class="kv-row"><span class="kv-key">监控引擎</span><span class="kv-val"><span class="st st-ok">运行中</span></span></div>
            <div class="kv-row"><span class="kv-key">上次运行</span><span class="kv-val"><strong><?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'等待首次检测';?></strong></span></div>
            <div class="kv-row"><span class="kv-key">当前时间</span><span class="kv-val"><?php echo htmlspecialchars($date,ENT_QUOTES);?></span></div>
            <?php if($load){?>
            <div class="kv-row"><span class="kv-key">系统负载</span><span class="kv-val"><?php echo round($load[0],2);?> / <?php echo round($load[1],2);?> / <?php echo round($load[2],2);?></span></div>
            <?php }?>
            <div class="kv-row"><span class="kv-key">已暂停任务</span><span class="kv-val"><?php echo $my_pause;?> 条</span></div>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>