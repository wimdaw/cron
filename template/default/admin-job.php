<?php
if(!defined('IN_CRONLITE'))exit();
$title="任务数据管理";
include_once(TEMPLATE_ROOT."head.php");

$sysid=isset($_GET['sys'])?intval($_GET['sys']):null;

if($isadmin!=1){
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

$kw=isset($_GET['kw'])?trim($_GET['kw']):'';
$sql=' 1';
$link='';
$rownum='';
if($kw!==''){
	$kw_db=daddslashes($kw);
	$sql=" `url` LIKE '%{$kw_db}%'";
	$link='&kw='.urlencode($kw);
	$rownum='包含 “'.htmlspecialchars($kw,ENT_QUOTES).'” 的';
	if($sysid!==null){$sql.=" AND sysid='{$sysid}'";$link.='&sys='.$sysid;}
}elseif($sysid!==null){
	if($sysid<=0||$sysid>$conf['sysnum'])$sysid=null;
	else {$sql=" sysid='{$sysid}'";$link='&sys='.$sysid;$rownum='系统'.htmlspecialchars($sysname[$sysid],ENT_QUOTES).'下共有';}
}

$numrows=$DB->count("SELECT count(*) FROM wjob_job WHERE".$sql);
$pagesize=max(1,intval($conf['pagesize']));
$pages=max(1,ceil($numrows/$pagesize));
$page=isset($_GET['page'])?max(1,intval($_GET['page'])):1;
if($page>$pages)$page=$pages;
$offset=$pagesize*($page-1);
$sysnum=max(1,intval($conf['sysnum']));
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=admin" style="color:var(--ink-3);">后台管理</a> / 任务</div>
    <h1>任务数据管理</h1>
    <p class="page-sub"><?php echo $rownum!==''?$rownum:$rownum;?> <?php echo $numrows;?> 条任务 · 全站共 <?php echo intval($zongs);?> 条</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="index.php?mod=admin-user"><?php echo app_icon('users');?> 用户管理</a>
    <a class="btn btn-primary" href="index.php?mod=admin-job"><?php echo app_icon('refresh');?> 全部任务</a>
  </div>
</div>

<div class="toolbar">
  <form action="index.php" method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <input type="hidden" name="mod" value="admin-job">
    <?php if($sysid!==null){?><input type="hidden" name="sys" value="<?php echo $sysid;?>"><?php }?>
    <div class="toolbar-search" style="min-width:260px;">
      <?php echo app_icon('search');?>
      <input type="text" class="form-control" name="kw" value="<?php echo htmlspecialchars($kw,ENT_QUOTES);?>" placeholder="搜索任务网址…">
    </div>
    <button class="btn btn-default" type="submit">搜索</button>
    <?php if($kw!==''||$sysid!==null){?><a class="btn btn-ghost" href="index.php?mod=admin-job">重置</a><?php }?>
  </form>
  <div class="toolbar-spacer"></div>
  <div class="filter-chips">
    <a class="filter-chip <?php echo $sysid===null&&$kw===''?'active':'';?>" href="index.php?mod=admin-job">全部</a>
    <?php for($i=1;$i<=$sysnum;$i++){?>
    <a class="filter-chip <?php echo $sysid===$i&&$kw===''?'active':'';?>" href="index.php?mod=admin-job&sys=<?php echo $i;?>"><?php echo htmlspecialchars($sysname[$i],ENT_QUOTES);?></a>
    <?php }?>
  </div>
</div>

<?php
$rs=$DB->query("SELECT * FROM wjob_job WHERE{$sql} ORDER BY jobid DESC LIMIT $offset,$pagesize");
$rows=array();
while($r=$DB->fetch($rs))$rows[]=$r;
if(count($rows)>0){
?>
<div class="data-table">
  <div class="data-head admin-job-row">
    <span>任务名称 / 网址</span><span>运行信息</span><span>状态</span><span style="text-align:right;">操作</span>
  </div>
  <?php foreach($rows as $myrow){
    $st=intval(isset($myrow['st'])?$myrow['st']:0);
    $rowStatus=$st==1?'ok':($st==2?'bad':'unknown');
    $st_txt=$st==1?'正常':($st==2?'异常':'未检测');
  ?>
  <div class="data-row admin-job-row">
    <div class="data-row-main">
      <div class="data-title"><span class="idx">#<?php echo intval($myrow['jobid']);?></span><span><?php echo htmlspecialchars(trim($myrow['mc'])!==''?$myrow['mc']:'未命名任务',ENT_QUOTES);?></span>
        <?php if($sysid===null){?><span class="badge">系统 <?php echo htmlspecialchars($sysname[$myrow['sysid']],ENT_QUOTES);?></span><?php }?>
      </div>
      <a class="data-url" href="<?php echo htmlspecialchars($myrow['url'],ENT_QUOTES);?>" target="_blank" rel="noreferrer"><?php echo app_icon('link');?><span><?php echo htmlspecialchars($myrow['url'],ENT_QUOTES);?></span></a>
      <div class="data-meta"><span>创建者 <a href="index.php?mod=admin-user&kw=<?php echo urlencode($myrow['lx']);?>"><?php echo htmlspecialchars($myrow['lx'],ENT_QUOTES);?></a></span><span>创建于 <?php echo htmlspecialchars($myrow['timea'],ENT_QUOTES);?></span></div>
    </div>
    <div class="data-col"><span class="data-col-label">运行信息</span><?php echo htmlspecialchars($myrow['start'],ENT_QUOTES);?>:00 – <?php echo htmlspecialchars($myrow['stop'],ENT_QUOTES);?>:00<div class="cell-sub">已执行 <?php echo intval($myrow['times']);?> 次 · 上次 <?php echo dgmdate($myrow['timeb']);?></div><?php if($myrow['pl']!=0){?><div class="cell-sub">频率 <?php echo intval($myrow['pl']);?> 秒 / 次</div><?php }?></div>
    <div class="data-col"><span class="data-col-label">状态</span><span class="st st-<?php echo $rowStatus;?>"><?php echo $st_txt;?></span><?php if($myrow['zt']=='1'){?><div class="cell-sub">已暂停</div><?php }?></div>
    <div class="data-actions">
      <a class="btn btn-default btn-sm" href="index.php?mod=sc&my=edit&jobid=<?php echo intval($myrow['jobid']);?>&sys=<?php echo intval($myrow['sysid']);?>"><?php echo app_icon('edit');?> 编辑</a>
      <?php if($myrow['zt']=='1'){?>
      <a class="btn btn-text btn-sm" href="index.php?mod=sc&my=kq&jobid=<?php echo intval($myrow['jobid']);?>&sys=<?php echo intval($myrow['sysid']);?>"><?php echo app_icon('play');?> 开启</a>
      <?php }else{?>
      <a class="btn btn-text btn-sm" href="index.php?mod=sc&my=zt&jobid=<?php echo intval($myrow['jobid']);?>&sys=<?php echo intval($myrow['sysid']);?>"><?php echo app_icon('pause');?> 暂停</a>
      <?php }?>
      <a class="btn btn-text btn-sm danger" href="index.php?mod=sc&my=del&jobid=<?php echo intval($myrow['jobid']);?>&sys=<?php echo intval($myrow['sysid']);?>" onclick="return confirm('确定删除此任务吗？');"><?php echo app_icon('trash');?> 删除</a>
    </div>
  </div>
  <?php }?>
</div>
<?php
	app_pagination($page,$pages,'index.php?mod=admin-job',$link);
}else{
?>
<section class="panel"><div class="panel-body"><div class="empty-state"><div class="empty-icon"><?php echo app_icon('activity');?></div><p>没有找到符合条件的任务</p><a class="btn btn-default" href="index.php?mod=admin-job">清除筛选</a></div></div></section>
<?php }?>
<?php
if($kw!==''){
?>
<div class="alert alert-warning" style="margin-top:16px;">危险操作：<a href="index.php?mod=admin-clear&my=qlrw&kw=<?php echo urlencode($kw);?>">删除所有包含 “<?php echo htmlspecialchars($kw,ENT_QUOTES);?>” 的任务</a></div>
<?php }?>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>