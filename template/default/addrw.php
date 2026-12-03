<?php
if(!defined('IN_CRONLITE'))exit();
$my=isset($_GET['my'])?$_GET['my']:'add';
$defaults=array(
	'mc'=>'','url'=>'','start'=>'00','stop'=>'24','pl'=>'','usep'=>'0','proxy'=>'','post'=>'0','postfields'=>'','cookie'=>'','referer'=>'','useragent'=>''
);
$row1=isset($row1)&&is_array($row1)?array_merge($defaults,$row1):$defaults;
$link_q=isset($link)?$link:'';
$back_url='index.php?mod=list&sys='.intval($sysid).$link_q;
$group_min=wj_user_min_interval($gl);
$sys_min=isset($sysfreq[intval($sysid)])?intval($sysfreq[intval($sysid)]):30;
$freq_min=max($group_min,$sys_min,30);
$current_pl=intval($row1['pl']);
if($current_pl<=0)$current_pl=$freq_min;
if($current_pl<$freq_min)$current_pl=$freq_min;
$freq_presets=array(30,60,300,1800);
$freq_is_custom=!in_array($current_pl,$freq_presets,true);
$freq_select_value=$freq_is_custom?'custom':(string)$current_pl;

$mode_title='创建监控任务';
$mode_sub='填写网址与检测计划，系统会按设定频率自动访问。';
$form_action='index.php?mod=sc&my=add1&sys='.$sysid.$link_q;
$submit_label='创建任务';
if($my==='edit'){
	$mode_title='编辑监控任务';
	$mode_sub='修改任务参数，保存后下一次检测将使用新配置。';
	$form_action='index.php?mod=sc&my=edit1&sys='.$sysid.'&jobid='.$jobid.$link_q;
	$submit_label='保存修改';
}elseif($my==='bulk'){
	$mode_title='批量添加任务';
	$mode_sub='每行一个网址，一次创建多个监控任务。';
	$form_action='index.php?mod=sc&my=bulk1&sys='.$sysid.$link_q;
	$submit_label='开始批量添加';
}elseif($my==='upload'){
	$mode_title='从文件导入任务';
	$mode_sub='上传纯文本文件，每行一个以 http:// 或 https:// 开头的网址。';
	$form_action='index.php?mod=sc&my=bulk1&sys='.$sysid.$link_q;
	$submit_label='上传并导入';
}
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=user" style="color:var(--ink-3);">监控任务</a> / <a href="<?php echo $back_url;?>" style="color:var(--ink-3);">系统 <?php echo htmlspecialchars(isset($sysname[$sysid])?$sysname[$sysid]:$sysid,ENT_QUOTES);?></a></div>
    <h1><?php echo $mode_title;?></h1>
    <p class="page-sub"><?php echo $mode_sub;?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-default" href="<?php echo $back_url;?>"><?php echo app_icon('arrow-left');?> 返回任务列表</a>
  </div>
</div>

<div class="form-card">
<form action="<?php echo htmlspecialchars($form_action,ENT_QUOTES);?>" method="post"<?php echo $my==='upload'?' enctype="multipart/form-data"':'';?>>
  <div class="form-section">
    <h2 class="form-section-title"><?php echo app_icon('link');?> 基本信息</h2>
    <div class="form-grid">
      <?php if($my==='upload'){?>
      <div class="form-group form-full">
        <label for="task-file">导入文件</label>
        <input type="file" class="form-control" id="task-file" name="file" accept=".txt,text/plain" required>
        <span class="form-hint">文本编码建议 UTF-8；每行一个网址，最多 <?php echo intval($conf['bulk']);?> 个（管理员无限制）。</span>
      </div>
      <?php }else{?>
      <div class="form-group form-full">
        <label for="task-name">任务名称 <span style="color:var(--ink-4);font-weight:400;">（选填）</span></label>
        <input type="text" class="form-control" id="task-name" name="mc" value="<?php echo htmlspecialchars($row1['mc'],ENT_QUOTES);?>" placeholder="例如：官网首页">
      </div>
      <div class="form-group form-full">
        <label for="task-url"><?php echo $my==='bulk'?'网址列表':'监控网址';?></label>
        <?php if($my==='bulk'){?>
        <textarea class="form-control" id="task-url" name="url" rows="8" placeholder="http://example.com&#10;http://example.com/about" required></textarea>
        <span class="form-hint">每行一个网址，以 http:// 或 https:// 开头；结尾不要留空行。批量上限 <?php echo intval($conf['bulk']);?> 个。</span>
        <?php }else{?>
        <textarea class="form-control" id="task-url" name="url" rows="3" placeholder="http://example.com" required><?php echo htmlspecialchars($row1['url'],ENT_QUOTES);?></textarea>
        <span class="form-hint">必须是一个完整的 <code>http://</code> 或 <code>https://</code> 地址；同一网址在系统中只能添加一次。</span>
        <?php }?>
      </div>
      <?php }?>
    </div>
  </div>

  <div class="form-section">
    <h2 class="form-section-title"><?php echo app_icon('clock');?> 检测计划</h2>
    <div class="form-grid">
      <div class="form-group form-full">
        <label>运行时段</label>
        <div class="time-range">
          <select class="form-control" name="start" aria-label="开始时间">
            <?php for($h=0;$h<=23;$h++){$hv=sprintf('%02d',$h);?>
            <option value="<?php echo $hv;?>" <?php echo intval($row1['start'])===$h?'selected':'';?>><?php echo $hv;?>:00</option>
            <?php }?>
          </select>
          <span class="range-sep">至</span>
          <select class="form-control" name="stop" aria-label="结束时间">
            <?php for($h=0;$h<=24;$h++){$hv=sprintf('%02d',$h);?>
            <option value="<?php echo $hv;?>" <?php echo intval($row1['stop'])===$h?'selected':'';?>><?php echo $hv;?>:00</option>
            <?php }?>
          </select>
        </div>
        <span class="form-hint">例如 01:00 至 24:00，表示每天在该时段内按频率执行检测。</span>
      </div>
      <?php if($my!=='upload'){?>
      <div class="form-group form-full">
        <label for="task-pl">监控频率</label>
        <div class="frequency-control">
          <select class="form-control" id="task-pl" name="pl" data-frequency-select data-custom-target="task-pl-custom">
            <option value="30" <?php echo $freq_select_value==='30'?'selected':'';?><?php echo $freq_min>30?' disabled':'';?>>30 秒<?php echo $freq_min>30?'（当前权限不可用）':'';?></option>
            <option value="60" <?php echo $freq_select_value==='60'?'selected':'';?><?php echo $freq_min>60?' disabled':'';?>>1 分钟<?php echo $freq_min>60?'（当前权限不可用）':'';?></option>
            <option value="300" <?php echo $freq_select_value==='300'?'selected':'';?><?php echo $freq_min>300?' disabled':'';?>>5 分钟<?php echo $freq_min>300?'（当前权限不可用）':'';?></option>
            <option value="1800" <?php echo $freq_select_value==='1800'?'selected':'';?><?php echo $freq_min>1800?' disabled':'';?>>30 分钟<?php echo $freq_min>1800?'（当前权限不可用）':'';?></option>
            <option value="custom" <?php echo $freq_select_value==='custom'?'selected':'';?>>自定义…</option>
          </select>
          <div class="frequency-custom<?php echo $freq_is_custom?' is-visible':'';?>" id="task-pl-custom-wrap">
            <input type="number" class="form-control" id="task-pl-custom" name="pl_custom" value="<?php echo $freq_is_custom?intval($current_pl):'';?>" min="<?php echo $freq_min;?>" max="86400" step="30" placeholder="<?php echo $freq_min;?>">
            <span>秒 / 次</span>
          </div>
        </div>
        <span class="form-hint">用户组最快 <?php echo wj_format_interval($group_min);?>，系统调度频率 <?php echo wj_format_interval($sys_min);?>；任务实际最快 <?php echo wj_format_interval($freq_min);?> 一次，24 小时不间断运行。</span>
      </div>
      <?php }?>
    </div>
  </div>

  <?php if($my==='add'||$my==='edit'){?>
  <div class="form-section">
    <details class="advanced-box">
      <summary>
        <span class="advanced-summary-icon"><?php echo app_icon('sliders');?></span>
        <span><strong>高级请求设置</strong><small>代理、POST、Cookie、Referer、User-Agent</small></span>
        <?php echo app_icon('chevron-down','advanced-chev');?>
      </summary>
      <div class="advanced-body">
        <div class="alert alert-info">仅在目标站点需要登录态、特定网络或请求头时使用；不了解的选项请保持默认。</div>
        <div class="form-grid">
          <div class="form-group">
            <label for="task-usep">使用代理</label>
            <select class="form-control" id="task-usep" name="usep">
              <option value="0" <?php echo (string)$row1['usep']==='0'?'selected':'';?>>不使用代理</option>
              <option value="1" <?php echo (string)$row1['usep']==='1'?'selected':'';?>>使用代理</option>
            </select>
          </div>
          <div class="form-group">
            <label for="task-proxy">代理 IP 与端口</label>
            <input type="text" class="form-control" id="task-proxy" name="proxy" value="<?php echo htmlspecialchars($row1['proxy'],ENT_QUOTES);?>" placeholder="000.000.000.000:8080">
          </div>
          <div class="form-group">
            <label for="task-post">POST 模拟</label>
            <select class="form-control" id="task-post" name="post">
              <option value="0" <?php echo (string)$row1['post']==='0'?'selected':'';?>>关闭</option>
              <option value="1" <?php echo (string)$row1['post']==='1'?'selected':'';?>>开启</option>
            </select>
          </div>
          <div class="form-group">
            <label for="task-postfields">POST 数据</label>
            <input type="text" class="form-control" id="task-postfields" name="postfields" value="<?php echo htmlspecialchars($row1['postfields'],ENT_QUOTES);?>" placeholder="user=***&pass=***">
          </div>
          <div class="form-group form-full">
            <label for="task-cookie">Cookie 数据</label>
            <input type="text" class="form-control" id="task-cookie" name="cookie" value="<?php echo htmlspecialchars($row1['cookie'],ENT_QUOTES);?>" placeholder="token=***;pass=***;">
          </div>
          <div class="form-group">
            <label for="task-referer">来源地址 Referer</label>
            <input type="text" class="form-control" id="task-referer" name="referer" value="<?php echo htmlspecialchars($row1['referer'],ENT_QUOTES);?>" placeholder="http://example.com/">
          </div>
          <div class="form-group">
            <label for="task-ua">User-Agent</label>
            <input type="text" class="form-control" id="task-ua" name="useragent" value="<?php echo htmlspecialchars($row1['useragent'],ENT_QUOTES);?>" placeholder="Mozilla/5.0 ...">
          </div>
        </div>
      </div>
    </details>
  </div>
  <?php }?>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary btn-lg"><?php echo app_icon($my==='edit'?'check':'plus');?> <?php echo $submit_label;?></button>
    <a href="<?php echo $back_url;?>" class="btn btn-ghost">取消</a>
    <span class="form-hint" style="margin-left:auto;">创建后可在任务列表中编辑、暂停或删除。</span>
  </div>
</form>
</div>

<style>
.advanced-box{border:1px solid var(--line);border-radius:15px;background:var(--surface-2);overflow:hidden;}
.advanced-box summary{list-style:none;display:flex;align-items:center;gap:11px;padding:15px 17px;cursor:pointer;user-select:none;}
.advanced-box summary::-webkit-details-marker{display:none;}
.advanced-summary-icon{width:34px;height:34px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;border-radius:10px;background:var(--brand-soft);color:var(--brand);}
.advanced-summary-icon .icon{width:16px;height:16px;}
.advanced-box summary strong{display:block;font-size:12.5px;color:var(--ink);}
.advanced-box summary small{display:block;font-size:10.5px;color:var(--ink-3);margin-top:1px;}
.advanced-chev{margin-left:auto;color:var(--ink-3);transition:transform .2s var(--ease);}
.advanced-box[open] .advanced-chev{transform:rotate(180deg);}
.advanced-body{padding:0 17px 18px;border-top:1px solid var(--line);padding-top:16px;}
.advanced-body .alert{margin-bottom:16px;}
@media(max-width:767px){.advanced-box summary{padding:13px 14px;}.advanced-body{padding:14px;}}
</style>