<?php
require_once 'config.php';

header('Content-Type: text/plain');

function checkTable($conn, $tableName, $dateCol = 'created_at')
{
    echo "--------------------------------------------------\n";
    echo "CHECKING TABLE: $tableName\n";
    echo "--------------------------------------------------\n";

    // 1. Check Columns
    try {
        $stmt = $conn->query("DESCRIBE $tableName");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('branch_id', $columns)) {
            echo "[OK] Column 'branch_id' EXISTS.\n";
        } else {
            echo "[FAIL] Column 'branch_id' MISSING!\n";
            return;
        }

        // 2. Check Recent Data
        echo "\nRecent 5 Entries:\n";
        $stmt = $conn->query("SELECT * FROM $tableName ORDER BY $dateCol DESC LIMIT 5");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            echo "No data found.\n";
        } else {
            foreach ($rows as $row) {
                // Adjust ID column based on table
                $idCol = 'id';
                if ($tableName === 'journal_entries') $idCol = 'journal_id';
                if ($tableName === 'cash_transactions') $idCol = 'cash_id';
                if ($tableName === 'pos_orders') $idCol = 'order_id';

                $id = $row[$idCol] ?? '?';
                $branch = $row['branch_id'] ?? 'NULL';
                $date = $row[$dateCol] ?? '?';

                echo "ID: $id | Date: $date | Branch ID: $branch\n";
            }
        }
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

// Check Key Tables
checkTable($conn, 'journal_entries', 'journal_date');
checkTable($conn, 'cash_transactions', 'transaction_date');
checkTable($conn, 'pos_orders', 'created_at');
