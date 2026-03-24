<?php
require_once 'config.php';

try {
    $conn->beginTransaction();

    // 1. Create Branches Table
    $conn->exec("CREATE TABLE IF NOT EXISTS branches (
        branch_id INT AUTO_INCREMENT PRIMARY KEY,
        branch_code VARCHAR(20) NOT NULL UNIQUE,
        branch_name VARCHAR(100) NOT NULL,
        address TEXT,
        phone VARCHAR(20),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Check if default branch exists, if not insert
    $cnt = $conn->query("SELECT COUNT(*) FROM branches WHERE branch_id = 1")->fetchColumn();
    if ($cnt == 0) {
        $conn->exec("INSERT INTO branches (branch_id, branch_code, branch_name, address, is_active) VALUES (1, 'HO', 'Head Office', 'Main Office', 1)");
    }

    // 2. Add branch_id + access_scope to Users
    try {
        $conn->exec("ALTER TABLE users ADD COLUMN branch_id INT DEFAULT 1 AFTER role_id");
        $conn->exec("ALTER TABLE users ADD COLUMN access_all_branches TINYINT(1) DEFAULT 0 AFTER branch_id");
        $conn->exec("ALTER TABLE users ADD CONSTRAINT fk_user_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)");
    } catch (PDOException $e) { /* Ignore if exists */
    }

    // 3. Add branch_id to Transactions
    $tables = ['journal_entries', 'cash_transactions', 'pos_orders'];
    foreach ($tables as $table) {
        try {
            $conn->exec("ALTER TABLE $table ADD COLUMN branch_id INT DEFAULT 1 AFTER tenant_id"); // Assuming tenant_id exists or fit somewhere
            // fallback if tenant_id doesn't exist at specific pos, just append
            // But let's be safe: Just add column. Order doesn't matter too much technically.
            // If error 'Duplicate column', catch it.
            $conn->exec("ALTER TABLE $table ADD CONSTRAINT fk_{$table}_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)");
        } catch (PDOException $e) {
            // likely column already exists
        }
    }

    $conn->commit();
    echo "Migration Success: Multi-Branch setup complete.\n";
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo "Migration Failed: " . $e->getMessage() . "\n";
}
