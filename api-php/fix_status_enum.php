<?php
require 'config.php';

try {
    // 1. Alter cash_transactions
    $sql1 = "ALTER TABLE cash_transactions MODIFY COLUMN status ENUM('draft', 'posted', 'void', 'pending') DEFAULT 'draft'";
    $conn->exec($sql1);
    echo "cash_transactions updated.\n";

    // 2. Alter journal_entries
    $sql2 = "ALTER TABLE journal_entries MODIFY COLUMN status ENUM('draft', 'posted', 'void', 'pending') DEFAULT 'draft'";
    $conn->exec($sql2);
    echo "journal_entries updated.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
