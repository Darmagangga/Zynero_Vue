<?php
require_once 'config.php';
header("Content-Type: application/json");

try {
    // Cek kolom apa saja yang ada di tabel coa_accounts
    $stmt = $conn->query("DESCRIBE coa_accounts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['columns' => $columns]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
