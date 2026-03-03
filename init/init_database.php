<?php
/**
 * 轩轩个人网站 - 数据库初始化脚本
 * 修复：适配phpstudy默认配置、增强错误提示、优化字符集、解决Xdebug干扰问题
 */

// 关闭Xdebug相关警告（避免干扰错误输出）
ini_set('xdebug.mode', 'off');
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ========== 重点：请根据你的phpstudy数据库配置修改以下信息 ==========
$db_host = 'localhost';     // 数据库地址（默认不变）
$db_port = 3306;            // 数据库端口（phpstudy默认3306，若修改过请改）
$db_user = 'xuanxuan';          // phpstudy默认管理员账号（新手建议先用root）
$db_pwd = 'xuan0.1';        // phpstudy默认密码（若你改过，请填自己的密码）
// ========== 配置结束 ==========

// 手动捕获数据库连接错误（更可靠的方式）
$conn = @mysqli_connect($db_host, $db_user, $db_pwd, '', $db_port);
if (!$conn) {
    // 输出详细的错误信息
    $error_code = mysqli_connect_errno();
    $error_msg = mysqli_connect_error();

    echo "=============================================\n";
    echo "❌ 数据库连接失败！错误详情：\n";
    echo "  错误代码：{$error_code}\n";
    echo "  错误信息：{$error_msg}\n";
    echo "=============================================\n";
    echo "请检查以下项：\n";
    echo "1. MySQL服务是否已启动（phpstudy面板 → 数据库 → 启动）\n";
    echo "2. 数据库配置是否正确：\n";
    echo "   - 账号：{$db_user}（phpstudy默认是root）\n";
    echo "   - 密码：{$db_pwd}（phpstudy默认root密码若没改可能是空或root）\n";
    echo "   - 端口：{$db_port}（默认3306）\n";
    echo "3. 是否开启了防火墙/安全软件拦截MySQL端口\n";
    echo "=============================================\n";

    // 强制退出并返回明确的错误码
    exit(1);
}

// 设置数据库字符集（避免中文乱码）
if (!mysqli_set_charset($conn, 'utf8mb4')) {
    die("❌ 设置字符集失败: " . mysqli_error($conn) . "\n");
}

// 创建数据库
$sql_create_db = "CREATE DATABASE IF NOT EXISTS xuan_personal_website 
                  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
if (mysqli_query($conn, $sql_create_db)) {
    echo "✅ 数据库创建成功\n";
} else {
    die("❌ 数据库创建失败: " . mysqli_error($conn) . "\n");
}

// 选择数据库
if (!mysqli_select_db($conn, 'xuan_personal_website')) {
    die("❌ 选择数据库失败: " . mysqli_error($conn) . "\n");
}

// 创建用户表
$sql_user_table = "
CREATE TABLE IF NOT EXISTS t_user (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nickname VARCHAR(50) NOT NULL,
    avatar VARCHAR(255) NULL,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    login_time DATETIME NULL,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建博客表
$sql_blog_table = "
CREATE TABLE IF NOT EXISTS t_blog (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    cover VARCHAR(255) NULL,
    is_publish TINYINT(1) NOT NULL DEFAULT 1,
    view_count INT(11) NOT NULL DEFAULT 0,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    update_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_publish (is_publish),
    INDEX idx_create_time (create_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建学习记录表
$sql_learning_table = "
CREATE TABLE IF NOT EXISTS t_learning (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    stage VARCHAR(50) NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    learn_content VARCHAR(255) NOT NULL,
    learn_time DATE NOT NULL,
    status VARCHAR(20) NOT NULL,
    remark VARCHAR(255) NULL,
    INDEX idx_stage (stage),
    INDEX idx_status (status),
    INDEX idx_learn_time (learn_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建留言表
$sql_message_table = "
CREATE TABLE IF NOT EXISTS t_message (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    visitor_name VARCHAR(50) NOT NULL,
    visitor_email VARCHAR(100) NULL,
    content VARCHAR(500) NOT NULL,
    reply VARCHAR(500) NULL,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reply_time DATETIME NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    visitor_ip VARCHAR(45) NULL,
    INDEX idx_create_time (create_time),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 执行建表语句
$tables = [
    '用户表' => $sql_user_table,
    '博客表' => $sql_blog_table,
    '学习记录表' => $sql_learning_table,
    '留言表' => $sql_message_table
];

foreach ($tables as $table_name => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "✅ {$table_name} 创建成功\n";
    } else {
        echo "❌ {$table_name} 创建失败: " . mysqli_error($conn) . "\n";
    }
}

// 插入默认管理员账号（密码：123456，MD5加密）
$default_password = md5('123456');
$sql_insert_user = "
INSERT INTO t_user (username, password, nickname) 
VALUES ('xuan', '{$default_password}', '轩轩')
ON DUPLICATE KEY UPDATE password = '{$default_password}';
";

if (mysqli_query($conn, $sql_insert_user)) {
    echo "✅ 默认管理员账号创建成功\n";
} else {
    echo "❌ 默认管理员账号创建失败: " . mysqli_error($conn) . "\n";
}

// 插入示例博客数据
$sql_sample_blogs = "
INSERT INTO t_blog (title, content, category, is_publish, view_count) VALUES
('Java猜单词游戏开发总结', '<p>本次开发掌握了Java基础语法、循环结构、数组应用...</p>', 'Java', 1, 150),
('MySQL数据库设计规范', '<p>分享数据库设计的最佳实践和规范...</p>', 'MySQL', 1, 120),
('HTML5语义化标签的应用', '<p>HTML5新增标签在实际项目中的应用...</p>', 'Web', 1, 95),
('PHP会话管理机制详解', '<p>深入理解PHP的SESSION和COOKIE...</p>', 'PHP', 1, 80),
('响应式布局的实现方案', '<p>CSS3媒体查询和Flex布局的实践...</p>', 'Web', 1, 110),
('JavaScript异步编程', '<p>Promise、async/await的使用技巧...</p>', 'Web', 0, 65)
ON DUPLICATE KEY UPDATE title = VALUES(title);
";

if (mysqli_query($conn, $sql_sample_blogs)) {
    echo "✅ 示例博客数据插入成功\n";
} else {
    echo "❌ 示例博客数据插入失败: " . mysqli_error($conn) . "\n";
}

// 插入示例学习记录
$sql_sample_learning = "
INSERT INTO t_learning (stage, course_name, learn_content, learn_time, status, remark) VALUES
('Java基础', '第1课 Java基础衔接与学习规划', '完成Java知识摸底、开发环境搭建', '2025-10-21', '已完成', '巩固了基础语法'),
('Java基础', '第2课 面向对象编程进阶', '掌握类与对象、继承与多态', '2025-10-21', '已完成', '理解了OOP思想'),
('Web开发', '第5课 HTML5+CSS3入门', '学习HTML5语义化标签和CSS3样式', '2025-11-05', '已完成', '可以制作简单页面'),
('Web开发', '第6课 JavaScript交互实现', '掌握DOM操作和事件处理', '2025-11-10', '进行中', '正在学习Ajax'),
('MySQL', '第8课 数据库设计与优化', '学习SQL语句和索引优化', '2025-11-15', '未开始', ''),
('PHP', '第10课 PHP后端开发入门', '学习PHP语法和MySQL连接', '2025-11-20', '未开始', '')
ON DUPLICATE KEY UPDATE stage = VALUES(stage);
";

if (mysqli_query($conn, $sql_sample_learning)) {
    echo "✅ 示例学习记录插入成功\n";
} else {
    echo "❌ 示例学习记录插入失败: " . mysqli_error($conn) . "\n";
}

// 插入示例留言
$sql_sample_messages = "
INSERT INTO t_message (visitor_name, visitor_email, content, reply, create_time, reply_time, is_read) VALUES
('张三', 'zhangsan@example.com', '博主的文章很有帮助，期待更多技术分享！', '谢谢支持，会继续分享的！', '2025-11-01 10:30:00', '2025-11-01 14:20:00', 1),
('李四', 'lisi@example.com', 'Java猜单词游戏很有意思，有源码吗？', '源码已经分享在GitHub上了，可以查看哦', '2025-11-05 15:45:00', '2025-11-05 16:30:00', 1),
('王五', NULL, '网站的响应式做得很好，手机访问也很流畅', '谢谢夸奖，响应式设计是重点考虑的因素', '2025-11-10 09:20:00', '2025-11-10 10:15:00', 1),
('赵六', 'zhaoliu@example.com', '请问如何学习PHP后端开发？', '建议从基础语法开始，然后学习MySQL，最后做项目实践', '2025-11-15 14:10:00', NULL, 0)
ON DUPLICATE KEY UPDATE visitor_name = VALUES(visitor_name);
";

if (mysqli_query($conn, $sql_sample_messages)) {
    echo "✅ 示例留言数据插入成功\n";
} else {
    echo "❌ 示例留言数据插入失败: " . mysqli_error($conn) . "\n";
}

// 关闭数据库连接
mysqli_close($conn);

echo "\n🎉 数据库初始化完成！\n";
echo "📊 数据库名: xuan_personal_website\n";
echo "👤 默认管理员账号: xuan / 123456\n";
echo "🌐 网站前台: http://localhost/\n";
echo "🔐 网站后台: http://localhost/admin/login.html\n";
?>






















<?php
/**
 * 轩轩个人网站 - 数据库升级脚本（新增设置相关表）
 */

// 关闭Xdebug相关警告
ini_set('xdebug.mode', 'off');
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ========== 数据库配置 ==========
$db_host = 'localhost';
$db_port = 3306;
$db_user = 'xuanxuan';
$db_pwd = 'xuan0.1';
// ========== 配置结束 ==========

// 手动捕获数据库连接错误
$conn = @mysqli_connect($db_host, $db_user, $db_pwd, 'xuan_personal_website', $db_port);
if (!$conn) {
    echo "❌ 数据库连接失败！请检查数据库配置\n";
    exit(1);
}

// 设置数据库字符集
if (!mysqli_set_charset($conn, 'utf8mb4')) {
    die("❌ 设置字符集失败: " . mysqli_error($conn) . "\n");
}

// 创建系统设置表
$sql_settings_table = "
CREATE TABLE IF NOT EXISTS t_settings (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    description VARCHAR(255) NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'general',
    update_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建安全日志表
$sql_security_log_table = "
CREATE TABLE IF NOT EXISTS t_security_log (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NULL,
    username VARCHAR(50) NULL,
    action VARCHAR(100) NOT NULL,
    description VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_action (action),
    INDEX idx_create_time (create_time),
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建备份历史表
$sql_backup_history_table = "
CREATE TABLE IF NOT EXISTS t_backup_history (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL,
    size VARCHAR(50) NULL,
    file_path VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'success',
    error_message VARCHAR(500) NULL,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_create_time (create_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 创建访问统计表（用于SEO分析）
$sql_visitor_stats_table = "
CREATE TABLE IF NOT EXISTS t_visitor_stats (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    referrer VARCHAR(500) NULL,
    page_url VARCHAR(500) NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME NOT NULL,
    stay_duration INT(11) DEFAULT 0,
    is_bot TINYINT(1) DEFAULT 0,
    country VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    create_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_date (ip_address, visit_date),
    INDEX idx_date (visit_date),
    INDEX idx_page (page_url),
    INDEX idx_is_bot (is_bot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// 执行建表语句
$tables = [
    '系统设置表' => $sql_settings_table,
    '安全日志表' => $sql_security_log_table,
    '备份历史表' => $sql_backup_history_table,
    '访问统计表' => $sql_visitor_stats_table
];

foreach ($tables as $table_name => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "✅ {$table_name} 创建成功\n";
    } else {
        echo "❌ {$table_name} 创建失败: " . mysqli_error($conn) . "\n";
    }
}

// 插入默认设置数据
echo "\n📝 插入默认设置数据...\n";

$default_settings = [
    // 常规设置
    ['site_name', '轩轩的个人网站', '网站名称', 'general'],
    ['site_slogan', '记录技术成长，分享学习心得', '网站标语', 'general'],
    ['admin_email', 'admin@example.com', '管理员邮箱', 'general'],
    ['language', 'zh-CN', '系统语言', 'general'],
    ['timezone', 'Asia/Shanghai', '时区设置', 'general'],
    ['date_format', 'YYYY-MM-DD', '日期格式', 'general'],
    ['comment_review', '1', '留言审核', 'general'],
    ['registration', '0', '注册功能', 'general'],
    ['maintenance_mode', '0', '网站维护', 'general'],
    ['auto_backup', '1', '自动备份', 'general'],

    // 网站设置
    ['theme_color', '#165DFF', '主题颜色', 'site'],
    ['theme_mode', 'light', '主题模式', 'site'],
    ['custom_css', '', '自定义CSS', 'site'],
    ['custom_js', '', '自定义JavaScript', 'site'],

    // SEO设置
    ['site_title', '轩轩的个人网站 | 技术博客与学习记录', '网站标题', 'seo'],
    ['site_description', '分享Java、PHP、MySQL、Web开发等技术学习心得和项目经验，记录个人技术成长轨迹。', '网站描述', 'seo'],
    ['site_keywords', '技术博客,Java学习,PHP开发,MySQL数据库,Web前端,个人网站', '网站关键词', 'seo'],
    ['robots_txt', "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /php/\nSitemap: https://xuanxuan.com/sitemap.xml", 'Robots.txt', 'seo'],
    ['google_analytics', '', 'Google Analytics ID', 'seo'],
    ['baidu_tongji', '', '百度统计代码', 'seo'],

    // 邮件设置
    ['mail_protocol', 'smtp', '邮件协议', 'email'],
    ['smtp_host', '', 'SMTP服务器', 'email'],
    ['smtp_port', '465', 'SMTP端口', 'email'],
    ['smtp_username', '', 'SMTP用户名', 'email'],
    ['smtp_password', '', 'SMTP密码', 'email'],
    ['smtp_encryption', 'ssl', 'SMTP加密方式', 'email'],
    ['email_from', 'noreply@example.com', '发件人地址', 'email'],
    ['email_from_name', '轩轩个人网站', '发件人名称', 'email'],
    ['email_template', '<!DOCTYPE html>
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
</html>', '邮件模板', 'email'],

    // 安全设置
    ['login_captcha', '1', '登录验证码', 'security'],
    ['ip_whitelist', '0', 'IP白名单', 'security'],
    ['login_lock', '1', '失败登录锁定', 'security'],
    ['session_security', '1', '会话安全', 'security'],
    ['login_timeout', '30', '登录超时时间', 'security'],
    ['failed_attempts', '5', '最大失败登录次数', 'security']
];

foreach ($default_settings as $setting) {
    list($key, $value, $description, $category) = $setting;

    $check_sql = "SELECT id FROM t_settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, 's', $key);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) == 0) {
        // 插入新记录
        $insert_sql = "INSERT INTO t_settings (setting_key, setting_value, description, category) VALUES (?, ?, ?, ?)";
        $stmt2 = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt2, 'ssss', $key, $value, $description, $category);

        if (mysqli_stmt_execute($stmt2)) {
            echo "  ✅ {$description}\n";
        } else {
            echo "  ❌ {$description}: " . mysqli_error($conn) . "\n";
        }
        mysqli_stmt_close($stmt2);
    } else {
        echo "  ⏭️ {$description} (已存在)\n";
    }

    mysqli_stmt_close($stmt);
}

// 插入示例安全日志
echo "\n📋 插入示例安全日志...\n";

$sample_logs = [
    ['管理员登录成功', '管理员账号登录系统', '192.168.1.100', 'admin'],
    ['登录失败尝试', '用户名或密码错误', '192.168.1.200', 'test'],
    ['密码修改成功', '管理员修改了登录密码', '192.168.1.100', 'admin'],
    ['系统设置更新', '更新了网站SEO设置', '192.168.1.100', 'admin'],
    ['数据备份', '执行了完整数据备份', '192.168.1.100', 'admin']
];

$log_sql = "INSERT INTO t_security_log (username, action, description, ip_address, create_time) VALUES (?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))";

foreach ($sample_logs as $index => $log) {
    list($action, $description, $ip, $username) = $log;
    $days_ago = $index + 1; // 1-5天前

    $stmt = mysqli_prepare($conn, $log_sql);
    mysqli_stmt_bind_param($stmt, 'ssssi', $username, $action, $description, $ip, $days_ago);

    if (mysqli_stmt_execute($stmt)) {
        echo "  ✅ {$action}\n";
    } else {
        echo "  ❌ {$action}: " . mysqli_error($conn) . "\n";
    }
    mysqli_stmt_close($stmt);
}

// 插入示例备份历史
echo "\n💾 插入示例备份历史...\n";

$sample_backups = [
    ['完整备份_20240115_103022.zip', '完整备份', '15.2 MB', '/backups/backup_full_20240115_103022.zip', 'success'],
    ['数据库备份_20240114_020000.sql', '仅数据库', '4.8 MB', '/backups/backup_db_20240114_020000.sql', 'success'],
    ['完整备份_20240113_023000.zip', '完整备份', '14.8 MB', '/backups/backup_full_20240113_023000.zip', 'success']
];

$backup_sql = "INSERT INTO t_backup_history (name, type, size, file_path, status, create_time) VALUES (?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))";

foreach ($sample_backups as $index => $backup) {
    list($name, $type, $size, $path, $status) = $backup;
    $days_ago = $index + 1; // 1-3天前

    $stmt = mysqli_prepare($conn, $backup_sql);
    mysqli_stmt_bind_param($stmt, 'sssssi', $name, $type, $size, $path, $status, $days_ago);

    if (mysqli_stmt_execute($stmt)) {
        echo "  ✅ {$name}\n";
    } else {
        echo "  ❌ {$name}: " . mysqli_error($conn) . "\n";
    }
    mysqli_stmt_close($stmt);
}

// 关闭数据库连接
mysqli_close($conn);

echo "\n🎉 数据库升级完成！\n";
echo "📊 新增了4个系统表：\n";
echo "  1. t_settings - 系统设置表\n";
echo "  2. t_security_log - 安全日志表\n";
echo "  3. t_backup_history - 备份历史表\n";
echo "  4. t_visitor_stats - 访问统计表\n";
echo "\n🔧 现在可以访问系统设置页面进行配置了！\n";
echo "🌐 系统设置: http://localhost/admin/settings.html\n";
?>
