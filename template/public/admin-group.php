<?php
/* 用户组管理：组名 / 最快监控频率 / 描述 */
if(!defined('IN_CRONLITE'))exit();
$title="用户与组";
include_once(TEMPLATE_ROOT."head.php");

if($isadmin!=1){
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

$my=isset($_POST['my'])?$_POST['my']:(isset($_GET['my'])?$_GET['my']:'');
if($my==='add'||$my==='save'){
	$gid=intval(isset($_POST['groupid'])?$_POST['groupid']:0);
	$name=trim(isset($_POST['name'])?$_POST['name']:'');
	$desc=trim(isset($_POST['description'])?$_POST['description']:'');
	$mode=isset($_POST['min_interval'])?trim((string)$_POST['min_interval']):'300';
	$min=$mode==='custom'?intval(isset($_POST['min_custom'])?$_POST['min_custom']:0):intval($mode);
	if($min<30)$min=30;
	if($min>86400)$min=86400;
	$dup=$DB->count("SELECT count(*) FROM wjob_group WHERE name=? AND groupid<>?",array($name,$gid));
	if($name===''){
		showmsg('用户组名称不能为空。',3);
	}elseif($dup>0){
		showmsg('已存在同名用户组。',3);
	}elseif($my==='add'){
		$ok=$DB->query("INSERT INTO `wjob_group` (`name`,`min_interval`,`description`) VALUES (?,?,?)",array($name,$min,$desc));
		showmsg($ok?'用户组已创建。':'创建失败：'.htmlspecialchars($DB->error(),ENT_QUOTES),$ok?1:4);
	}else{
		if($gid<=0){showmsg('参数错误。',4);exit;}
		$ok=$DB->query("UPDATE `wjob_group` SET `name`=?,`min_interval`=?,`description`=? WHERE groupid=?",array($name,$min,$desc,$gid));
		showmsg($ok?'用户组已更新。':'保存失败：'.htmlspecialchars($DB->error(),ENT_QUOTES),$ok?1:4);
	}
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-group">返回用户组管理</a></div>';
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}
if($my==='del'){
	$gid=intval($_GET['id']);
	if($gid<=1){showmsg('默认用户组不能删除。',3);}
	else{
		$cnt=$DB->count("SELECT count(*) FROM wjob_user WHERE groupid='{$gid}'");
		if($cnt>0)showmsg('该用户组下还有 '.$cnt.' 个用户，请先把用户移到其它组。',3);
		else{
			$ok=$DB->query("DELETE FROM `wjob_group` WHERE groupid=?",array($gid));
			showmsg($ok?'用户组已删除。':'删除失败。',$ok?1:4);
		}
	}
	echo '<div style="text-align:center;"><a class="btn btn-default" href="index.php?mod=admin-group">返回用户组管理</a></div>';
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

$groups=array();
$rs=$DB->query("SELECT g.*, (SELECT count(*) FROM wjob_user u WHERE u.groupid=g.groupid) AS users FROM wjob_group g ORDER BY g.groupid ASC");
while($r=$DB->fetch($rs))$groups[]=$r;
$presets=array(30,60,300,1800);
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=admin" style="color:var(--ink-3);">后台管理</a> / 用户与权限</div>
    <h1>用户与组</h1>
    <p class="page-sub">每个用户组可以设置最快的监控频率。普通用户默认 5 分钟，需要更快频率时请调整用户所属组。</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="#add-group"><?php echo app_icon('plus');?> 新建用户组</a>
  </div>
</div>
<?php admin_user_tabs('groups');?>

<div class="data-table">
  <div class="data-head group-row">
    <span>用户组 / 说明</span><span>最快频率</span><span>用户</span><span style="text-align:right;">操作</span>
  </div>
<?php foreach($groups as $g){
  $gid=intval($g['groupid']);
  $min=intval($g['min_interval']);
  $presets=array(30,60,300,1800);
  $custom=!in_array($min,$presets,true);
  $sel=$custom?'custom':(string)$min;
?>
  <form class="data-row group-row" action="index.php?mod=admin-group" method="post">
    <input type="hidden" name="my" value="save">
    <input type="hidden" name="groupid" value="<?php echo $gid;?>">
    <div class="data-row-main group-name-stack">
      <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($g['name'],ENT_QUOTES);?>" maxlength="50" required aria-label="用户组名称">
      <input type="text" class="form-control" name="description" value="<?php echo htmlspecialchars($g['description'],ENT_QUOTES);?>" maxlength="255" placeholder="说明" aria-label="用户组说明">
    </div>
    <div class="data-col group-freq">
      <span class="data-col-label">最快频率</span>
      <select class="form-control" name="min_interval" data-frequency-select data-custom-target="min_custom_<?php echo $gid;?>">
        <option value="30" <?php echo $sel==='30'?'selected':'';?>>30 秒</option>
        <option value="60" <?php echo $sel==='60'?'selected':'';?>>1 分钟</option>
        <option value="300" <?php echo $sel==='300'?'selected':'';?>>5 分钟</option>
        <option value="1800" <?php echo $sel==='1800'?'selected':'';?>>30 分钟</option>
        <option value="custom" <?php echo $sel==='custom'?'selected':'';?>>自定义…</option>
      </select>
      <div class="frequency-custom<?php echo $custom?' is-visible':'';?>" id="min_custom_<?php echo $gid;?>-wrap">
        <input type="number" class="form-control" id="min_custom_<?php echo $gid;?>" name="min_custom" value="<?php echo $custom?$min:'';?>" min="30" max="86400" step="30" placeholder="30"><span>秒</span>
      </div>
    </div>
    <div class="data-col"><span class="data-col-label">用户</span><strong style="color:var(--ink);"><?php echo intval($g['users']);?></strong> 位</div>
    <div class="group-actions">
      <button type="submit" class="btn btn-default btn-sm"><?php echo app_icon('check');?> 保存</button>
      <?php if($gid>1){?><a class="btn btn-text btn-sm danger" href="index.php?mod=admin-group&my=del&id=<?php echo $gid;?>" onclick="return confirm('确定删除该用户组吗？');"><?php echo app_icon('trash');?> 删除</a><?php }?>
    </div>
  </form>
<?php }?>
</div>

<section class="form-card" id="add-group" style="margin-top:18px;border-style:dashed;">
  <div class="section-head" style="margin-bottom:16px;">
    <h2><?php echo app_icon('plus');?> 新建用户组</h2>
    <p>创建后可在用户资料里分配用户组</p>
  </div>
  <form action="index.php?mod=admin-group" method="post">
    <input type="hidden" name="my" value="add">
    <div class="form-grid">
      <div class="form-group"><label>组名称</label><input type="text" class="form-control" name="name" placeholder="例如：企业版" maxlength="50" required></div>
      <div class="form-group"><label>最快频率</label>
        <select class="form-control" name="min_interval" data-frequency-select data-custom-target="min_custom_new">
          <option value="300">5 分钟</option>
          <option value="30">30 秒</option>
          <option value="60">1 分钟</option>
          <option value="1800">30 分钟</option>
          <option value="custom">自定义…</option>
        </select>
      </div>
      <div class="form-group form-full frequency-custom" id="min_custom_new-wrap" style="max-width:100%;">
        <input type="number" class="form-control" id="min_custom_new" name="min_custom" min="30" max="86400" step="30" placeholder="30"><span>秒 / 次</span>
      </div>
      <div class="form-group form-full"><label>说明</label><input type="text" class="form-control" name="description" maxlength="255" placeholder="这个用户组的用途"></div>
    </div>
    <button type="submit" class="btn btn-primary"><?php echo app_icon('plus');?> 创建用户组</button>
  </form>
</section>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>
