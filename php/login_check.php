<?php
// php/login_check.php
/**
 * 轩轩个人网站 - 后台登录校验
 */



session_start();

// 引入数据库配置文件（使用__DIR__确保路径正确，避免引入失败）
require_once __DIR__ . '/db_config.php';


global $conn;

// 处理跨域请求
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 获取请求方法
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? safeInput($_GET['action']) : '';

if ($method === 'POST') {
    $action = isset($_POST['action']) ? safeInput($_POST['action']) : $action;
}

// 登录功能
if ($action === 'login') {
    // 获取参数
    $username = isset($_POST['username']) ? safeInput($_POST['username']) : '';
    $password = isset($_POST['password']) ? safeInput($_POST['password']) : '';

    // 验证参数
    if (empty($username) || empty($password)) {
        returnJson(1, '用户名和密码不能为空');
    }

    // 查询用户
    $sql = "SELECT id, username, password, nickname, avatar FROM t_user WHERE username = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        returnJson(2, '用户不存在');
    }

    // 验证密码（使用MD5加密）
    if (md5($password) !== $user['password']) {
        returnJson(3, '密码错误');
    }

    // 登录成功，设置SESSION
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_name'] = $user['nickname'];
    $_SESSION['admin_avatar'] = $user['avatar'];
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['login_time'] = time();

    // 更新最后登录时间
    $updateSql = "UPDATE t_user SET login_time = NOW() WHERE id = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, 'i', $user['id']);
    mysqli_stmt_execute($updateStmt);

    // 记录登录日志
    writeLog("用户 {$username} 登录成功，IP: " . getClientIP(), 'INFO');

    returnJson(0, '登录成功', [
        'id' => $user['id'],
        'username' => $user['username'],
        'nickname' => $user['nickname'],
        'avatar' => $user['avatar']
    ]);
}

// 登出功能
elseif ($action === 'logout') {
    // 清除SESSION
    session_destroy();

    returnJson(0, '登出成功');
}

// 检查登录状态
elseif ($action === 'check') {
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        returnJson(0, '已登录', [
            'id' => $_SESSION['admin_id'],
            'name' => $_SESSION['admin_name'],
            'avatar' => $_SESSION['admin_avatar']
        ]);
    } else {
        returnJson(1, '未登录');
    }
}

// 修改密码
elseif ($action === 'change_password') {
    // 验证登录状态
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(1, '请先登录');
    }

    $oldPassword = isset($_POST['old_password']) ? safeInput($_POST['old_password']) : '';
    $newPassword = isset($_POST['new_password']) ? safeInput($_POST['new_password']) : '';

    if (empty($oldPassword) || empty($newPassword)) {
        returnJson(2, '密码不能为空');
    }

    if (strlen($newPassword) < 6) {
        returnJson(3, '新密码至少6位');
    }

    // 验证旧密码
    $userId = $_SESSION['admin_id'];
    $sql = "SELECT password FROM t_user WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (md5($oldPassword) !== $user['password']) {
        returnJson(4, '原密码错误');
    }

    // 更新密码
    $newPasswordHash = md5($newPassword);
    $updateSql = "UPDATE t_user SET password = ? WHERE id = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, 'si', $newPasswordHash, $userId);

    if (mysqli_stmt_execute($updateStmt)) {
        // 记录日志
        writeLog("用户ID {$userId} 修改密码成功", 'INFO');
        returnJson(0, '密码修改成功');
    } else {
        returnJson(5, '密码修改失败');
    }
}

// 默认返回
else {
    returnJson(404, '未知操作');
}
?>