<?php
require_once 'config.php';
header('Content-Type: text/plain');

try {
    // 1. Create user_branch_access table
    $sql = "CREATE TABLE IF NOT EXISTS user_branch_access (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        branch_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_access (user_id, branch_id)
    )";
    $conn->exec($sql);
    echo "SUCCESS: Table `user_branch_access` created/verified.\n";

    // 2. Check structure
    $stmt = $conn->query("DESCRIBE user_branch_access");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(", ", $cols) . "\n";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
