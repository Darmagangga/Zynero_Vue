<?php
require_once 'config.php';
header("Content-Type: text/plain");

try {
    echo "--- TABLE STRUCTURE ---\n";
    $stmt = $conn->query("DESCRIBE coa_accounts");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }

    echo "\n--- DATA SAMPLES (First 5) ---\n";
    $stmt = $conn->query("SELECT * FROM coa_accounts LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
