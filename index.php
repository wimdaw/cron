<?php
$mod=isset($_GET['mod'])?$_GET['mod']:'home';
//只允许字母、数字、下划线、短横线，避免通过 mod 参数做目录穿越
$mod=preg_replace('/[^a-zA-Z0-9_-]/','',$mod);

//界面切换
$uaid=isset($_GET['v'])?$_GET['v']:null;
if($uaid) {
	if($uaid==1)
		setcookie("uachar", "mobile", time()+2592000);
	elseif($uaid==2)
		setcookie("uachar", "default", time()+2592000);
	header("Location:index.php");
}

include("./includes/common.php");
?>