<?php
if(!defined('IN_CRONLITE'))exit();
include ROOT.'includes/SEO.php';

$zongs=$DB->count("SELECT count(*) from wjob_job WHERE 1");
$users=$DB->count("SELECT count(*) from wjob_user WHERE 1");

$sid=isset($_COOKIE["sid"])?$_COOKIE["sid"]:null;
//旧版 css1~css6 触屏换肤已停用，统一改为与桌面版共用的响应式设计（app.css + mobile.css）
//$css 变量仍从配置读出以保持兼容，但不再用于选择样式表
$css=$conf['css'];
$sitename=$conf['sitename'];

if($title=='首页' || empty($title))
$titlename=$sitename.' '.$conf['sitetitle'];
else
$titlename=$title.'|'.$sitename.' '.$conf['sitetitle'];

echo '<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta charset="utf-8">
<meta http-equiv="content-type" content="text/html;charset=utf-8"/>
<meta name="keywords" content="'.$SEO_keywords.'" />
<meta name="description" content="'.$SEO_description.'" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=2.0">
<link rel="shortcut icon" href="images/favicon.ico">
<link href="style/app.css?v=20261203-16" rel="stylesheet">
<link href="style/mobile.css" rel="stylesheet">
<title>'.$titlename.'</title>
</head>
';

//部分页面（任务列表/后台任务管理）内容较宽，给予更宽的容器
$bodyclass='mobile-theme';
if($mod=='list' || $mod=='admin-job')$bodyclass.=' mobile-wide';
echo '<body class="'.$bodyclass.'">';

if($conf['switch']=='0')
exit('系统正在升级中，请稍后访问。');

?>
