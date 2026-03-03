<?php
// php/learning_api.php
global $conn;
/**
 * 轩轩个人网站 - 学习记录相关接口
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

// 获取学习记录列表（前台）
if ($action === 'latest') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

    $sql = "SELECT id, stage, course_name, learn_content, learn_time, status, remark 
            FROM t_learning 
            ORDER BY learn_time DESC, id DESC 
            LIMIT ?, ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $learnings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $learnings[] = $row;
    }

    returnJson(0, '获取成功', $learnings);
}

// 获取学习记录统计
elseif ($action === 'stats') {
    // 学习阶段统计
    $stageSql = "SELECT stage, COUNT(*) as count FROM t_learning GROUP BY stage";
    $stageResult = mysqli_query($conn, $stageSql);

    $stages = [];
    while ($row = mysqli_fetch_assoc($stageResult)) {
        $stages[] = $row;
    }

    // 状态统计
    $statusSql = "SELECT status, COUNT(*) as count FROM t_learning GROUP BY status";
    $statusResult = mysqli_query($conn, $statusSql);

    $statuses = [];
    while ($row = mysqli_fetch_assoc($statusResult)) {
        $statuses[] = $row;
    }

    // 总数
    $totalSql = "SELECT COUNT(*) as count FROM t_learning";
    $totalResult = mysqli_query($conn, $totalSql);
    $totalCount = mysqli_fetch_assoc($totalResult)['count'];

    returnJson(0, '获取成功', [
        'learningCount' => $totalCount,
        'stages' => $stages,
        'statuses' => $statuses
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

    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM t_learning";
    $countResult = mysqli_query($conn, $countSql);
    $total = mysqli_fetch_assoc($countResult)['total'];

    // 获取列表
    $sql = "SELECT id, stage, course_name, learn_content, learn_time, status, remark 
            FROM t_learning 
            ORDER BY learn_time DESC, id DESC 
            LIMIT ?, ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $learnings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $learnings[] = $row;
    }

    returnJson(0, '获取成功', [
        'list' => $learnings,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
}

// 添加学习记录
elseif ($action === 'add') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $stage = isset($_POST['stage']) ? safeInput($_POST['stage']) : '';
    $course_name = isset($_POST['course_name']) ? safeInput($_POST['course_name']) : '';
    $learn_content = isset($_POST['learn_content']) ? safeInput($_POST['learn_content']) : '';
    $learn_time = isset($_POST['learn_time']) ? safeInput($_POST['learn_time']) : '';
    $status = isset($_POST['status']) ? safeInput($_POST['status']) : '';
    $remark = isset($_POST['remark']) ? safeInput($_POST['remark']) : '';

    // 验证参数
    if (empty($stage)) {
        returnJson(1, '学习阶段不能为空');
    }
    if (empty($course_name)) {
        returnJson(2, '课程名称不能为空');
    }
    if (empty($learn_content)) {
        returnJson(3, '学习内容不能为空');
    }
    if (empty($learn_time)) {
        returnJson(4, '学习时间不能为空');
    }
    if (empty($status)) {
        returnJson(5, '学习状态不能为空');
    }

    // 验证日期格式
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $learn_time)) {
        returnJson(6, '日期格式不正确，应为YYYY-MM-DD');
    }

    // 插入数据
    $sql = "INSERT INTO t_learning (stage, course_name, learn_content, learn_time, status, remark) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssssss', $stage, $course_name, $learn_content, $learn_time, $status, $remark);

    if (mysqli_stmt_execute($stmt)) {
        $learningId = mysqli_insert_id($conn);

        // 记录日志
        writeLog("管理员添加学习记录: {$course_name} (ID: {$learningId})", 'INFO');

        returnJson(0, '添加成功', ['id' => $learningId]);
    } else {
        returnJson(7, '添加失败: ' . mysqli_error($conn));
    }
}

// 编辑学习记录
elseif ($action === 'edit') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $stage = isset($_POST['stage']) ? safeInput($_POST['stage']) : '';
    $course_name = isset($_POST['course_name']) ? safeInput($_POST['course_name']) : '';
    $learn_content = isset($_POST['learn_content']) ? safeInput($_POST['learn_content']) : '';
    $learn_time = isset($_POST['learn_time']) ? safeInput($_POST['learn_time']) : '';
    $status = isset($_POST['status']) ? safeInput($_POST['status']) : '';
    $remark = isset($_POST['remark']) ? safeInput($_POST['remark']) : '';

    if ($id <= 0) {
        returnJson(1, '无效的记录ID');
    }

    // 验证参数
    if (empty($stage)) {
        returnJson(2, '学习阶段不能为空');
    }
    if (empty($course_name)) {
        returnJson(3, '课程名称不能为空');
    }
    if (empty($learn_content)) {
        returnJson(4, '学习内容不能为空');
    }
    if (empty($learn_time)) {
        returnJson(5, '学习时间不能为空');
    }
    if (empty($status)) {
        returnJson(6, '学习状态不能为空');
    }

    // 验证日期格式
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $learn_time)) {
        returnJson(7, '日期格式不正确，应为YYYY-MM-DD');
    }

    // 检查记录是否存在
    $checkSql = "SELECT id FROM t_learning WHERE id = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, 'i', $id);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkResult) === 0) {
        returnJson(8, '学习记录不存在');
    }

    // 更新数据
    $sql = "UPDATE t_learning 
            SET stage = ?, course_name = ?, learn_content = ?, learn_time = ?, status = ?, remark = ? 
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssssssi', $stage, $course_name, $learn_content, $learn_time, $status, $remark, $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员编辑学习记录: {$course_name} (ID: {$id})", 'INFO');

        returnJson(0, '更新成功');
    } else {
        returnJson(9, '更新失败: ' . mysqli_error($conn));
    }
}

// 删除学习记录
elseif ($action === 'delete') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的记录ID');
    }

    // 删除数据
    $sql = "DELETE FROM t_learning WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员删除学习记录 (ID: {$id})", 'INFO');

        returnJson(0, '删除成功');
    } else {
        returnJson(2, '删除失败: ' . mysqli_error($conn));
    }
}

// 获取学习记录编辑信息
elseif ($action === 'get_edit_info') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的记录ID');
    }

    $sql = "SELECT id, stage, course_name, learn_content, learn_time, status, remark 
            FROM t_learning WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $learning = mysqli_fetch_assoc($result);

    if (!$learning) {
        returnJson(2, '学习记录不存在');
    }

    returnJson(0, '获取成功', $learning);
}

// 获取后台统计数据
elseif ($action === 'admin_stats') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    // 学习记录总数
    $totalSql = "SELECT COUNT(*) as count FROM t_learning";
    $totalResult = mysqli_query($conn, $totalSql);
    $totalCount = mysqli_fetch_assoc($totalResult)['count'];

    // 今日新增
    $todaySql = "SELECT COUNT(*) as count FROM t_learning WHERE DATE(learn_time) = CURDATE()";
    $todayResult = mysqli_query($conn, $todaySql);
    $todayCount = mysqli_fetch_assoc($todayResult)['count'];

    // 按状态统计
    $statusSql = "SELECT status, COUNT(*) as count FROM t_learning GROUP BY status";
    $statusResult = mysqli_query($conn, $statusSql);

    $statusCounts = [];
    while ($row = mysqli_fetch_assoc($statusResult)) {
        $statusCounts[$row['status']] = $row['count'];
    }

    returnJson(0, '获取成功', [
        'learningCount' => $totalCount,
        'todayLearnings' => $todayCount,
        'statusCounts' => $statusCounts
    ]);
}

// 默认返回
else {
    returnJson(404, '未知操作');
}
?>