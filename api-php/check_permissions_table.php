<?php
require __DIR__ . '/config.php';
header('Content-Type: text/plain');

$stmt = $conn->query("SELECT perm_key, label FROM permissions ORDER BY perm_key");
$existing = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

echo "--- EXISTING PERMISSIONS IN DB ---\n";
foreach ($existing as $key => $label) {
    echo "[$key] $label\n";
}

// REQUIRED KEYS FROM SIDEBAR
$required = [
    'menu_dashboard' => 'Access Dashboard',
    'menu_pos' => 'Access POS',
    'menu_pos_history' => 'Access POS History',
    'menu_journal' => 'Access Adjustment Journal',
    'menu_cash' => 'Access Cash Transaction',
    'menu_ledger' => 'Access General Ledger',
    'menu_reports' => 'Access Financial Reports',
    'menu_branches' => 'Access Branches',
    'menu_products' => 'Access Master Products',
    'menu_payments' => 'Access Payment Methods',
    'menu_coa' => 'Access Chart of Accounts',
    'menu_users' => 'Access Users',
    'menu_roles' => 'Access Roles',
    'menu_settings' => 'Access Settings'
];

echo "\n--- MISSING PERMISSIONS ---\n";
$missing = [];
foreach ($required as $key => $label) {
    if (!array_key_exists($key, $existing)) {
        echo "[MISSING] $key\n";
        $missing[$key] = $label;
    }
}

if (empty($missing)) {
    echo "All sidebar menus specific permissions are present.\n";
} else {
    echo "Some permissions are missing. Run fix script to add them.\n";
}
