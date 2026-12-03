<?php
/*
 * 兼容层：PHP 5.3 ~ 8.5 / MySQL 4.1 ~ 9.x
 *
 * 本文件只定义函数与常量，不产生任何输出，可被任意入口重复 require_once。
 * 目标：
 *   1. 为高版本 PHP 已移除的函数提供 polyfill，为低版本 PHP 缺失的函数提供替代实现；
 *   2. 统一密码哈希、Cookie、JSON 等跨版本差异；
 *   3. 统一错误显示策略（DEBUG 开关）。
 */

/* ---------------------------------------------------------------
 * 基础常量
 * --------------------------------------------------------------- */
if (!defined('PHP_VERSION_ID')) {
    $wj_v = explode('.', PHP_VERSION);
    define('PHP_VERSION_ID', intval($wj_v[0]) * 10000 + intval(isset($wj_v[1]) ? $wj_v[1] : 0) * 100 + intval(isset($wj_v[2]) ? $wj_v[2] : 0));
}

if (!defined('WJ_PHP_OK')) {
    // 最低要求 PHP 5.3（低于此版本无法保证语法兼容）
    define('WJ_PHP_OK', PHP_VERSION_ID >= 50300);
    define('WJ_MIN_PHP', '5.3');
}

//新注册/修改密码的最小长度（可在 config.php 中覆盖）
if (!defined('PASSWORD_MIN_LENGTH')) define('PASSWORD_MIN_LENGTH', 6);

//程序名称：站点标题、发件人显示名、安装页等统一取这里，改名只改这一处
if (!defined('PROGRAM_NAME')) define('PROGRAM_NAME', '云监控');
//发件人显示名（邮件 From 后面的名字），默认与程序名一致
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', PROGRAM_NAME);

/* ---------------------------------------------------------------
 * 已移除函数的 polyfill
 * --------------------------------------------------------------- */
if (!function_exists('get_magic_quotes_gpc')) {
    function get_magic_quotes_gpc() { return false; }
}
if (!function_exists('get_magic_quotes_runtime')) {
    function get_magic_quotes_runtime() { return false; }
}
if (!function_exists('set_magic_quotes_runtime')) {
    function set_magic_quotes_runtime($v) { return false; }
}

// hash_equals：PHP 5.6 起提供
if (!function_exists('hash_equals')) {
    function hash_equals($known_string, $user_string) {
        if (!is_string($known_string) || !is_string($user_string)) return false;
        if (strlen($known_string) != strlen($user_string)) return false;
        $res = 0;
        $len = strlen($known_string);
        for ($i = 0; $i < $len; $i++) {
            $res |= ord($known_string[$i]) ^ ord($user_string[$i]);
        }
        return $res === 0;
    }
}

// random_bytes：PHP 7.0 起提供
if (!function_exists('random_bytes')) {
    function random_bytes($length) {
        $length = intval($length);
        if ($length < 1) $length = 1;
        if (function_exists('openssl_random_pseudo_bytes')) {
            $strong = false;
            $bytes = openssl_random_pseudo_bytes($length, $strong);
            if ($bytes !== false && strlen($bytes) == $length) return $bytes;
        }
        $bytes = '';
        for ($i = 0; $i < $length; $i++) $bytes .= chr(mt_rand(0, 255));
        return $bytes;
    }
}

// random_int：PHP 7.0 起提供
if (!function_exists('random_int')) {
    function random_int($min, $max) {
        $min = intval($min);
        $max = intval($max);
        if ($min > $max) { $t = $min; $min = $max; $max = $t; }
        $range = $max - $min;
        if ($range <= 0) return $min;
        return $min + mt_rand(0, $range);
    }
}

/* ---------------------------------------------------------------
 * 密码哈希
 *   - 新数据：password_hash()（PHP 5.5+，bcrypt/argon）；
 *   - 老环境：带盐 SHA-256（前缀 $wj1$）；
 *   - 旧数据：兼容本程序历史遗留的明文密码，登录成功后自动升级。
 * --------------------------------------------------------------- */
function wj_password_hash($password) {
    if (function_exists('password_hash')) {
        $hash = @password_hash($password, PASSWORD_DEFAULT);
        if (is_string($hash) && $hash !== '') return $hash;
    }
    $salt = substr(md5(uniqid('', true) . mt_rand()), 0, 10);
    return '$wj1$' . $salt . '$' . hash('sha256', $salt . $password);
}

function wj_password_verify($password, $stored) {
    if ($stored === null || $stored === '') return false;
    $stored = (string)$stored;

    if (strpos($stored, '$wj1$') === 0) {
        $parts = explode('$', $stored); // ['', 'wj1', salt, hash]
        if (count($parts) == 4 && hash_equals($parts[3], hash('sha256', $parts[2] . $password))) return true;
        return false;
    }

    if (function_exists('password_verify') && preg_match('/^\$[a-zA-Z0-9]{1,10}\$/', $stored)) {
        return password_verify($password, $stored);
    }

    // 历史遗留的明文密码
    return hash_equals($stored, (string)$password);
}

function wj_password_needs_rehash($stored) {
    if ($stored === null || $stored === '') return true;
    $stored = (string)$stored;
    //$wj1$ 是低版本 PHP 的兜底格式：仅在支持 password_hash 的环境才升级，避免每次登录重复写库
    if (strpos($stored, '$wj1$') === 0) return function_exists('password_hash');
    if (!preg_match('/^\$[a-zA-Z0-9]{1,10}\$/', $stored)) return true; // 明文
    if (function_exists('password_needs_rehash')) {
        return password_needs_rehash($stored, PASSWORD_DEFAULT);
    }
    return false;
}

//密码强度校验：返回错误信息，空字符串表示通过
function wj_password_check($password) {
    $len = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
    if ($len < PASSWORD_MIN_LENGTH) return '密码至少 ' . PASSWORD_MIN_LENGTH . ' 位';
    return '';
}

/* ---------------------------------------------------------------
 * Cookie：低版本用 7 参数写法，PHP 7.3+ 用数组以支持 SameSite
 * --------------------------------------------------------------- */
function wj_setcookie($name, $value, $expire = 0, $path = '/') {
    if ($path === '' || $path === null) $path = '/';
    if (PHP_VERSION_ID >= 70300) {
        return @setcookie($name, $value, array(
            'expires' => $expire,
            'path' => $path,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    }
    return @setcookie($name, $value, $expire, $path, '', false, true);
}

function wj_setcookie_clear($name, $path = '/') {
    return wj_setcookie($name, '', time() - 2592000, $path);
}

/* ---------------------------------------------------------------
 * JSON 输出
 * --------------------------------------------------------------- */
function wj_json_encode($data) {
    if (!function_exists('json_encode')) return 'null';
    $options = 0;
    if (defined('JSON_UNESCAPED_UNICODE')) $options |= JSON_UNESCAPED_UNICODE;
    if (defined('JSON_UNESCAPED_SLASHES')) $options |= JSON_UNESCAPED_SLASHES;
    $json = json_encode($data, $options);
    return $json === false ? 'null' : $json;
}

function wj_json_output($data) {
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    echo wj_json_encode($data);
}

/* ---------------------------------------------------------------
 * 请求参数安全取值（避免未定义下标告警）
 * --------------------------------------------------------------- */
function wj_get($key, $default = '') {
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}
function wj_post($key, $default = '') {
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}
function wj_request($key, $default = '') {
    return isset($_REQUEST[$key]) ? $_REQUEST[$key] : $default;
}
function wj_server($key, $default = '') {
    return isset($_SERVER[$key]) ? $_SERVER[$key] : $default;
}

/* ---------------------------------------------------------------
 * 敏感配置加密（数据库里的 SMTP 密码等）
 * ---------------------------------------------------------------
 * 密钥由 ENCRYPT_KEY 派生，改动 ENCRYPT_KEY 会导致旧密文无法解密，
 * 因此换密钥时请同时把 config.php 里的密文重新填一次（或用 ENCRYPT_KEY_OLD 过渡）。
 * 优先使用 OpenSSL 的 AES-256-CBC；没有 OpenSSL 时降级为 HMAC-SHA256 + 异或，
 * 仍保证“数据库泄露不等于密码明文泄露”。
 */
if (!defined('WJ_SECRET_PREFIX')) define('WJ_SECRET_PREFIX', 'wjsec1:');

function wj_secret_key() {
    $key = '';
    if (defined('ENCRYPT_KEY') && ENCRYPT_KEY !== '') $key = (string)ENCRYPT_KEY;
    if ($key === '') $key = 'caihong-wjob-5120-default-key';
    return hash('sha256', $key, true);
}

function wj_secret_is_encrypted($stored) {
    return is_string($stored) && strncmp($stored, WJ_SECRET_PREFIX, strlen(WJ_SECRET_PREFIX)) === 0;
}

/* 加密：返回带前缀的密文；失败时返回 null */
function wj_secret_encrypt($plain) {
    if ($plain === '' || $plain === null) return null;
    $plain = (string)$plain;
    $key = wj_secret_key();

    if (function_exists('openssl_encrypt') && function_exists('openssl_random_pseudo_bytes')) {
        $iv = openssl_random_pseudo_bytes(16);
        if ($iv !== false) {
            $cipher = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            if ($cipher !== false) {
                $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
                return WJ_SECRET_PREFIX . base64_encode($iv . $mac . $cipher);
            }
        }
    }

    // 降级方案：随机盐 + 计数器式密钥流 + HMAC 校验
    if (function_exists('random_bytes')) $salt = random_bytes(16);
    elseif (function_exists('openssl_random_pseudo_bytes')) $salt = openssl_random_pseudo_bytes(16);
    else { $salt = ''; for ($i = 0; $i < 16; $i++) $salt .= chr(mt_rand(0, 255)); }

    $out = '';
    $plainLen = strlen($plain);
    for ($i = 0; $i < $plainLen; $i++) {
        $block = intval($i / 32);
        $stream = hash_hmac('sha256', $salt . $block, $key, true);
        $out .= chr(ord($plain[$i]) ^ ord($stream[$i % 32]));
    }
    $mac = hash_hmac('sha256', $salt . $out, $key, true);
    return WJ_SECRET_PREFIX . 'x' . base64_encode($salt . $mac . $out);
}

/* 解密：兼容明文（旧数据原样返回，由调用方负责回写升级） */
function wj_secret_decrypt($stored) {
    if ($stored === null || $stored === '') return '';
    $stored = (string)$stored;
    if (!wj_secret_is_encrypted($stored)) return $stored;

    $raw = base64_decode(substr($stored, strlen(WJ_SECRET_PREFIX)), true);
    if ($raw === false || strlen($raw) < 32) return '';
    $key = wj_secret_key();
    $iv = substr($raw, 0, 16);
    $mac = substr($raw, 16, 32);
    $cipher = substr($raw, 48);

    if (substr($stored, strlen(WJ_SECRET_PREFIX), 1) !== 'x') {
        // OpenSSL 分支
        if (!function_exists('openssl_decrypt')) return '';
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) return '';
        if (!hash_equals(hash_hmac('sha256', $iv . $cipher, $key, true), $mac)) return '';
        return $plain;
    }

    // 降级分支
    $salt = substr($raw, 0, 16);
    $mac2 = substr($raw, 16, 32);
    $body = substr($raw, 48);
    if (!hash_equals(hash_hmac('sha256', $salt . $body, $key, true), $mac2)) return '';
    $out = '';
    $bodyLen = strlen($body);
    for ($i = 0; $i < $bodyLen; $i++) {
        $block = intval($i / 32);
        $stream = hash_hmac('sha256', $salt . $block, $key, true);
        $out .= chr(ord($body[$i]) ^ ord($stream[$i % 32]));
    }
    return $out;
}

/* ---------------------------------------------------------------
 * 错误显示策略：config.php 中 define('DEBUG', true) 可在开发时打开
 * --------------------------------------------------------------- */
function wj_init_error_reporting() {
    if (defined('DEBUG') && DEBUG) {
        @ini_set('display_errors', '1');
        @ini_set('display_startup_errors', '1');
        @error_reporting(E_ALL);
    } else {
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        @ini_set('log_errors', '1');
        @error_reporting(0);
    }
}
