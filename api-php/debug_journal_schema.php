<?php
require_once 'config.php';
header("Content-Type: text/plain");
try {
    echo "--- journal_entries ---\n";
    $stmt = $conn->query("DESCRIBE journal_entries");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    echo "\n--- journal_entry_lines ---\n";
    $stmt = $conn->query("DESCRIBE journal_entry_lines");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
