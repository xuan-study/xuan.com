<?php
// php/message_api.php
global $conn;
/**
 * 轩轩个人网站 - 留言相关接口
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

// 提交留言（前台）
if ($action === 'submit') {
    $visitor_name = isset($_POST['visitorName']) ? safeInput($_POST['visitorName']) : '';
    $visitor_email = isset($_POST['visitorEmail']) ? safeInput($_POST['visitorEmail']) : '';
    $content = isset($_POST['content']) ? safeInput($_POST['content']) : '';

    // 验证参数
    if (empty($visitor_name)) {
        returnJson(1, '姓名不能为空');
    }
    if (strlen($visitor_name) < 2) {
        returnJson(2, '姓名至少2个字符');
    }
    if (strlen($visitor_name) > 50) {
        returnJson(3, '姓名不能超过50个字符');
    }

    if (!empty($visitor_email) && !validateEmail($visitor_email)) {
        returnJson(4, '邮箱格式不正确');
    }

    if (empty($content)) {
        returnJson(5, '留言内容不能为空');
    }
    if (strlen($content) < 5) {
        returnJson(6, '留言内容至少5个字符');
    }
    if (strlen($content) > 500) {
        returnJson(7, '留言内容不能超过500个字符');
    }

    // 防止频繁提交
    $ip = getClientIP();
    $timeLimit = time() - 60; // 60秒内只能提交一次

    $checkSql = "SELECT COUNT(*) as count FROM t_message WHERE create_time > FROM_UNIXTIME(?) AND visitor_ip = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, 'is', $timeLimit, $ip);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    $checkData = mysqli_fetch_assoc($checkResult);

    if ($checkData['count'] > 0) {
        returnJson(8, '请勿频繁提交，稍后再试');
    }

    // 插入数据
    $sql = "INSERT INTO t_message (visitor_name, visitor_email, content, visitor_ip) 
            VALUES (?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssss', $visitor_name, $visitor_email, $content, $ip);

    if (mysqli_stmt_execute($stmt)) {
        $messageId = mysqli_insert_id($conn);

        // 记录日志
        writeLog("访客留言: {$visitor_name} (IP: {$ip})", 'INFO');

        returnJson(0, '留言提交成功，感谢你的反馈！', ['id' => $messageId]);
    } else {
        returnJson(9, '留言提交失败: ' . mysqli_error($conn));
    }
}

// 加载留言列表（前台）
elseif ($action === 'load') {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM t_message";
    $countResult = mysqli_query($conn, $countSql);
    $total = mysqli_fetch_assoc($countResult)['total'];

    // 获取列表（只显示有回复或最新的留言）
    $sql = "SELECT id, visitor_name, content, reply, create_time, reply_time 
            FROM t_message 
            WHERE reply IS NOT NULL OR id IN (
                SELECT id FROM t_message ORDER BY create_time DESC LIMIT 10
            )
            ORDER BY create_time DESC 
            LIMIT ?, ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }

    returnJson(0, '获取成功', [
        'list' => $messages,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
}

// 后台管理接口
elseif ($action === 'admin_list') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    // 获取查询条件
    $search = isset($_GET['search']) ? safeInput($_GET['search']) : '';
    $is_read = isset($_GET['is_read']) ? intval($_GET['is_read']) : -1;
    $has_reply = isset($_GET['has_reply']) ? intval($_GET['has_reply']) : -1;

    // 构建查询条件
    $where = '1=1';
    $params = [];
    $types = '';

    if (!empty($search)) {
        $where .= " AND (visitor_name LIKE ? OR content LIKE ? OR reply LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= 'sss';
    }

    if ($is_read !== -1) {
        $where .= " AND is_read = ?";
        $params[] = $is_read;
        $types .= 'i';
    }

    if ($has_reply === 1) {
        $where .= " AND reply IS NOT NULL AND reply != ''";
    } elseif ($has_reply === 0) {
        $where .= " AND (reply IS NULL OR reply = '')";
    }

    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM t_message WHERE {$where}";
    $countStmt = mysqli_prepare($conn, $countSql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($countStmt, $types, ...$params);
    }
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $total = mysqli_fetch_assoc($countResult)['total'];

    // 获取列表
    $sql = "SELECT id, visitor_name, visitor_email, content, reply, create_time, reply_time, is_read, visitor_ip 
            FROM t_message 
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

    $messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }

    // 标记为已读
    if ($page === 1) {
        $markReadSql = "UPDATE t_message SET is_read = 1 WHERE is_read = 0";
        mysqli_query($conn, $markReadSql);
    }

    returnJson(0, '获取成功', [
        'list' => $messages,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
}

// 回复留言
elseif ($action === 'reply') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $reply = isset($_POST['reply']) ? safeInput($_POST['reply']) : '';

    if ($id <= 0) {
        returnJson(1, '无效的留言ID');
    }

    if (empty($reply)) {
        returnJson(2, '回复内容不能为空');
    }

    if (strlen($reply) > 500) {
        returnJson(3, '回复内容不能超过500个字符');
    }

    // 更新数据
    $sql = "UPDATE t_message SET reply = ?, reply_time = NOW(), is_read = 1 WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $reply, $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员回复留言 (ID: {$id})", 'INFO');

        returnJson(0, '回复成功');
    } else {
        returnJson(4, '回复失败: ' . mysqli_error($conn));
    }
}

// 删除留言
elseif ($action === 'delete') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的留言ID');
    }

    // 删除数据
    $sql = "DELETE FROM t_message WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员删除留言 (ID: {$id})", 'INFO');

        returnJson(0, '删除成功');
    } else {
        returnJson(2, '删除失败: ' . mysqli_error($conn));
    }
}

// 获取留言详情
elseif ($action === 'detail') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的留言ID');
    }

    $sql = "SELECT id, visitor_name, visitor_email, content, reply, create_time, reply_time, is_read, visitor_ip 
            FROM t_message WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $message = mysqli_fetch_assoc($result);

    if (!$message) {
        returnJson(2, '留言不存在');
    }

    returnJson(0, '获取成功', $message);
}

// 标记为已读/未读
elseif ($action === 'mark_read') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $is_read = isset($_POST['is_read']) ? intval($_POST['is_read']) : 1;

    if ($id <= 0) {
        returnJson(1, '无效的留言ID');
    }

    $is_read = $is_read ? 1 : 0;

    // 更新数据
    $sql = "UPDATE t_message SET is_read = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $is_read, $id);

    if (mysqli_stmt_execute($stmt)) {
        $statusText = $is_read ? '已读' : '未读';
        writeLog("管理员标记留言为{$statusText} (ID: {$id})", 'INFO');

        returnJson(0, '操作成功');
    } else {
        returnJson(2, '操作失败: ' . mysqli_error($conn));
    }
}

// 获取后台统计数据
elseif ($action === 'admin_stats') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    // 留言总数
    $totalSql = "SELECT COUNT(*) as count FROM t_message";
    $totalResult = mysqli_query($conn, $totalSql);
    $totalCount = mysqli_fetch_assoc($totalResult)['count'];

    // 未读留言数
    $unreadSql = "SELECT COUNT(*) as count FROM t_message WHERE is_read = 0";
    $unreadResult = mysqli_query($conn, $unreadSql);
    $unreadCount = mysqli_fetch_assoc($unreadResult)['count'];

    // 已回复留言数
    $repliedSql = "SELECT COUNT(*) as count FROM t_message WHERE reply IS NOT NULL AND reply != ''";
    $repliedResult = mysqli_query($conn, $repliedSql);
    $repliedCount = mysqli_fetch_assoc($repliedResult)['count'];

    // 今日留言数
    $todaySql = "SELECT COUNT(*) as count FROM t_message WHERE DATE(create_time) = CURDATE()";
    $todayResult = mysqli_query($conn, $todaySql);
    $todayCount = mysqli_fetch_assoc($todayResult)['count'];

    returnJson(0, '获取成功', [
        'messageCount' => $totalCount,
        'unreadMessages' => $unreadCount,
        'repliedMessages' => $repliedCount,
        'todayMessages' => $todayCount
    ]);
}

// 默认返回
else {
    returnJson(404, '未知操作');
}
?>