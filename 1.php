<?php

// 第一句：输入
$apiUrl = 'http://localhost:8888/api/hello?' . http_build_query(['name' => 'Xuan', 'age' => 20]);

// 第二句：运行
$responseData = file_get_contents($apiUrl);

// 第三句：输出
echo $responseData;


?>