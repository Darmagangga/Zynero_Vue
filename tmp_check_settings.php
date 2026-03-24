<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT company_name, company_logo, village, district, regency FROM sys_settings WHERE setting_id = 1");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
