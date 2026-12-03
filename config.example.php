<?php
// 复制为 config.php 后修改；也可以直接通过 /install/ 安装向导生成。
$host = '127.0.0.1';
$port = '3306';
$user = 'caihong';
$pwd  = 'change-me';
$dbname = 'caihong';

define('DB_CHARSET', 'utf8mb4');
// 请替换成随机长字符串，修改后已加密的 SMTP 密码需要重新填写
define('ENCRYPT_KEY', 'change-me-to-a-random-secret');
define('DEBUG', false);
?>
