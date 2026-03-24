// Use absolute path to ensure require works regardless of CWD
require __DIR__ . '/config.php';
header('Content-Type: text/plain');

$roleName = 'staff';
echo "--- CHECKING ROLE PERMISSIONS: $roleName ---\n";

// 1. Get Role ID
$stmt = $conn->prepare("SELECT id FROM roles WHERE name = ? OR name = ?");
$stmt->execute([$roleName, ucfirst($roleName)]);
$roleId = $stmt->fetchColumn();

if (!$roleId) {
die("Error: Role '$roleName' not found.\n");
}

// 2. FORCE REMOVE 'menu_dashboard'
$permKey = 'menu_dashboard';
$check = $conn->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND perm_key = ?");
$check->execute([$roleId, $permKey]);

if ($check->fetchColumn() > 0) {
$del = $conn->prepare("DELETE FROM role_permissions WHERE role_id = ? AND perm_key = ?");
$del->execute([$roleId, $permKey]);
echo "[!] ACTION: Removed '$permKey' (Dashboard Access) from DB.\n";
} else {
echo "[OK] STATUS: 'menu_dashboard' is NOT present in DB. Good.\n";
}

// 3. List Remaining Permissions
$stmtList = $conn->prepare("SELECT perm_key FROM role_permissions WHERE role_id = ?");
$stmtList->execute([$roleId]);
$perms = $stmtList->fetchAll(PDO::FETCH_COLUMN);

echo "\n--- CURRENT ACTIVE PERMISSIONS FOR STAFF ---\n";
if (empty($perms)) {
echo "(None)\n";
} else {
foreach ($perms as $p) {
echo "[√] $p\n";
}
}
echo "------------------------------------------\n";