<?php
require_once 'config.php';

try {
    // Check if column exists
    $stmt = $conn->query("SHOW COLUMNS FROM sys_settings LIKE 'primary_color'");
    $exists = $stmt->fetch();

    if (!$exists) {
        $conn->exec("ALTER TABLE sys_settings ADD COLUMN primary_color VARCHAR(20) DEFAULT '#0ea5e9'");
        echo "Column 'primary_color' added successfully.<br>";
    } else {
        echo "Column 'primary_color' already exists.<br>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
