<?php
/**
 * 测试Java Spring Boot API的PHP客户端
 * 修复了连接问题和中文路径处理问题
 */

class JavaApiClient {
    private $baseUrl;
    private $timeout = 10; // 默认超时时间

    public function __construct($baseUrl = 'http://127.0.0.1:8888') {
        // 修复1: 使用127.0.0.1替代localhost，避免DNS解析问题
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * 检查PHP环境配置
     */
    private function checkEnvironment() {
        echo "=== 检查PHP环境配置 ===\n";
        echo "allow_url_fopen: " . (ini_get('allow_url_fopen') ? '开启' : '关闭') . "\n";
        echo "PHP版本: " . PHP_VERSION . "\n";
        echo "OpenSSL扩展: " . (extension_loaded('openssl') ? '已加载' : '未加载') . "\n\n";

        if (!ini_get('allow_url_fopen')) {
            echo "⚠️ 警告: allow_url_fopen 已关闭，file_get_contents 无法访问远程URL\n";
            echo "建议: 在php.ini中设置 allow_url_fopen = On\n\n";
        }
    }

    /**
     * 测试连接
     */
    public function testConnection() {
        // 先检查环境
        $this->checkEnvironment();

        echo "=== 测试Spring Boot API连接 ===\n";
        echo "目标地址: {$this->baseUrl}\n\n";

        // 测试方法1: 使用file_get_contents
        echo "方法1: file_get_contents\n";
        $url1 = $this->baseUrl . '/api/hello?name=' . urlencode('小张') . '&age=22';
        $this->testWithFileGetContents($url1);

        echo "\n";

        // 测试方法2: 使用curl（替代socket，更稳定）
        echo "方法2: cURL连接（推荐）\n";
        $url2 = $this->baseUrl . '/api/hello?name=' . urlencode('小张') . '&age=22';
        $this->testWithCurl($url2);

        echo "\n";

        // 测试方法3: 测试中文路径（先URL编码）
        echo "方法3: 测试中文路径\n";
        $chinesePath = urlencode('你好');
        $url3 = $this->baseUrl . '/' . $chinesePath . '?name=' . urlencode('测试用户');
        $this->testWithCurl($url3);
    }

    /**
     * 使用file_get_contents测试
     */
    private function testWithFileGetContents($url) {
        echo "请求URL: $url\n";

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeout,
                'ignore_errors' => true,
                'header' => [
                    "User-Agent: PHP-Java-Client/1.0",
                    "Accept: */*",
                    "Connection: close"
                ]
            ]
        ]);

        $start = microtime(true);
        // 清除之前的错误
        error_clear_last();
        $response = @file_get_contents($url, false, $context);
        $time = round((microtime(true) - $start) * 1000, 2);

        if ($response === false) {
            $error = error_get_last();
            echo "✗ 失败: " . ($error['message'] ?? '未知错误') . "\n";
            echo "  建议: 检查allow_url_fopen配置或改用cURL方法\n";
        } else {
            echo "✓ 成功 ({$time}ms)\n";
            echo "响应: " . $response . "\n";

            // 显示HTTP状态码
            if (isset($http_response_header)) {
                echo "状态: " . $http_response_header[0] . "\n";
            }
        }
    }

    /**
     * 使用cURL测试（替代socket，更稳定）
     */
    private function testWithCurl($url) {
        echo "请求URL: $url\n";

        // 检查curl扩展
        if (!extension_loaded('curl')) {
            echo "✗ 失败: cURL扩展未加载\n";
            return;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT => 'PHP-Curl-Client/1.0',
            CURLOPT_HEADER => true, // 包含响应头
            CURLOPT_FOLLOWLOCATION => true, // 跟随重定向
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYPEER => false, // 开发环境临时关闭SSL验证
            CURLOPT_SSL_VERIFYHOST => false
        ]);

        $start = microtime(true);
        $response = curl_exec($ch);
        $time = round((microtime(true) - $start) * 1000, 2);

        if (curl_errno($ch)) {
            echo "✗ 失败: " . curl_error($ch) . " (错误码: " . curl_errno($ch) . ")\n";
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $headers = substr($response, 0, $headerSize);
            $body = substr($response, $headerSize);

            echo "✓ 成功 ({$time}ms, HTTP {$httpCode})\n";
            echo "响应: " . trim($body) . "\n";
        }

        curl_close($ch);
    }

    /**
     * 调用hello接口（使用cURL，更可靠）
     */
    public function callHello($name, $age) {
        $url = $this->baseUrl . '/api/hello?name=' . urlencode($name) . '&age=' . urlencode($age);

        echo "调用接口: GET {$url}\n";

        if (!extension_loaded('curl')) {
            return [
                'success' => false,
                'error' => 'cURL扩展未加载',
                'data' => null
            ];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json;charset=UTF-8",
                "Accept: application/json"
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error || $httpCode >= 400) {
            return [
                'success' => false,
                'error' => $error ?: "HTTP状态码: {$httpCode}",
                'data' => null
            ];
        }

        return [
            'success' => true,
            'data' => $response,
            'http_code' => $httpCode
        ];
    }

    /**
     * 调用中文接口
     */
    public function callNihao($name) {
        // 修复2: 中文路径需要URL编码
        $chinesePath = urlencode('你好');
        $url = $this->baseUrl . '/' . $chinesePath . '?name=' . urlencode($name);

        echo "调用接口: GET {$url}\n";

        if (!extension_loaded('curl')) {
            return [
                'success' => false,
                'error' => 'cURL扩展未加载',
                'data' => null
            ];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json;charset=UTF-8",
                "Accept: application/json"
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error || $httpCode >= 400) {
            return [
                'success' => false,
                'error' => $error ?: "HTTP状态码: {$httpCode}",
                'data' => null
            ];
        }

        return [
            'success' => true,
            'data' => $response,
            'http_code' => $httpCode
        ];
    }
}

// 使用示例
echo "========================================\n";
echo "Spring Boot API PHP客户端（修复版）\n";
echo "========================================\n\n";

// 修复3: 如果本地测试，尝试使用本机IP替代localhost（例如 192.168.1.100:8888）
// 请根据你的实际情况修改这里的IP
$client = new JavaApiClient('http://127.0.0.1:8888');

// 测试连接
$client->testConnection();

echo "\n========================================\n";
echo "实际调用示例\n";
echo "========================================\n\n";

// 示例1: 调用hello接口
echo "示例1: 调用hello接口\n";
$result1 = $client->callHello('张三', 25);
if ($result1['success']) {
    echo "✓ 调用成功\n";
    echo "响应: " . $result1['data'] . "\n";
} else {
    echo "✗ 调用失败: " . $result1['error'] . "\n";
}

echo "\n";

// 示例2: 调用中文接口
echo "示例2: 调用中文接口\n";
$result2 = $client->callNihao('李四');
if ($result2['success']) {
    echo "✓ 调用成功\n";
    echo "响应: " . $result2['data'] . "\n";
} else {
    echo "✗ 调用失败: " . $result2['error'] . "\n";
}

echo "\n========================================\n";
echo "批量测试\n";
echo "========================================\n\n";

// 批量测试
$testCases = [
    ['name' => '王五', 'age' => '30'],
    ['name' => '赵六', 'age' => '28'],
    ['name' => '小明', 'age' => '18'],
    ['name' => '小红', 'age' => '22'],
];

foreach ($testCases as $i => $case) {
    $index = $i + 1;
    echo "测试 {$index}: name={$case['name']}, age={$case['age']}\n";

    $result = $client->callHello($case['name'], $case['age']);
    if ($result['success']) {
        echo "  ✓ " . $result['data'] . "\n";
    } else {
        echo "  ✗ 失败: " . $result['error'] . "\n";
    }
    echo "\n";
}
?>