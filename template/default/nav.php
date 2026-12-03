<?php
if(!defined('IN_CRONLITE'))exit();
$active_mod=isset($mod)?(string)$mod:'';
$page_title=isset($title)?trim((string)$title):'';
if($islogin==1&&($active_mod==='index'||$active_mod===''))$page_title='概览';
if($page_title==='')$page_title=($active_mod==='index'||$active_mod===''?'概览':$sitename);
$is_task_page=in_array($active_mod,array('user','list','sc'),true);
$is_account_page=in_array($active_mod,array('userinfo','set'),true);
$is_admin_page=strpos($active_mod,'admin')===0;
$user_name=$islogin==1&&isset($row['user'])?$row['user']:'访客';
$user_mail=$islogin==1&&!empty($row['email'])?$row['email']:'未绑定告警邮箱';
$task_count=$islogin==1&&isset($row['num'])?intval($row['num']):0;
$brand_name=htmlspecialchars($sitename,ENT_QUOTES);
$logo_svg='<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 17.5a4 4 0 0 1-.5-7.97A5 5 0 0 1 16.5 8.5 4.5 4.5 0 0 1 17 17.5h-9.5Z" fill="#fff" fill-opacity=".96"/><path d="M8.3 13.1 10.6 15l1.9-3.3 1.6 2" stroke="#5b5bd6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<?php if($islogin==1){ ?>
<aside class="app-sidebar" id="app-sidebar" aria-label="主导航">
  <div class="sidebar-brand">
    <a class="sidebar-brand-main" href="index.php?mod=index">
      <span class="brand-mark" aria-hidden="true"><?php echo $logo_svg;?></span>
      <span class="sidebar-brand-text"><strong><?php echo $brand_name;?></strong><span>Uptime Console</span></span>
    </a>
    <button class="sidebar-close" type="button" data-sidebar-close aria-label="关闭导航"><?php echo app_icon('close');?></button>
  </div>

  <nav class="side-nav">
    <div class="side-label">工作台</div>
    <a class="side-link <?php echo $active_mod==='index'?'active':'';?>" href="index.php?mod=index"><?php echo app_icon('dashboard');?><span>概览</span></a>
    <a class="side-link <?php echo $is_task_page?'active':'';?>" href="index.php?mod=user"><?php echo app_icon('activity');?><span>监控任务</span><span class="side-badge"><?php echo $task_count;?></span></a>
    <a class="side-link <?php echo $active_mod==='all'?'active':'';?>" href="index.php?mod=all"><?php echo app_icon('list');?><span>运行日志</span></a>

    <div class="side-label">账户</div>
    <a class="side-link <?php echo $active_mod==='userinfo'?'active':'';?>" href="index.php?mod=userinfo"><?php echo app_icon('user');?><span>个人资料</span></a>
    <a class="side-link <?php echo $active_mod==='set'?'active':'';?>" href="index.php?mod=set"><?php echo app_icon('settings');?><span>账号设置</span></a>
    <?php if($isadmin==1){ ?>
    <div class="side-label">管理</div>
    <a class="side-link <?php echo in_array($active_mod,array('admin-user','admin-group'),true)?'active':'';?>" href="index.php?mod=admin-user"><?php echo app_icon('users');?><span>用户与组</span></a>
    <a class="side-link <?php echo ($active_mod==='admin-set'&&isset($_GET['my'])&&in_array($_GET['my'],array('set_sys','set_rw','sys_edit','ad_sys_single'),true))?'active':'';?>" href="index.php?mod=admin-set&my=set_sys"><?php echo app_icon('server');?><span>系统管理</span></a>
    <a class="side-link <?php echo $is_admin_page&&!in_array($active_mod,array('admin-user','admin-group','admin-update'))&&!(isset($_GET['my'])&&in_array($_GET['my'],array('set_sys','set_rw','sys_edit','ad_sys_single'),true))?'active':'';?>" href="index.php?mod=admin"><?php echo app_icon('shield');?><span>后台管理</span></a>
    <a class="side-link <?php echo $active_mod==='admin-update'?'active':'';?>" href="index.php?mod=admin-update"><?php echo app_icon('download');?><span>版本更新</span></a>
    <?php } ?>
  </nav>

  <div class="sidebar-spacer"></div>

  <div class="sidebar-status">
    <div class="status-line"><span class="pulse-dot"></span> 监控引擎运行中</div>
    <strong><?php echo intval($zongs);?><small style="font-size:10px;color:var(--ink-3);font-weight:500;"> 条任务</small></strong>
    <small>上次检测：<?php echo !empty($info['last'])?htmlspecialchars($info['last'],ENT_QUOTES):'等待首次检测';?></small>
  </div>
  <div class="sidebar-foot"><?php echo app_icon('shield');?> 云监控 · 安全连接</div>
</aside>
<div class="sidebar-scrim" data-sidebar-close aria-hidden="true"></div>

<header class="app-topbar">
  <div class="topbar-left">
    <button class="menu-toggle" type="button" data-sidebar-toggle aria-label="打开导航" aria-expanded="false"><?php echo app_icon('menu');?></button>
    <div class="topbar-context">
      <span>云监控控制台</span>
      <strong><?php echo htmlspecialchars($page_title,ENT_QUOTES);?></strong>
    </div>
  </div>
  <div class="topbar-right">
    <span class="status-chip"><span class="pulse-dot"></span> 监控引擎运行中</span>
    <button class="theme-toggle" type="button" data-theme-toggle aria-label="切换深色模式">
      <span class="icon-moon"><?php echo app_icon('moon');?></span><span class="icon-sun"><?php echo app_icon('sun');?></span>
    </button>
    <details class="account-menu">
      <summary aria-label="账户菜单">
        <?php echo app_avatar($user_name);?>
        <span class="account-menu-name"><?php echo htmlspecialchars($user_name,ENT_QUOTES);?></span>
        <span class="chev"><?php echo app_icon('chevron-down');?></span>
      </summary>
      <div class="account-pop">
        <div class="account-pop-head"><strong><?php echo htmlspecialchars($user_name,ENT_QUOTES);?></strong><span><?php echo htmlspecialchars($user_mail,ENT_QUOTES);?></span></div>
        <a href="index.php?mod=userinfo"><?php echo app_icon('user');?>个人资料</a>
        <a href="index.php?mod=set"><?php echo app_icon('settings');?>账号设置</a>
        <?php if($isadmin==1){?><a href="index.php?mod=admin"><?php echo app_icon('shield');?>后台管理</a><?php }?>
        <a class="danger" href="index.php?my=loginout"><?php echo app_icon('logout');?>退出登录</a>
      </div>
    </details>
  </div>
</header>

<div class="container bs-docs-container">
  <div class="row">
<?php }else{ ?>
<header class="site-header">
  <div class="site-header-inner">
    <a class="site-brand" href="index.php">
      <span class="brand-mark" aria-hidden="true"><?php echo $logo_svg;?></span>
      <span><?php echo $brand_name;?></span>
    </a>
    <nav class="site-nav" aria-label="站点导航">
      <a href="index.php">首页</a>
      <a href="index.php#features">核心能力</a>
      <a href="index.php#stats">运行数据</a>
      <a href="index.php?mod=findpw">找回密码</a>
      <a href="index.php?mod=login" class="nav-mobile-only">登录账号</a>
      <?php if((int)$conf['zc']!==0){?><a href="index.php?mod=reg" class="nav-mobile-only">免费注册</a><?php }?>
    </nav>
    <div class="site-header-actions">
      <button class="theme-toggle" type="button" data-theme-toggle aria-label="切换深色模式">
        <span class="icon-moon"><?php echo app_icon('moon');?></span><span class="icon-sun"><?php echo app_icon('sun');?></span>
      </button>
      <a class="btn btn-ghost" href="index.php?mod=login">登录</a>
      <?php if((int)$conf['zc']!==0){?><a class="btn btn-primary" href="index.php?mod=reg">免费注册 <?php echo app_icon('arrow-right');?></a><?php }?>
      <button class="guest-menu-toggle" type="button" data-guest-menu aria-label="打开菜单"><?php echo app_icon('menu');?></button>
    </div>
  </div>
</header>

<div class="container bs-docs-container">
  <div class="row">
<?php } ?>