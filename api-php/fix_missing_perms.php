<?php
require __DIR__ . '/config.php';
header('Content-Type: text/plain');

// List of all permissions required by the sidebar menu
// Format: [key, label, group]
$perms = [
    ['menu_dashboard', 'Access Dashboard', 'Dashboard'],
    ['menu_pos', 'Access POS System', 'POS'],
    ['menu_pos_history', 'Access POS History', 'POS'],
    ['menu_branches', 'Access Branches', 'Master Data'],
    ['menu_products', 'Access Master Products', 'Master Data'],
    ['menu_payments', 'Access Payment Methods', 'Master Data'],
    ['menu_coa', 'Access Chart of Accounts', 'Finance'],
    ['menu_journal', 'Access Journal Entry', 'Finance'],
    ['menu_cash', 'Access Cash Transaction', 'Finance'],
    ['menu_ledger', 'Access General Ledger', 'Finance'],
    ['menu_reports', 'Access Financial Reports', 'Reports'],
    ['menu_users', 'Access User Management', 'System'],
    ['menu_roles', 'Access Role Management', 'System'],
    ['menu_settings', 'Access Settings', 'System']
];

echo "Checking and Adding Missing Permissions...\n";

foreach ($perms as $p) {
    list($key, $label, $group) = $p;

    // Check exist
    $stmt = $conn->prepare("SELECT COUNT(*) FROM permissions WHERE perm_key = ?");
    $stmt->execute([$key]);

    if ($stmt->fetchColumn() == 0) {
        echo "[ADDING] $key ($label) -> Group: $group\n";
        try {
            $ins = $conn->prepare("INSERT INTO permissions (perm_key, label, perm_group) VALUES (?, ?, ?)");
            $ins->execute([$key, $label, $group]);
        } catch (PDOException $e) {
            echo "[ERROR] Failed to add $key: " . $e->getMessage() . "\n";
        }
    } else {
        echo "[OK] $key exists.\n";
    }
}
echo "Done.\n";
