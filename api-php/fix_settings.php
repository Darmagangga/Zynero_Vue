<?php
require_once 'config.php';

try {
    // Cek apakah ada data
    $stmt = $conn->query("SELECT COUNT(*) FROM sys_settings");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        $sql = "INSERT INTO sys_settings (setting_id, company_name, enable_approval, allow_edit_posted) 
                VALUES (1, 'My Company Defaults', 0, 1)";
        $conn->exec($sql);
        echo "Default settings inserted!";
    } else {
        echo "Settings already exist. Count: " . $count;
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
