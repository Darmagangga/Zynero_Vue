<?php
require 'config.php';

try {
    $sql = "ALTER TABLE users MODIFY COLUMN role VARCHAR(50) DEFAULT 'staff'";
    $conn->exec($sql);
    echo "users table updated: role column is now VARCHAR(50).\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
