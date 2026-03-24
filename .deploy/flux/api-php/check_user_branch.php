<?php
require __DIR__ . '/config.php';
header('Content-Type: text/plain');

$username = 'kasir_petapanpark';
echo "--- Checking User: $username ---\n";

// 1. Get User Data
$stmt = $conn->prepare("SELECT user_id, username, branch_id, access_all_branches FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found!\n");
}

print_r($user);

echo "\n--- Available Branches ---\n";
// 2. List Branches
try {
    $branches = $conn->query("SELECT * FROM branches")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($branches as $row) {
        echo "ID: " . $row['branch_id'] . " | Name: " . $row['branch_name'] . "\n";
        if (stripos($row['branch_name'], 'petapan') !== false) {
            $targetBranchId = $row['branch_id'];
            echo "   -> MATCH FOUND for 'petapanpark' (ID: $targetBranchId)\n";
        }
    }
} catch (PDOException $e) {
    echo "Error listing branches: " . $e->getMessage() . "\n";
}

// 3. Fix if needed
if (isset($targetBranchId) && ($user['branch_id'] != $targetBranchId)) {
    echo "\n--- AUTO-FIXING USER BRANCH ---\n";
    echo "Updating user branch_id to $targetBranchId...\n";
    $upd = $conn->prepare("UPDATE users SET branch_id = ? WHERE user_id = ?");
    $upd->execute([$targetBranchId, $user['user_id']]);
    echo "Done. Please try login again.\n";
} elseif (isset($targetBranchId)) {
    echo "\nUser already has correct branch_id ($targetBranchId).\n";
} else {
    echo "\nCold not find a branch named 'petapanpark'. Please check branch names.\n";
}
