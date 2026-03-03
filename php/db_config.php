<?php
// php/db_config.php
/**
 * 轩轩个人网站 - 数据库连接配置
 */

// 数据库连接配置
$db_host = 'localhost';
$db_user = 'xuanxuan';
$db_pwd = 'xuan0.1';
$db_name = 'xuan_personal_website';

// 创建数据库连接
$conn = @mysqli_connect($db_host, $db_user, $db_pwd, $db_name);

if (!$conn) {
    // 尝试创建数据库
    $conn = @mysqli_connect($db_host, $db_user, $db_pwd);
    if ($conn) {
        $sql = "CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
        if (mysqli_query($conn, $sql)) {
            mysqli_select_db($conn, $db_name);
        } else {
            returnJson(500, '创建数据库失败: ' . mysqli_error($conn));
        }
    } else {
        returnJson(500, '数据库连接失败: ' . mysqli_connect_error());
    }
}

// 设置字符集
mysqli_set_charset($conn, 'utf8mb4');

// 设置时区
date_default_timezone_set('Asia/Shanghai');

/**
 * 返回JSON格式数据
 */
function returnJson($code, $msg, $data = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'code' => $code,
        'msg' => $msg,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 安全过滤输入
 */
function safeInput($input) {
    if (is_array($input)) {
        return array_map('safeInput', $input);
    }

    // 去除空格
    $input = trim($input);
    // 防止SQL注入
    $input = mysqli_real_escape_string($GLOBALS['conn'], $input);
    // 防止XSS攻击
    $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return $input;
}

/**
 * 检查必填参数
 */
function checkRequiredParams($params, $required) {
    foreach ($required as $param) {
        if (!isset($params[$param]) || empty(trim($params[$param]))) {
            returnJson(400, "参数 {$param} 不能为空");
        }
    }
}

/**
 * 验证邮箱格式
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * 记录日志
 */
function writeLog($message, $level = 'INFO') {
    $logFile = dirname(__DIR__) . '/logs/' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);

    // 确保日志目录存在
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logMessage = sprintf("[%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        $level,
        $message
    );

    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * 生成随机字符串
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

/**
 * 获取客户端IP
 */
function getClientIP() {
    $ip = '';
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

/**
 * 文件上传处理
 */
function handleFileUpload($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'], $maxSize = 2097152) {
    // 检查错误
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, '文件上传失败: ' . $file['error']];
    }

    // 检查文件类型
    if (!in_array($file['type'], $allowedTypes)) {
        return [false, '不支持的文件类型: ' . $file['type']];
    }

    // 检查文件大小
    if ($file['size'] > $maxSize) {
        return [false, '文件大小不能超过2MB'];
    }

    // 生成文件名
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = date('YmdHis') . '_' . generateRandomString(8) . '.' . $extension;
    $uploadPath = dirname(__DIR__) . '/uploads/' . $filename;
    $webPath = '/uploads/' . $filename;

    // 确保上传目录存在
    $uploadDir = dirname($uploadPath);
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // 移动文件
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [true, $webPath];
    } else {
        return [false, '文件保存失败'];
    }
}

// 开启SESSION（如果需要）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>