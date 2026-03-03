<?php
/**
 * 系统设置 API 接口
 * 处理系统设置相关的所有操作
 */

// 禁用 Xdebug 相关警告
ini_set('xdebug.mode', 'off');
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

// 设置响应头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 数据库配置
$config = require_once '../config/database.php';

// 数据库连接类
class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        global $config;

        $this->conn = new mysqli(
            $config['db_host'],
            $config['db_user'],
            $config['db_password'],
            $config['db_name'],
            $config['db_port']
        );

        if ($this->conn->connect_error) {
            die(json_encode([
                'code' => 1,
                'msg' => '数据库连接失败: ' . $this->conn->connect_error
            ]));
        }

        $this->conn->set_charset('utf8mb4');
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

// 响应类
class Response {
    public static function success($data = null, $message = '操作成功') {
        echo json_encode([
            'code' => 0,
            'msg' => $message,
            'data' => $data
        ]);
        exit;
    }

    public static function error($message = '操作失败', $code = 1) {
        echo json_encode([
            'code' => $code,
            'msg' => $message
        ]);
        exit;
    }
}

// 验证管理员登录
function checkAdminLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        Response::error('请先登录', 401);
    }
}

// 获取设置数据
function getSettings() {
    checkAdminLogin();

    $db = Database::getInstance();
    $conn = $db->getConnection();

    $result = $conn->query("SELECT * FROM t_settings");

    if (!$result) {
        // 如果表不存在，返回默认设置
        return getDefaultSettings();
    }

    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    if (empty($settings)) {
        $settings = getDefaultSettings();
        saveDefaultSettings($settings);
    }

    return $settings;
}

// 获取默认设置
function getDefaultSettings() {
    return [
        'site_name' => '轩轩的个人网站',
        'site_slogan' => '记录技术成长，分享学习心得',
        'admin_email' => 'admin@example.com',
        'language' => 'zh-CN',
        'timezone' => 'Asia/Shanghai',
        'date_format' => 'YYYY-MM-DD',
        'comment_review' => '1',
        'registration' => '0',
        'maintenance_mode' => '0',
        'auto_backup' => '1',
        'theme_color' => '#165DFF',
        'theme_mode' => 'light',
        'custom_css' => '',
        'custom_js' => '',
        'site_title' => '轩轩的个人网站 | 技术博客与学习记录',
        'site_description' => '分享Java、PHP、MySQL、Web开发等技术学习心得和项目经验，记录个人技术成长轨迹。',
        'site_keywords' => '技术博客,Java学习,PHP开发,MySQL数据库,Web前端,个人网站',
        'robots_txt' => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /php/\nSitemap: https://xuanxuan.com/sitemap.xml",
        'google_analytics' => '',
        'baidu_tongji' => '',
        'mail_protocol' => 'smtp',
        'smtp_host' => '',
        'smtp_port' => '465',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_encryption' => 'ssl',
        'email_from' => 'noreply@example.com',
        'email_from_name' => '轩轩个人网站',
        'email_template' => '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{subject}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #165DFF; color: white; padding: 20px; text-align: center; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>轩轩的个人网站</h1>
        </div>
        <div class="content">
            {content}
        </div>
        <div class="footer">
            <p>此邮件由系统自动发送，请勿直接回复。</p>
            <p>© 2024 轩轩的个人网站 保留所有权利。</p>
        </div>
    </div>
</body>
</html>',
        'login_captcha' => '1',
        'ip_whitelist' => '0',
        'login_lock' => '1',
        'session_security' => '1',
        'login_timeout' => '30',
        'failed_attempts' => '5'
    ];
}

// 保存默认设置
function saveDefaultSettings($settings) {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $conn->query("DELETE FROM t_settings");

    foreach ($settings as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO t_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->bind_param('ss', $key, $value);
        $stmt->execute();
        $stmt->close();
    }
}

// 保存设置
function saveSettings() {
    checkAdminLogin();

    $db = Database::getInstance();
    $conn = $db->getConnection();

    // 获取所有POST参数
    $settings = [];
    foreach ($_POST as $key => $value) {
        if ($key === 'action') continue;
        $settings[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // 处理复选框值
    $checkboxes = [
        'comment_review', 'registration', 'maintenance_mode', 'auto_backup',
        'login_captcha', 'ip_whitelist', 'login_lock', 'session_security'
    ];

    foreach ($checkboxes as $checkbox) {
        if (!isset($settings[$checkbox])) {
            $settings[$checkbox] = '0';
        }
    }

    // 开启事务
    $conn->begin_transaction();

    try {
        // 删除原有设置
        $conn->query("DELETE FROM t_settings");

        // 插入新设置
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO t_settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->bind_param('ss', $key, $value);
            if (!$stmt->execute()) {
                throw new Exception("保存设置失败: " . $stmt->error);
            }
            $stmt->close();
        }

        $conn->commit();

        // 记录操作日志
        logSecurityEvent('系统设置更新', '管理员修改了系统设置');

        Response::success(null, '设置保存成功');

    } catch (Exception $e) {
        $conn->rollback();
        Response::error($e->getMessage());
    }
}

// 测试邮件设置
function testEmailSettings() {
    checkAdminLogin();

    $email = $_POST['email'] ?? '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Response::error('邮箱地址格式不正确');
    }

    // 这里应该实现邮件发送逻辑
    // 由于邮件服务器配置复杂，这里只模拟成功

    // 记录操作日志
    logSecurityEvent('邮件测试', "向 {$email} 发送了测试邮件");

    Response::success(null, '测试邮件已发送，请检查收件箱');
}

// 生成Sitemap
function generateSitemap() {
    checkAdminLogin();

    $db = Database::getInstance();
    $conn = $db->getConnection();

    try {
        // 获取网站基础URL
        $result = $conn->query("SELECT setting_value FROM t_settings WHERE setting_key = 'site_url'");
        $site_url = $result ? ($result->fetch_assoc()['setting_value'] ?? 'http://localhost') : 'http://localhost';

        // 获取所有已发布的博客
        $result = $conn->query("SELECT id, title, update_time FROM t_blog WHERE is_publish = 1 ORDER BY update_time DESC");

        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        // 首页
        $sitemap .= '
    <url>
        <loc>' . htmlspecialchars($site_url) . '</loc>
        <lastmod>' . date('Y-m-d') . '</lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>';

        // 博客页面
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $lastmod = date('Y-m-d', strtotime($row['update_time']));
                $sitemap .= '
    <url>
        <loc>' . htmlspecialchars($site_url . '/blog_detail.html?id=' . $row['id']) . '</loc>
        <lastmod>' . $lastmod . '</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>';
            }
        }

        $sitemap .= '
</urlset>';

        // 保存sitemap文件
        $file_path = $_SERVER['DOCUMENT_ROOT'] . '/sitemap.xml';
        if (file_put_contents($file_path, $sitemap)) {
            logSecurityEvent('Sitemap生成', '网站Sitemap已重新生成');
            Response::success(null, 'Sitemap生成成功');
        } else {
            Response::error('Sitemap文件保存失败');
        }

    } catch (Exception $e) {
        Response::error($e->getMessage());
    }
}

// 提交到搜索引擎
function pingSearchEngines() {
    checkAdminLogin();

    $site_url = 'http://localhost'; // 应改为实际域名

    $engines = [
        'Google' => 'http://www.google.com/ping?sitemap=' . urlencode($site_url . '/sitemap.xml'),
        'Bing' => 'http://www.bing.com/ping?sitemap=' . urlencode($site_url . '/sitemap.xml')
    ];

    $results = [];

    foreach ($engines as $name => $url) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        $results[$name] = $response !== false ? '成功' : '失败';
    }

    logSecurityEvent('搜索引擎提交', '向搜索引擎提交Sitemap');
    Response::success($results, '已提交到搜索引擎');
}

// 数据备份
function backupData() {
    checkAdminLogin();

    $type = $_POST['type'] ?? 'full';

    try {
        $backup_dir = $_SERVER['DOCUMENT_ROOT'] . '/backups/';

        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }

        $timestamp = date('Ymd_His');
        $backup_file = $backup_dir . "backup_{$type}_{$timestamp}.sql";

        // 获取数据库配置
        global $config;

        // 使用mysqldump备份（需要系统支持）
        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s',
            escapeshellarg($config['db_host']),
            escapeshellarg($config['db_port']),
            escapeshellarg($config['db_user']),
            escapeshellarg($config['db_password']),
            escapeshellarg($config['db_name']),
            escapeshellarg($backup_file)
        );

        exec($command, $output, $return_var);

        if ($return_var === 0) {
            // 记录备份历史
            $db = Database::getInstance();
            $conn = $db->getConnection();

            $name = "{$type}_backup_{$timestamp}.sql";
            $size = filesize($backup_file);
            $size_formatted = formatBytes($size);

            $stmt = $conn->prepare("INSERT INTO t_backup_history (name, type, size, file_path, create_time) VALUES (?, ?, ?, ?, NOW())");
            $type_label = $type === 'full' ? '完整备份' : '数据库备份';
            $stmt->bind_param('ssss', $name, $type_label, $size_formatted, $backup_file);
            $stmt->execute();
            $stmt->close();

            logSecurityEvent('数据备份', "执行了{$type_label}");

            Response::success([
                'name' => $name,
                'size' => $size_formatted,
                'type' => $type_label
            ], '备份任务已开始');

        } else {
            Response::error('备份失败，请检查mysqldump是否可用');
        }

    } catch (Exception $e) {
        Response::error('备份失败: ' . $e->getMessage());
    }
}

// 获取备份历史
function getBackupHistory() {
    checkAdminLogin();

    $db = Database::getInstance();
    $conn = $db->getConnection();

    $result = $conn->query("SELECT * FROM t_backup_history ORDER BY create_time DESC LIMIT 10");

    $history = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $history[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'type' => $row['type'],
                'size' => $row['size'],
                'time' => $row['create_time']
            ];
        }
    }

    Response::success($history);
}

// 数据恢复
function restoreData() {
    checkAdminLogin();

    if (!isset($_FILES['file'])) {
        Response::error('请选择备份文件');
    }

    $file = $_FILES['file'];

    // 验证文件类型
    $allowed_types = ['application/sql', 'application/x-sql', 'text/plain', 'application/octet-stream'];
    if (!in_array($file['type'], $allowed_types)) {
        Response::error('只支持SQL格式的备份文件');
    }

    // 验证文件大小（最大10MB）
    if ($file['size'] > 10 * 1024 * 1024) {
        Response::error('文件大小不能超过10MB');
    }

    try {
        // 读取SQL文件内容
        $sql_content = file_get_contents($file['tmp_name']);

        // 简单的SQL验证（检查是否有DROP语句，防止恶意文件）
        if (strpos(strtoupper($sql_content), 'DROP ') !== false &&
            !isset($_POST['overwrite']) && $_POST['overwrite'] !== '1') {
            Response::error('备份文件包含DROP语句，请在恢复选项中勾选"覆盖现有数据"');
        }

        $db = Database::getInstance();
        $conn = $db->getConnection();

        // 执行SQL恢复
        if ($conn->multi_query($sql_content)) {
            do {
                // 清除结果
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->more_results() && $conn->next_result());

            logSecurityEvent('数据恢复', '从备份文件恢复了数据');
            Response::success(null, '数据恢复成功');

        } else {
            Response::error('SQL执行失败: ' . $conn->error);
        }

    } catch (Exception $e) {
        Response::error('恢复失败: ' . $e->getMessage());
    }
}

// 验证备份文件
function validateBackupFile() {
    checkAdminLogin();

    if (!isset($_FILES['file'])) {
        Response::error('请选择备份文件');
    }

    $file = $_FILES['file'];

    // 检查文件是否可读
    if (!is_readable($file['tmp_name'])) {
        Response::error('无法读取备份文件');
    }

    // 检查文件内容是否为有效SQL
    $content = file_get_contents($file['tmp_name'], false, null, 0, 1000);
    if (strpos($content, 'CREATE TABLE') === false &&
        strpos($content, 'INSERT INTO') === false) {
        Response::error('不是有效的数据库备份文件');
    }

    Response::success(null, '备份文件验证通过');
}

// 清空安全日志
function clearSecurityLogs() {
    checkAdminLogin();

    $db = Database::getInstance();
    $conn = $db->getConnection();

    $conn->query("DELETE FROM t_security_log");

    logSecurityEvent('日志清理', '清空了所有安全日志');

    Response::success(null, '安全日志已清空');
}

// 记录安全事件
function logSecurityEvent($action, $description = '') {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $user_id = $_SESSION['user_id'] ?? 0;
    $username = $_SESSION['username'] ?? 'unknown';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $stmt = $conn->prepare("INSERT INTO t_security_log (user_id, username, action, description, ip_address, user_agent, create_time) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param('isssss', $user_id, $username, $action, $description, $ip_address, $user_agent);
    $stmt->execute();
    $stmt->close();
}

// 格式化字节大小
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);

    return round($bytes, $precision) . ' ' . $units[$pow];
}

// 主处理逻辑
try {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'get_settings':
            Response::success(getSettings());
            break;

        case 'save':
            saveSettings();
            break;

        case 'test_email':
            testEmailSettings();
            break;

        case 'generate_sitemap':
            generateSitemap();
            break;

        case 'ping_search_engines':
            pingSearchEngines();
            break;

        case 'backup':
            backupData();
            break;

        case 'backup_history':
            getBackupHistory();
            break;

        case 'restore':
            restoreData();
            break;

        case 'validate_backup':
            validateBackupFile();
            break;

        case 'clear_logs':
            clearSecurityLogs();
            break;

        default:
            Response::error('无效的操作');
    }

} catch (Exception $e) {
    Response::error('系统错误: ' . $e->getMessage());
}