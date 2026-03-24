<?php
require_once 'config.php';
header('Content-Type: text/html');

echo "<h2>Setup Dynamic Multi-Branch Access</h2>";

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
    echo "<div style='color:green'>[OK] Table `user_branch_access` created/checked.</div>";

    // 2. Ensure users table has access_all_branches column (just in case)
    // We assume it exists based on previous conversations, but good to check context.
    // Use the logic from check_branch_db.php pattern if needed, but for now assuming it's there.

    // 3. Insert some dummy data for simulation testing
    // Check if we have branches
    $branches = $conn->query("SELECT * FROM branches")->fetchAll();
    if (count($branches) < 2) {
        // Create dummy branches if not enough
        $conn->exec("INSERT INTO branches (branch_id, branch_name, branch_code) VALUES (2, 'Bali Denpasar', 'DPS01') ON DUPLICATE KEY UPDATE branch_name=branch_name");
        $conn->exec("INSERT INTO branches (branch_id, branch_name, branch_code) VALUES (3, 'Bali Kuta', 'KUTA01') ON DUPLICATE KEY UPDATE branch_name=branch_name");
        echo "<div style='color:blue'>[INFO] Created dummy branches (Bali Denpasar & Bali Kuta) for testing.</div>";
    }

    echo "<h3>Assigning Access Rights...</h3>";

    // Example: Assign User ID 1 access to Branch 2
    // NOTE: User 1 usually has access_all_branches=1, so this table is ignored for them usually.
    // But let's insert it to verify structure.
    $stmt = $conn->prepare("INSERT IGNORE INTO user_branch_access (user_id, branch_id) VALUES (?, ?)");
    $stmt->execute([1, 2]); // User 1 access Branch 2
    $stmt->execute([1, 3]); // User 1 access Branch 3

    echo "<div style='color:green'>[OK] Access rights inserted for User ID 1 to Branch 2 & 3.</div>";

    // 4. Update Settings API to respect this
    echo "<br><b>Next Step:</b> Define logic in `api-php/settings/branches.php` to filter based on this table.";
} catch (PDOException $e) {
    echo "<div style='color:red'>[ERROR] " . $e->getMessage() . "</div>";
}
