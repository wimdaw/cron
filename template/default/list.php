<?php
/*
 * 任务列表（监控核心）
 */
if(!defined('IN_CRONLITE'))exit();
if($islogin==1 && !isset($_GET['sys'])){
	header('Location: index.php?mod=user'.(isset($link)?$link:''));
	exit;
}
$title="任务列表";
include_once(TEMPLATE_ROOT."head.php");

if($islogin==1){
	if(OPEN_CRON==0){showmsg('当前站点未开启此功能。',2);exit;}
	$sysid=intval($_GET['sys']);
	if($sysid>$conf['sysnum'] || $sysid<=0)exit('参数错误！');
	$link_q=isset($link)?$link:'';
	$sysname_txt=isset($sysname[$sysid])?$sysname[$sysid]:$sysid;
	$sys_freq=isset($sysfreq[$sysid])?intval($sysfreq[$sysid]):300;

	$gls=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='{$gl}' AND sysid='{$sysid}'");
	$sys_total=$DB->count("SELECT count(*) FROM wjob_job WHERE sysid='{$sysid}'");
	$my_ok=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='{$gl}' AND sysid='{$sysid}' AND st='1'");
	$my_bad=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='{$gl}' AND sysid='{$sysid}' AND st='2'");
	$my_pause=$DB->count("SELECT count(*) FROM wjob_job WHERE lx='{$gl}' AND sysid='{$sysid}' AND zt='1'");
	$cap=isset($sysmax[$sysid])?max(1,intval($sysmax[$sysid])):120;

	$pagesize=max(1,intval($conf['pagesize']));
	$page=isset($_GET['page'])?intval($_GET['page']):1;
	if($page<1)$page=1;
	$pages=max(1,ceil($gls/$pagesize));
	if($page>$pages)$page=$pages;
	$pageu=($page-1)*$pagesize;
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=user" style="color:var(--ink-3);">监控任务</a> / 系统 <?php echo htmlspecialchars($sysname_txt,ENT_QUOTES);?></div>
    <h1>系统 <?php echo htmlspecialchars($sysname_txt,ENT_QUOTES);?> · 任务列表</h1>
    <p class="page-sub">当前系统共有 <?php echo $sys_total;?> 条任务（容量 <?php echo $cap;?>），其中你创建了 <?php echo $gls;?> 条。系统调度频率：<?php echo wj_format_interval($sys_freq);?>，24 小时运行。</p>
  </div>
  <div class="page-actions">
    <div class="dropdown">
      <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo app_icon('plus');?> 添加任务 <?php echo app_icon('chevron-down');?></button>
      <ul class="dropdown-menu dropdown-menu-right">
        <li><a href="index.php?mod=sc&my=add&sys=<?php echo $sysid.$link_q;?>"><?php echo app_icon('link');?> 添加单个网址</a></li>
        <li><a href="index.php?mod=sc&my=bulk&sys=<?php echo $sysid.$link_q;?>"><?php echo app_icon('list');?> 批量添加</a></li>
        <li><a href="index.php?mod=sc&my=upload&sys=<?php echo $sysid.$link_q;?>"><?php echo app_icon('upload');?> 从文件导入</a></li>
      </ul>
    </div>
    <div class="dropdown">
      <button class="btn btn-default dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo app_icon('sliders');?> 任务操作 <?php echo app_icon('chevron-down');?></button>
      <ul class="dropdown-menu dropdown-menu-right">
        <li><a href="index.php?mod=output&sys=<?php echo $sysid.$link_q;?>"><?php echo app_icon('download');?> 导出全部任务</a></li>
        <li><a href="index.php?mod=user<?php echo $link_q;?>"><?php echo app_icon('refresh');?> 切换监控系统</a></li>
        <li role="separator" class="divider"></li>
        <li><a href="index.php?mod=set&my=qk&sys=<?php echo $sysid.$link_q;?>" style="color:var(--bad);"><?php echo app_icon('trash');?> 清空本系统任务</a></li>
      </ul>
    </div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('activity');?></span><span class="stat-label">本系统任务</span></div>
    <div class="stat-value"><?php echo $gls;?><small>条</small></div>
    <div class="stat-extra">系统总任务 <?php echo $sys_total;?> / <?php echo $cap;?></div>
  </div>
  <div class="stat-card stat-ok">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('check');?></span><span class="stat-label">正常</span></div>
    <div class="stat-value"><?php echo $my_ok;?><small>条</small></div>
    <div class="stat-extra">最近一次检测通过</div>
  </div>
  <div class="stat-card stat-bad">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('alert');?></span><span class="stat-label">异常</span></div>
    <div class="stat-value"><?php echo $my_bad;?><small>条</small></div>
    <div class="stat-extra"><?php echo $my_bad>0?'请及时排查':'暂无异常';?></div>
  </div>
  <div class="stat-card stat-warn">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('pause');?></span><span class="stat-label">已暂停</span></div>
    <div class="stat-value"><?php echo $my_pause;?><small>条</small></div>
    <div class="stat-extra">暂停的任务不执行检测</div>
  </div>
</div>

<div class="toolbar">
  <div class="toolbar-search">
    <?php echo app_icon('search');?>
    <input type="text" class="form-control" placeholder="筛选当前页任务名称或网址" data-task-filter aria-label="筛选任务">
  </div>
  <div class="filter-chips">
    <button type="button" class="filter-chip active" data-status-filter="all">全部</button>
    <button type="button" class="filter-chip" data-status-filter="ok">正常</button>
    <button type="button" class="filter-chip" data-status-filter="bad">异常</button>
    <button type="button" class="filter-chip" data-status-filter="unknown">未检测</button>
  </div>
  <div class="toolbar-spacer"></div>
  <span style="color:var(--ink-3);font-size:11px;font-variant-numeric:tabular-nums;">第 <?php echo $page;?> / <?php echo $pages;?> 页</span>
</div>

<?php
$rs=$DB->query("SELECT * FROM wjob_job WHERE lx='{$gl}' AND sysid='{$sysid}' AND type=0 ORDER BY jobid DESC LIMIT $pageu,$pagesize");
$rows=array();
while($r=$DB->fetch($rs))$rows[]=$r;
if(count($rows)>0){
?>
<div class="data-table">
  <div class="data-head task-row">
    <span>任务名称 / 网址</span><span>监控状态</span><span>运行信息</span><span style="text-align:right;">操作</span>
  </div>
  <?php
  $i=0;
  foreach($rows as $myrow){
    $i++;
    $pagesl=$i+($page-1)*$pagesize;
    $st=isset($myrow['st'])?intval($myrow['st']):0;
    $code=isset($myrow['lastcode'])?intval($myrow['lastcode']):0;
    $rt=isset($myrow['rt'])?intval($myrow['rt']):0;
    $failn=isset($myrow['fail'])?intval($myrow['fail']):0;
    $rowStatus=$st==1?'ok':($st==2?'bad':'unknown');
    $st_txt=$st==1?'正常':($st==2?'异常':'未检测');
    $title_text=trim($myrow['mc'])!==''?$myrow['mc']:'未命名任务';
    $search_text=$title_text.' '.$myrow['url'];
  ?>
  <div class="data-row task-row" data-task-row data-status="<?php echo $rowStatus;?>" data-search="<?php echo htmlspecialchars($search_text,ENT_QUOTES);?>">
    <div class="data-row-main">
      <div class="data-title"><span class="idx"><?php echo $pagesl;?></span><span><?php echo htmlspecialchars($title_text,ENT_QUOTES);?></span>
        <?php if($myrow['zt']=='1'){?><span class="badge badge-warn">已暂停</span><?php }?>
      </div>
      <a class="data-url" href="<?php echo htmlspecialchars($myrow['url'],ENT_QUOTES);?>" target="_blank" rel="noreferrer noopener"><?php echo app_icon('link');?><span><?php echo htmlspecialchars($myrow['url'],ENT_QUOTES);?></span></a>
      <div class="data-meta">
        <span><?php echo app_icon('calendar');?> 创建于 <?php echo htmlspecialchars($myrow['timea'],ENT_QUOTES);?></span>
        <span><?php echo app_icon('refresh');?> 已执行 <?php echo intval($myrow['times']);?> 次</span>
        <?php if($myrow['usep']==1){?><span class="badge label-default">代理</span><?php }?>
        <?php if($myrow['post']==1){?><span class="badge label-default">POST</span><?php }?>
        <?php if($myrow['cookie']!=''){?><span class="badge label-default">Cookie</span><?php }?>
        <?php if($myrow['referer']!=''){?><span class="badge label-default">Referer</span><?php }?>
        <?php if($myrow['useragent']!=''){?><span class="badge label-default">UA</span><?php }?>
      </div>
    </div>
    <div class="data-col task-status">
      <span class="data-col-label">监控状态</span>
      <span class="st st-<?php echo $rowStatus;?>"><?php echo $st_txt;?></span>
      <small><?php echo $st!=0?'HTTP '.($code>0?$code:'-').($rt>0?' · '.$rt.'ms':''):'等待首次检测';?></small>
      <?php if($failn>0){?><small class="text-bad">连续失败 <?php echo $failn;?> 次</small><?php }?>
    </div>
    <div class="data-col">
      <span class="data-col-label">运行信息</span>
      <?php echo app_icon('clock');?> <?php echo htmlspecialchars($myrow['start'],ENT_QUOTES);?>:00 – <?php echo htmlspecialchars($myrow['stop'],ENT_QUOTES);?>:00
      <div class="cell-sub">上次执行 <?php echo dgmdate($myrow['timeb']);?></div>
      <?php if($myrow['pl']!=0){?><div class="cell-sub">频率 <?php echo intval($myrow['pl']);?> 秒 / 次</div><?php }?>
    </div>
    <div class="data-actions task-actions">
      <a href="index.php?mod=sc&my=edit&jobid=<?php echo intval($myrow['jobid']).$link_q;?>" class="btn btn-default btn-sm"><?php echo app_icon('edit');?> 编辑</a>
      <?php if($myrow['zt']=='1'){?>
      <a href="index.php?mod=sc&my=kq&jobid=<?php echo intval($myrow['jobid']).$link_q;?>" class="btn btn-text" title="开启运行"><?php echo app_icon('play');?> 开启</a>
      <?php }else{?>
      <a href="index.php?mod=sc&my=zt&jobid=<?php echo intval($myrow['jobid']).$link_q;?>" class="btn btn-text" title="暂停运行"><?php echo app_icon('pause');?> 暂停</a>
      <?php }?>
      <a href="index.php?mod=sc&my=del&jobid=<?php echo intval($myrow['jobid']).$link_q;?>" class="btn btn-text danger" onclick="return confirm('确定要删除此任务吗？此操作不可恢复。');" title="删除任务"><?php echo app_icon('trash');?> 删除</a>
    </div>
  </div>
  <?php }?>
</div>
<?php
	app_pagination($page,$pages,'index.php?mod=list&sys='.$sysid,$link_q);
}else{
?>
<div class="panel">
  <div class="panel-body">
    <div class="empty-state">
      <div class="empty-icon"><?php echo app_icon('activity');?></div>
      <p>这个系统还没有监控任务</p>
      <a class="btn btn-primary" href="index.php?mod=sc&my=add&sys=<?php echo $sysid.$link_q;?>"><?php echo app_icon('plus');?> 创建第一个任务</a>
    </div>
  </div>
</div>
<?php
	}
}else{
	showmsg('登录失败，可能是密码错误或者身份失效了，请<a href="index.php?mod=login">重新登录</a>！',3);
}
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>