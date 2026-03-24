<?php
require_once 'config.php';
try {
    $stmt = $conn->query("SELECT * FROM sys_settings");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($data);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
