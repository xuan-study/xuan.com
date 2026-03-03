<?php

// php/blog_api.php
/**
 * 轩轩个人网站 - 博客相关接口
 */

require_once 'db_config.php';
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

// 获取请求方法和动作
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? safeInput($_GET['action']) : '';

if ($method === 'POST') {
    $action = isset($_POST['action']) ? safeInput($_POST['action']) : $action;
}

// 获取博客列表（前台）
if ($action === 'latest') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

    $sql = "SELECT id, title, content, category, cover, view_count, create_time 
            FROM t_blog 
            WHERE is_publish = 1 
            ORDER BY create_time DESC 
            LIMIT ?, ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

// 初始化博客数组
    $blogs = [];

// 循环读取数据库查询结果的每一行
    while ($row = mysqli_fetch_assoc($result)) {
        // 1. 先去除content字段中的所有HTML标签
        $pureContent = strip_tags($row['content']);

        // 3. 拼接省略号，赋值给excerpt字段
        $row['excerpt'] = $pureContent . '...';

        // 4. 将处理后的行数据加入博客数组
        $blogs[] = $row;
    }

    returnJson(0, '获取成功', $blogs);
} // 获取博客详情
elseif ($action === 'detail') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的博客ID');
    }

    // 增加浏览量
    $updateSql = "UPDATE t_blog SET view_count = view_count + 1 WHERE id = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, 'i', $id);
    mysqli_stmt_execute($updateStmt);

    // 获取博客详情
    $sql = "SELECT id, title, content, category, cover, view_count, create_time, update_time 
            FROM t_blog 
            WHERE id = ? AND is_publish = 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $blog = mysqli_fetch_assoc($result);

    if (!$blog) {
        returnJson(2, '博客不存在或未发布');
    }

    // 获取上一篇和下一篇
    $prevSql = "SELECT id, title FROM t_blog WHERE id < ? AND is_publish = 1 ORDER BY id DESC LIMIT 1";
    $prevStmt = mysqli_prepare($conn, $prevSql);
    mysqli_stmt_bind_param($prevStmt, 'i', $id);
    mysqli_stmt_execute($prevStmt);
    $prevResult = mysqli_stmt_get_result($prevStmt);
    $prevBlog = mysqli_fetch_assoc($prevResult);

    $nextSql = "SELECT id, title FROM t_blog WHERE id > ? AND is_publish = 1 ORDER BY id ASC LIMIT 1";
    $nextStmt = mysqli_prepare($conn, $nextSql);
    mysqli_stmt_bind_param($nextStmt, 'i', $id);
    mysqli_stmt_execute($nextStmt);
    $nextResult = mysqli_stmt_get_result($nextStmt);
    $nextBlog = mysqli_fetch_assoc($nextResult);

    returnJson(0, '获取成功', [
        'blog' => $blog,
        'prev' => $prevBlog,
        'next' => $nextBlog
    ]);
} // 按分类获取博客
elseif ($action === 'category') {
    $category = isset($_GET['category']) ? safeInput($_GET['category']) : '';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;

    if (empty($category)) {
        returnJson(1, '请选择分类');
    }

    $sql = "SELECT id, title, content, category, cover, view_count, create_time 
            FROM t_blog 
            WHERE category = ? AND is_publish = 1 
            ORDER BY create_time DESC 
            LIMIT ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $category, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $blogs = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['excerpt'] = mb_substr(strip_tags($row['content']), 0, 100, 'UTF-8') . '...';
        $blogs[] = $row;
    }

    returnJson(0, '获取成功', $blogs);
} // 搜索博客
elseif ($action === 'search') {
    $keyword = isset($_GET['keyword']) ? safeInput($_GET['keyword']) : '';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;

    if (empty($keyword)) {
        returnJson(1, '请输入关键词');
    }

    $sql = "SELECT id, title, content, category, cover, view_count, create_time 
            FROM t_blog 
            WHERE (title LIKE ? OR content LIKE ?) AND is_publish = 1 
            ORDER BY create_time DESC 
            LIMIT ?";

    $searchKeyword = "%{$keyword}%";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssi', $searchKeyword, $searchKeyword, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $blogs = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['excerpt'] = mb_substr(strip_tags($row['content']), 0, 100, 'UTF-8') . '...';
        $blogs[] = $row;
    }

    returnJson(0, '获取成功', $blogs);
} // 获取博客统计
elseif ($action === 'stats') {
    // 博客总数
    $totalSql = "SELECT COUNT(*) as count FROM t_blog WHERE is_publish = 1";
    $totalResult = mysqli_query($conn, $totalSql);
    $totalCount = mysqli_fetch_assoc($totalResult)['count'];

    // 今日新增
    $todaySql = "SELECT COUNT(*) as count FROM t_blog WHERE DATE(create_time) = CURDATE() AND is_publish = 1";
    $todayResult = mysqli_query($conn, $todaySql);
    $todayCount = mysqli_fetch_assoc($todayResult)['count'];

    // 热门分类
    $categorySql = "SELECT category, COUNT(*) as count FROM t_blog WHERE is_publish = 1 GROUP BY category ORDER BY count DESC LIMIT 5";
    $categoryResult = mysqli_query($conn, $categorySql);

    $categories = [];
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categories[] = $row;
    }

    returnJson(0, '获取成功', [
        'blogCount' => $totalCount,
        'todayBlogs' => $todayCount,
        'categories' => $categories
    ]);
} // 后台管理接口
elseif ($action === 'admin_list') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM t_blog";
    $countResult = mysqli_query($conn, $countSql);
    $total = mysqli_fetch_assoc($countResult)['total'];

    // 获取列表
    $sql = "SELECT id, title, category, cover, is_publish, view_count, create_time 
            FROM t_blog 
            ORDER BY create_time DESC 
            LIMIT ?, ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $blogs = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $blogs[] = $row;
    }

    returnJson(0, '获取成功', [
        'list' => $blogs,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
} // 添加博客
elseif ($action === 'add') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $title = isset($_POST['title']) ? safeInput($_POST['title']) : '';
    $content = isset($_POST['content']) ? $_POST['content'] : ''; // 内容不进行HTML转义
    $category = isset($_POST['category']) ? safeInput($_POST['category']) : '';
    $is_publish = isset($_POST['is_publish']) ? intval($_POST['is_publish']) : 0;

    // 验证参数
    if (empty($title)) {
        returnJson(1, '标题不能为空');
    }
    if (empty($content)) {
        returnJson(2, '内容不能为空');
    }
    if (empty($category)) {
        returnJson(3, '请选择分类');
    }

    // 处理封面图片上传
    $cover = '';
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        list($success, $result) = handleFileUpload($_FILES['cover']);
        if ($success) {
            $cover = $result;
        } else {
            returnJson(4, $result);
        }
    }

    // 插入数据
    $sql = "INSERT INTO t_blog (title, content, category, cover, is_publish) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssssi', $title, $content, $category, $cover, $is_publish);

    if (mysqli_stmt_execute($stmt)) {
        $blogId = mysqli_insert_id($conn);

        // 记录日志
        writeLog("管理员添加博客: {$title} (ID: {$blogId})", 'INFO');

        returnJson(0, '添加成功', ['id' => $blogId]);
    } else {
        returnJson(5, '添加失败: ' . mysqli_error($conn));
    }
} // 编辑博客
elseif ($action === 'edit') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $title = isset($_POST['title']) ? safeInput($_POST['title']) : '';
    $content = isset($_POST['content']) ? $_POST['content'] : '';
    $category = isset($_POST['category']) ? safeInput($_POST['category']) : '';
    $is_publish = isset($_POST['is_publish']) ? intval($_POST['is_publish']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的博客ID');
    }

    // 验证参数
    if (empty($title)) {
        returnJson(2, '标题不能为空');
    }
    if (empty($content)) {
        returnJson(3, '内容不能为空');
    }
    if (empty($category)) {
        returnJson(4, '请选择分类');
    }

    // 检查博客是否存在
    $checkSql = "SELECT id FROM t_blog WHERE id = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, 'i', $id);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkResult) === 0) {
        returnJson(5, '博客不存在');
    }

    // 处理封面图片上传
    $coverUpdate = '';
    $coverParam = '';
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        list($success, $result) = handleFileUpload($_FILES['cover']);
        if ($success) {
            $coverUpdate = ", cover = ?";
            $coverParam = $result;
        } else {
            returnJson(6, $result);
        }
    }

    // 更新数据
    if (!empty($coverUpdate)) {
        $sql = "UPDATE t_blog SET title = ?, content = ?, category = ?, is_publish = ?{$coverUpdate}, update_time = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssisi', $title, $content, $category, $is_publish, $coverParam, $id);
    } else {
        $sql = "UPDATE t_blog SET title = ?, content = ?, category = ?, is_publish = ?, update_time = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssii', $title, $content, $category, $is_publish, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员编辑博客: {$title} (ID: {$id})", 'INFO');

        returnJson(0, '更新成功');
    } else {
        returnJson(7, '更新失败: ' . mysqli_error($conn));
    }
} // 删除博客
elseif ($action === 'delete') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的博客ID');
    }

    // 删除数据
    $sql = "DELETE FROM t_blog WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        // 记录日志
        writeLog("管理员删除博客 (ID: {$id})", 'INFO');

        returnJson(0, '删除成功');
    } else {
        returnJson(2, '删除失败: ' . mysqli_error($conn));
    }
} // 切换发布状态
elseif ($action === 'toggle_publish') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $publish_action = isset($_POST['publish_action']) ? safeInput($_POST['publish_action']) : '';

    if ($id <= 0) {
        returnJson(1, '无效的博客ID');
    }

    $is_publish = $publish_action === 'publish' ? 1 : 0;

    // 更新状态
    $sql = "UPDATE t_blog SET is_publish = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $is_publish, $id);

    if (mysqli_stmt_execute($stmt)) {
        $actionText = $is_publish ? '发布' : '取消发布';
        writeLog("管理员{$actionText}博客 (ID: {$id})", 'INFO');

        returnJson(0, '操作成功');
    } else {
        returnJson(2, '操作失败: ' . mysqli_error($conn));
    }
} // 获取博客编辑信息
elseif ($action === 'get_edit_info') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        returnJson(1, '无效的博客ID');
    }

    $sql = "SELECT id, title, content, category, cover, is_publish FROM t_blog WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $blog = mysqli_fetch_assoc($result);

    if (!$blog) {
        returnJson(2, '博客不存在');
    }

    returnJson(0, '获取成功', $blog);
} // 获取后台统计数据
elseif ($action === 'admin_stats') {
    // 验证管理员登录
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        returnJson(401, '请先登录');
    }

    // 博客统计
    $blogTotalSql = "SELECT COUNT(*) as count FROM t_blog";
    $blogTodaySql = "SELECT COUNT(*) as count FROM t_blog WHERE DATE(create_time) = CURDATE()";
    $blogPublishedSql = "SELECT COUNT(*) as count FROM t_blog WHERE is_publish = 1";
    $blogDraftSql = "SELECT COUNT(*) as count FROM t_blog WHERE is_publish = 0";

    $blogTotal = mysqli_fetch_assoc(mysqli_query($conn, $blogTotalSql))['count'];
    $blogToday = mysqli_fetch_assoc(mysqli_query($conn, $blogTodaySql))['count'];
    $blogPublished = mysqli_fetch_assoc(mysqli_query($conn, $blogPublishedSql))['count'];
    $blogDraft = mysqli_fetch_assoc(mysqli_query($conn, $blogDraftSql))['count'];

    returnJson(0, '获取成功', [
        'blogCount' => $blogTotal,
        'todayBlogs' => $blogToday,
        'publishedBlogs' => $blogPublished,
        'draftBlogs' => $blogDraft
    ]);
} // 默认返回
else {
    returnJson(404, '未知操作');
}
?>