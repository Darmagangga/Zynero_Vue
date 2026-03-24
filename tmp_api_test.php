<?php
$url = 'http://localhost/Zynero_Vue/api-php/sales_order.php';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if(curl_errno($ch)){
    echo 'Curl error: ' . curl_error($ch) . "\n";
} else {
    echo "HTTP Status Code: $http_code\n";
    echo "Response: $response\n";
}
curl_close($ch);
