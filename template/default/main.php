<?php
if(!defined('IN_CRONLITE'))exit();

/* ------------------------------------------------------------------
 * 统一图标库（线性 SVG，跟随 currentColor）
 * ------------------------------------------------------------------ */
function app_icon($name, $class = '')
{
	static $icons = array(
		'home'      => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.8V21h14V9.8"/><path d="M9.5 21v-6h5v6"/>',
		'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.6"/><rect x="14" y="3" width="7" height="5" rx="1.6"/><rect x="14" y="12" width="7" height="9" rx="1.6"/><rect x="3" y="16" width="7" height="5" rx="1.6"/>',
		'activity'  => '<path d="M3 12h4l2.6-6.5 4.2 13L16.4 12H21"/>',
		'list'      => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
		'user'      => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
		'users'     => '<circle cx="9" cy="8" r="3.2"/><path d="M2.8 20a6.2 6.2 0 0 1 12.4 0"/><path d="M16.2 5.2a3 3 0 0 1 0 5.8"/><path d="M18.2 14.6A5.4 5.4 0 0 1 21.5 20"/>',
		'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06A1.7 1.7 0 0 0 15 19.36a1.7 1.7 0 0 0-1 1.56V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 9 19.36a1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.64 15a1.7 1.7 0 0 0-1.56-1H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.64 9a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.64a1.7 1.7 0 0 0 1-1.56V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.56 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.36 9c.26.6.85 1 1.56 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1Z"/>',
		'shield'    => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 7.9 7.5 9.5 4.3-1.6 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
		'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
		'plus'      => '<path d="M12 5v14M5 12h14"/>',
		'chevron'   => '<path d="m9 18 6-6-6-6"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
		'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
		'arrow-left'  => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
		'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>',
		'moon'      => '<path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/>',
		'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 6 8.5-6"/>',
		'check'     => '<path d="m5 12 4.5 4.5L19 7"/>',
		'alert'     => '<path d="M10.3 4.2 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
		'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>',
		'refresh'   => '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>',
		'download'  => '<path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 21h14"/>',
		'upload'    => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 21h14"/>',
		'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
		'pause'     => '<rect x="7" y="5" width="3.5" height="14" rx="1"/><rect x="13.5" y="5" width="3.5" height="14" rx="1"/>',
		'play'      => '<path d="m8 5 11 7-11 7V5Z"/>',
		'trash'     => '<path d="M4 7h16M9 7V4h6v3M6.5 7l.8 14h9.4l.8-14"/><path d="M10 11v6M14 11v6"/>',
		'server'    => '<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.01M7 17.5h.01"/>',
		'bolt'      => '<path d="M13 2 4.5 13H11l-1 9 9-12h-6.5L13 2Z"/>',
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'link'      => '<path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.1 1"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.1-1"/>',
		'external'  => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/>',
		'key'       => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M15 8l3 3M17 6l2 2"/>',
		'sparkles'  => '<path d="m12 3 1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3Z"/><path d="m19 15 .8 1.9L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-1.1L19 15Z"/>',
		'book'      => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v18H6.5A2.5 2.5 0 0 0 4 22V4.5Z"/><path d="M4 17.5A2.5 2.5 0 0 1 6.5 15H20"/>',
		'sliders'   => '<path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
		'database'  => '<ellipse cx="12" cy="5.5" rx="8" ry="3.5"/><path d="M4 5.5v6c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5v-6"/><path d="M4 11.5v6c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5v-6"/>',
		'bell'      => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
		'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M3 10h18"/>',
		'filter'    => '<path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
		'code'      => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>',
		'lock'      => '<rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
		'wifi'      => '<path d="M2.5 8.5a15 15 0 0 1 19 0M5.5 12a10.5 10.5 0 0 1 13 0M8.5 15.5a5.8 5.8 0 0 1 7 0"/><circle cx="12" cy="19" r="1"/>',
		'trending'  => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>'
	);
	if (!isset($icons[$name])) return '';
	return '<svg class="icon ' . htmlspecialchars($class, ENT_QUOTES) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
}

function app_initial($name)
{
	$name = (string)$name;
	if ($name === '') return '?';
	if (function_exists('mb_substr')) {
		$initial = mb_substr($name, 0, 1, 'UTF-8');
		return function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
	}
	return strtoupper(substr($name, 0, 1));
}

function app_avatar($name, $size = '')
{
	$class = 'avatar' . ($size ? ' avatar-' . $size : '');
	return '<span class="' . $class . '" aria-hidden="true">' . htmlspecialchars(app_initial($name), ENT_QUOTES) . '</span>';
}

/* 主内容区头部（旧模板调用的 navi 保持为空，避免额外包裹层） */
function navi($width = '100%')
{
	return;
}

/* 统一页面标题区 */
function app_page_header($title, $sub = '', $actions = '')
{
	echo '<div class="page-head"><div class="page-head-copy">';
	$wj_mod = isset($GLOBALS['mod']) ? (string)$GLOBALS['mod'] : '';
	if (strpos($wj_mod, 'admin') === 0) $wj_eyebrow = 'Administration';
	elseif (!empty($GLOBALS['islogin'])) $wj_eyebrow = 'Uptime Console';
	else $wj_eyebrow = isset($GLOBALS['sitename']) ? $GLOBALS['sitename'] : '云监控';
	echo '<div class="page-eyebrow">' . htmlspecialchars($wj_eyebrow, ENT_QUOTES) . '</div>';
	echo '<h1>' . htmlspecialchars($title, ENT_QUOTES) . '</h1>';
	if ($sub !== '') echo '<p class="page-sub">' . $sub . '</p>';
	echo '</div>';
	if ($actions !== '') echo '<div class="page-actions">' . $actions . '</div>';
	echo '</div>';
}

/* 后台「用户与组」两个选项卡 */
function admin_user_tabs($active='users'){
	global $DB;
	$uc=$DB->count("SELECT count(*) FROM wjob_user");
	$gc=$DB->count("SELECT count(*) FROM wjob_group");
	echo '<div class="page-tabs" role="tablist">';
	echo '<a class="page-tab '.($active==='users'?'active':'').'" href="index.php?mod=admin-user" role="tab">'.app_icon('users').'<span>用户列表</span><em>'.$uc.'</em></a>';
	echo '<a class="page-tab '.($active==='groups'?'active':'').'" href="index.php?mod=admin-group" role="tab">'.app_icon('shield').'<span>用户组</span><em>'.$gc.'</em></a>';
	echo '</div>';
}

/* 后台「系统管理」选项卡 */
function admin_system_tabs($active='systems'){
	global $conf;
	$n=max(1,intval(isset($conf['sysnum'])?$conf['sysnum']:1));
	echo '<div class="page-tabs" role="tablist">';
	echo '<a class="page-tab '.($active==='systems'?'active':'').'" href="index.php?mod=admin-set&my=set_sys" role="tab">'.app_icon('server').'<span>系统列表</span><em>'.$n.'</em></a>';
	echo '<a class="page-tab '.($active==='runtime'?'active':'').'" href="index.php?mod=admin-set&my=set_rw" role="tab">'.app_icon('sliders').'<span>运行配置</span></a>';
	echo '</div>';
}

/* 统一分页：$base 例 index.php?mod=list&sys=1，$link 为额外查询串 */
function app_pagination($page, $pages, $base, $link = '')
{
	$page = max(1, intval($page));
	$pages = max(1, intval($pages));
	if ($pages <= 1) return;
	$href = function ($p) use ($base, $link) {
		return htmlspecialchars($base . $link . '&page=' . intval($p), ENT_QUOTES);
	};
	echo '<nav class="pagination-wrap" aria-label="分页">';
	echo '<span class="pagination-info">第 ' . $page . ' / ' . $pages . ' 页</span>';
	echo '<ul class="pagination">';
	echo '<li class="' . ($page <= 1 ? 'disabled' : '') . '"><a href="' . ($page <= 1 ? '#' : $href($page - 1)) . '" aria-label="上一页">' . app_icon('arrow-left') . '</a></li>';
	$start = max(1, $page - 2);
	$end = min($pages, $page + 2);
	if ($start > 1) {
		echo '<li><a href="' . $href(1) . '">1</a></li>';
		if ($start > 2) echo '<li class="pagination-gap"><span>…</span></li>';
	}
	for ($i = $start; $i <= $end; $i++) {
		echo '<li class="' . ($i === $page ? 'active' : '') . '"><a href="' . $href($i) . '">' . $i . '</a></li>';
	}
	if ($end < $pages) {
		if ($end < $pages - 1) echo '<li class="pagination-gap"><span>…</span></li>';
		echo '<li><a href="' . $href($pages) . '">' . $pages . '</a></li>';
	}
	echo '<li class="' . ($page >= $pages ? 'disabled' : '') . '"><a href="' . ($page >= $pages ? '#' : $href($page + 1)) . '" aria-label="下一页">' . app_icon('chevron') . '</a></li>';
	echo '</ul></nav>';
}

/* 统一提示卡片 */
function showmsg($content = '未知的异常', $type = 4, $back = false)
{
	switch ($type) {
		case 1: $tone = 'success'; $icon = 'check'; $label = '操作成功'; break;
		case 2: $tone = 'info'; $icon = 'info'; $label = '提示信息'; break;
		case 3: $tone = 'warning'; $icon = 'alert'; $label = '请注意'; break;
		case 4: $tone = 'danger'; $icon = 'alert'; $label = '操作失败'; break;
		default: $tone = 'info'; $icon = 'info'; $label = '提示信息';
	}
	echo '<div class="message-card msg-' . $tone . '" role="alert">
<div class="message-icon">' . app_icon($icon) . '</div>
<div class="message-copy"><h2>' . $label . '</h2><div class="message-body">' . $content . '</div>';
	if ($back === 'rw') {
		global $sysid, $link;
		echo '<div class="message-actions"><a class="btn btn-default btn-sm" href="' . htmlspecialchars(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php', ENT_QUOTES) . '">返回任务列表</a></div>';
	} elseif ($back === 'addrw') {
		global $sysid, $link;
		echo '<div class="message-actions"><a class="btn btn-primary btn-sm" href="' . htmlspecialchars(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php', ENT_QUOTES) . '">继续添加</a>';
		echo '<a class="btn btn-default btn-sm" href="index.php?mod=list&sys=' . intval($sysid) . htmlspecialchars(isset($link) ? $link : '', ENT_QUOTES) . '">返回任务列表</a></div>';
	} else {
		echo '<div class="message-actions"><a class="btn btn-default btn-sm" href="javascript:history.back(-1)">返回上一页</a></div>';
	}
	echo '</div></div>';
}

/* 登录卡片 / 用户中心卡片 */
function showlogin()
{
	global $islogin, $isadmin, $row, $conf;
	if ($islogin == 1) {
		echo '<section class="spotlight-card">
<div class="spotlight-head">
  ' . app_avatar(isset($row['user']) ? $row['user'] : 'U', 'lg') . '
  <div><div class="spotlight-name">' . htmlspecialchars($row['user'], ENT_QUOTES) . ' <span class="badge badge-brand">' . usergroup() . '</span></div>
  <div class="spotlight-meta">UID ' . intval($row['userid']) . ' · 已安全登录</div></div>
</div>
<div class="spotlight-grid">
  <div><strong>' . intval($row['num']) . '</strong><span>监控任务</span></div>
  <div><strong>' . htmlspecialchars(!empty($row['email']) ? $row['email'] : '未绑定', ENT_QUOTES) . '</strong><span>告警邮箱</span></div>
</div>
<div class="spotlight-actions">
  <a href="index.php?mod=user" class="btn btn-primary">' . app_icon('activity') . ' 任务管理</a>
  <a href="index.php?mod=userinfo" class="btn btn-default">个人资料</a>
  <a href="./?my=loginout" class="btn btn-ghost">安全退出</a>
</div>
</section>';
	} else {
		?>
<section class="auth-card" aria-labelledby="auth-title">
  <div class="auth-card-head">
    <span class="auth-orb"><?php echo app_icon('shield'); ?></span>
    <h2 id="auth-title">欢迎回来</h2>
    <p>登录后管理监控任务与告警通知</p>
  </div>
  <form action="?" method="post" autocomplete="on" class="auth-form">
    <input type="hidden" name="my" value="login">
    <div class="field">
      <label for="login-user">账号</label>
      <div class="input-icon"><?php echo app_icon('user'); ?><input type="text" class="form-control" id="login-user" name="user" autocomplete="username" placeholder="请输入用户名" required></div>
    </div>
    <div class="field">
      <label for="login-pass">密码</label>
      <div class="input-icon"><?php echo app_icon('lock'); ?><input type="password" class="form-control" id="login-pass" name="pass" autocomplete="current-password" placeholder="请输入密码" required><button class="input-action" type="button" data-password-toggle data-target="login-pass" aria-label="显示密码"><?php echo app_icon('eye'); ?></button></div>
    </div>
    <label class="check-row" for="ctime"><input type="checkbox" name="ctime" id="ctime" checked="checked" value="2592000"><span>30 天内保持登录</span></label>
    <button type="submit" class="btn btn-primary btn-block btn-lg">登录控制台</button>
  </form>
  <div class="auth-sep"><span>还没有账号？</span></div>
  <div class="auth-alt">
    <a href="index.php?mod=reg" class="btn btn-default btn-block">免费注册</a>
    <a href="index.php?mod=findpw" class="btn btn-ghost">忘记密码</a>
  </div>
  <div class="auth-trust"><?php echo app_icon('shield'); ?> 登录凭据加密传输 · <a href="index.php?mod=verify" style="color:var(--ink-3);text-decoration:underline;">邮箱未验证？</a></div>
</section>
<?php
	}
}

function checkIfActive($string)
{
	global $mod, $m;
	$mod = isset($mod) ? (string)$mod : '';
	$m = isset($m) ? (string)$m : '';
	$already = isset($GLOBALS['already']) ? $GLOBALS['already'] : null;
	if (($mod === $string || $m === $string) && !$already) {
		$GLOBALS['already'] = 1;
		return 'active';
	} elseif ($string === 'admin' && strpos($mod, 'admin') !== false && !$already) {
		$GLOBALS['already'] = 1;
		return 'active';
	}
	return null;
}
?>