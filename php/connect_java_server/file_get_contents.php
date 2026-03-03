<?php
$url = "http://127.0.0.1:8888/api/hello?name=Xuan&age=20";
$response = file_get_contents($url);                // 发起GET请求（最简写法）
echo "响应结果：{$response}\n";                      // 输出结果
?>