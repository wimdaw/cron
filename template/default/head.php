<?php
if(!defined('IN_CRONLITE'))exit();
include ROOT.'includes/SEO.php';

$zongs=$DB->count("SELECT count(*) from wjob_job WHERE 1");
$users=$DB->count("SELECT count(*) from wjob_user WHERE 1");

$sid=isset($_COOKIE["sid"])?$_COOKIE["sid"]:null;
$sitename=$conf['sitename'];
$page_title=isset($title)?trim((string)$title):'';
if($page_title===''||$page_title==='首页')$titlename=$sitename;
else $titlename=$page_title.' · '.$sitename;

$body_class='theme-default '.($islogin==1?'app-mode':'guest-mode');
if(isset($mod)&&$mod==='list')$body_class.=' list-page';
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#f6f7fb">
<meta name="color-scheme" content="light dark">
<meta name="keywords" content="<?php echo htmlspecialchars($SEO_keywords,ENT_QUOTES);?>">
<meta name="description" content="<?php echo htmlspecialchars($SEO_description,ENT_QUOTES);?>">
<title><?php echo htmlspecialchars($titlename,ENT_QUOTES);?></title>
<link rel="shortcut icon" href="images/favicon.ico">
<script>
(function(){try{var t=localStorage.getItem('wj-theme');if(!t)t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);var m=document.querySelector('meta[name="theme-color"]');if(m)m.setAttribute('content',t==='dark'?'#0b0d14':'#f6f7fb');}catch(e){}})();
</script>
<link href="style/vendor/bootstrap.min.css" rel="stylesheet">
<script src="style/vendor/jquery.min.js"></script>
<script src="style/vendor/bootstrap.min.js"></script>
<link href="style/app.css?v=20261203-16" rel="stylesheet">
<script src="style/app.js?v=20261203-15" defer></script>
</head>
<body class="<?php echo $body_class;?>">

<?php
if($conf['switch']=='0')
exit('系统正在升级中，请稍后访问。');

$m=isset($_GET['m'])?$_GET['m']:'';
include_once(TEMPLATE_ROOT."nav.php");

/* 注：Bootstrap 3 的 container/row 仍由 nav.php 打开，页面模板沿用原有闭合结构，
   确保旧版页面逻辑与跳转完全不受影响。 */
?>