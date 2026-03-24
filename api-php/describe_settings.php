<?php
require_once 'c:/laragon/www/Zynero_Vue/api-php/config.php';
$stmt = $conn->query("DESCRIBE sys_settings");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($data, JSON_PRETTY_PRINT);
