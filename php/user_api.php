<?php
// php/user_api.php
global $conn;
/**
 * 轩轩个人网站 - 用户管理相关接口
 */

require_once 'db_config.php';

// 处理跨域请求
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// 处理OPTIONS请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 获取请求方法和动作
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? safeInput($_GET['action']) : '';

if ($method === 'POST') {
    $action = isset($_POST['action']) ? safeInput($_POST['action']) : $action;
}

// 获取用户列表（后台管理）
if ($action === 'list') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    // 获取查询条件
    $search = isset($_GET['search']) ? safeInput($_GET['search']) : '';

    // 构建查询条件
    $where = '1=1';
    $params = [];
    $types = '';

    if (!empty($search)) {
        $where .= " AND (username LIKE ? OR nickname LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= 'ss';
    }

    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM t_user WHERE {$where}";
    $countStmt = mysqli_prepare($conn, $countSql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($countStmt, $types, ...$params);
    }
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $total = mysqli_fetch_assoc($countResult)['total'];

    // 获取用户列表
    $sql = "SELECT id, username, nickname, avatar, create_time, login_time, 
                   IF(login_time IS NOT NULL AND login_time > DATE_SUB(NOW(), INTERVAL 30 DAY), 1, 0) as is_active 
            FROM t_user 
            WHERE {$where} 
            ORDER BY create_time DESC 
            LIMIT ?, ?";

    // 添加分页参数
    $params[] = $offset;
    $params[] = $limit;
    $types .= 'ii';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $users = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }

    // 获取统计信息
    $statsSql = "SELECT 
                    COUNT(*) as totalUsers,
                    COUNT(CASE WHEN login_time IS NOT NULL AND login_time > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as activeUsers,
                    COUNT(CASE WHEN DATE(create_time) = CURDATE() THEN 1 END) as todayUsers
                 FROM t_user";
    $statsResult = mysqli_query($conn, $statsSql);
    $stats = mysqli_fetch_assoc($statsResult);

    returnJson(0, '获取成功', [
        'list' => $users,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit),
        'stats' => $stats
    ]);
}

// 获取用户详情
elseif ($action === 'detail') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的用户ID');
    }

    $sql = "SELECT id, username, nickname, avatar, create_time, login_time 
            FROM t_user WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        returnJson(2, '用户不存在');
    }

    returnJson(0, '获取成功', $user);
}

// 添加用户
elseif ($action === 'add') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $username = isset($_POST['username']) ? safeInput($_POST['username']) : '';
    $password = isset($_POST['password']) ? safeInput($_POST['password']) : '';
    $nickname = isset($_POST['nickname']) ? safeInput($_POST['nickname']) : '';
    $avatar = isset($_POST['avatar']) ? safeInput($_POST['avatar']) : '';
    $role = isset($_POST['role']) ? safeInput($_POST['role']) : 'editor';

    // 验证参数
    if (empty($username)) {
        returnJson(1, '用户名不能为空');
    }
    if (strlen($username) < 2 || strlen($username) > 20) {
        returnJson(2, '用户名长度应为2-20个字符');
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        returnJson(3, '用户名只能包含字母、数字和下划线');
    }

    if (empty($password)) {
        returnJson(4, '密码不能为空');
    }
    if (strlen($password) < 1 || strlen($password) > 20) {
        returnJson(5, '密码长度应为1-20个字符');
    }

    if (empty($nickname)) {
        returnJson(6, '昵称不能为空');
    }
    if (strlen($nickname) < 1 || strlen($nickname) > 20) {
        returnJson(7, '昵称长度应为1-20个字符');
    }

    // 检查用户名是否已存在
    $checkSql = "SELECT id FROM t_user WHERE username = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, 's', $username);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkResult) > 0) {
        returnJson(8, '用户名已存在');
    }

    // 密码加密
    $passwordHash = md5($password);

    // 插入用户数据
    $sql = "INSERT INTO t_user (username, password, nickname, avatar) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssss', $username, $passwordHash, $nickname, $avatar);

    if (mysqli_stmt_execute($stmt)) {
        $userId = mysqli_insert_id($conn);

        // 记录日志
        writeLog("管理员添加用户: {$username} (ID: {$userId})", 'INFO');

        returnJson(0, '用户添加成功', ['id' => $userId]);
    } else {
        returnJson(9, '添加失败: ' . mysqli_error($conn));
    }
}

// 编辑用户
elseif ($action === 'edit') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $nickname = isset($_POST['nickname']) ? safeInput($_POST['nickname']) : '';
    $avatar = isset($_POST['avatar']) ? safeInput($_POST['avatar']) : '';
    $password = isset($_POST['password']) ? safeInput($_POST['password']) : '';

    if ($id <= 0) {
        returnJson(1, '无效的用户ID');
    }

    // 验证参数
    if (empty($nickname)) {
        returnJson(2, '昵称不能为空');
    }
    if (strlen($nickname) < 2 || strlen($nickname) > 20) {
        returnJson(3, '昵称长度应为2-20个字符');
    }

    if (!empty($password) && (strlen($password) < 6 || strlen($password) > 20)) {
        returnJson(4, '密码长度应为6-20个字符');
    }

    // 检查用户是否存在
    $checkSql = "SELECT id FROM t_user WHERE id = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, 'i', $id);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkResult) === 0) {
        returnJson(5, '用户不存在');
    }

    // 构建更新SQL
    if (!empty($password)) {
        // 更新密码和昵称
        $passwordHash = md5($password);
        $sql = "UPDATE t_user SET nickname = ?, avatar = ?, password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssi', $nickname, $avatar, $passwordHash, $id);
    } else {
        // 只更新昵称和头像
        $sql = "UPDATE t_user SET nickname = ?, avatar = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssi', $nickname, $avatar, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员编辑用户 (ID: {$id})", 'INFO');

        returnJson(0, '用户更新成功');
    } else {
        returnJson(6, '更新失败: ' . mysqli_error($conn));
    }
}

// 删除用户
elseif ($action === 'delete') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的用户ID');
    }

    // 检查是否为当前登录用户
    if ($id == $_SESSION['admin_id']) {
        returnJson(2, '不能删除当前登录的用户');
    }

    // 检查是否还有管理员用户
    $adminCountSql = "SELECT COUNT(*) as count FROM t_user WHERE id != ?";
    $adminCountStmt = mysqli_prepare($conn, $adminCountSql);
    mysqli_stmt_bind_param($adminCountStmt, 'i', $id);
    mysqli_stmt_execute($adminCountStmt);
    $adminCountResult = mysqli_stmt_get_result($adminCountStmt);
    $adminCount = mysqli_fetch_assoc($adminCountResult)['count'];

    if ($adminCount == 0) {
        returnJson(3, '不能删除最后一个管理员用户');
    }

    // 删除用户
    $sql = "DELETE FROM t_user WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员删除用户 (ID: {$id})", 'INFO');

        returnJson(0, '用户删除成功');
    } else {
        returnJson(4, '删除失败: ' . mysqli_error($conn));
    }
}

// 切换用户状态
elseif ($action === 'toggle_status') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;

    if ($id <= 0) {
        returnJson(1, '无效的用户ID');
    }

    // 检查是否为当前登录用户
    if ($id == $_SESSION['admin_id']) {
        returnJson(2, '不能修改当前登录用户的状态');
    }

    // 这里实际上没有is_active字段，我们通过更新login_time来模拟状态
    if ($status == 1) {
        // 启用用户：设置登录时间为当前时间
        $sql = "UPDATE t_user SET login_time = NOW() WHERE id = ?";
    } else {
        // 禁用用户：清空登录时间
        $sql = "UPDATE t_user SET login_time = NULL WHERE id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        $statusText = $status == 1 ? '启用' : '禁用';
        writeLog("管理员{$statusText}用户 (ID: {$id})", 'INFO');

        returnJson(0, '操作成功');
    } else {
        returnJson(3, '操作失败: ' . mysqli_error($conn));
    }
}

// 修改密码（管理员为其他用户修改）
elseif ($action === 'change_password') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $oldPassword = isset($_POST['old_password']) ? safeInput($_POST['old_password']) : '';
    $newPassword = isset($_POST['new_password']) ? safeInput($_POST['new_password']) : '';

    if ($id <= 0) {
        returnJson(1, '无效的用户ID');
    }

    if (empty($newPassword)) {
        returnJson(2, '新密码不能为空');
    }

    if (strlen($newPassword) < 6 || strlen($newPassword) > 20) {
        returnJson(3, '新密码长度应为6-20个字符');
    }

    // 如果是修改其他用户的密码，不需要验证原密码
    if ($id != $_SESSION['admin_id']) {
        // 管理员修改其他用户的密码
        $newPasswordHash = md5($newPassword);
        $sql = "UPDATE t_user SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'si', $newPasswordHash, $id);

        if (mysqli_stmt_execute($stmt)) {
            writeLog("管理员修改用户密码 (ID: {$id})", 'INFO');
            returnJson(0, '密码修改成功');
        } else {
            returnJson(4, '密码修改失败: ' . mysqli_error($conn));
        }
    } else {
        // 用户修改自己的密码，需要验证原密码
        if (empty($oldPassword)) {
            returnJson(5, '原密码不能为空');
        }

        // 验证原密码
        $checkSql = "SELECT password FROM t_user WHERE id = ?";
        $checkStmt = mysqli_prepare($conn, $checkSql);
        mysqli_stmt_bind_param($checkStmt, 'i', $id);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $user = mysqli_fetch_assoc($checkResult);

        if (!$user) {
            returnJson(6, '用户不存在');
        }

        if (md5($oldPassword) !== $user['password']) {
            returnJson(7, '原密码错误');
        }

        // 更新密码
        $newPasswordHash = md5($newPassword);
        $updateSql = "UPDATE t_user SET password = ? WHERE id = ?";
        $updateStmt = mysqli_prepare($conn, $updateSql);
        mysqli_stmt_bind_param($updateStmt, 'si', $newPasswordHash, $id);

        if (mysqli_stmt_execute($updateStmt)) {
            writeLog("用户修改密码 (ID: {$id})", 'INFO');
            returnJson(0, '密码修改成功');
        } else {
            returnJson(8, '密码修改失败: ' . mysqli_error($conn));
        }
    }
}

// 获取用户统计信息
elseif ($action === 'stats') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    // 用户总数
    $totalSql = "SELECT COUNT(*) as count FROM t_user";
    $totalResult = mysqli_query($conn, $totalSql);
    $totalCount = mysqli_fetch_assoc($totalResult)['count'];

    // 活跃用户数（30天内登录过）
    $activeSql = "SELECT COUNT(*) as count FROM t_user WHERE login_time IS NOT NULL AND login_time > DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $activeResult = mysqli_query($conn, $activeSql);
    $activeCount = mysqli_fetch_assoc($activeResult)['count'];

    // 今日新增用户数
    $todaySql = "SELECT COUNT(*) as count FROM t_user WHERE DATE(create_time) = CURDATE()";
    $todayResult = mysqli_query($conn, $todaySql);
    $todayCount = mysqli_fetch_assoc($todayResult)['count'];

    returnJson(0, '获取成功', [
        'totalUsers' => $totalCount,
        'activeUsers' => $activeCount,
        'todayUsers' => $todayCount
    ]);
}

// 获取当前登录用户信息
elseif ($action === 'current') {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '未登录');
    }

    $userId = $_SESSION['admin_id'];

    $sql = "SELECT id, username, nickname, avatar, create_time, login_time 
            FROM t_user WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        returnJson(2, '用户不存在');
    }

    returnJson(0, '获取成功', $user);
}

// 默认返回
else {
    returnJson(404, '未知操作');
}
?>