<?php
// 定义自定义cURL函数，用于简化API调用
function mycurl($url)
{
    $ch = curl_init($url);          // 初始化cURL会话，传入要请求的URL
    $response = curl_exec($ch);     // 执行cURL请求，获取API响应（默认直接输出响应内容）
    curl_close($ch);                // 关闭cURL会话，释放资源（规范写法）
    return $response;               // 返回请求响应结果
}


$url = "http://127.0.0.1:8888/api/hello?name=Xuan123&age=20";       // 定义要请求的API地址和参数
$response = mycurl($url);                                           // 调用自定义cURL函数，发起请求并接收响应
echo "响应结果：{$response}\n";                                      // 输出API返回的响应结果
?>