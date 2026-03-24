<?php
require_once 'config.php';

header('Content-Type: text/html');

function checkAndAddColumn($conn, $table, $column)
{
    echo "<h3>Checking table: $table</h3>";

    // Check column
    $stmt = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    $exists = $stmt->fetch();

    if ($exists) {
        echo "<div style='color: green'>[OK] Column '$column' exists.</div>";
    } else {
        echo "<div style='color: red'>[MISSING] Column '$column' does not exist. Adding it now...</div>";
        try {
            $conn->exec("ALTER TABLE $table ADD COLUMN $column INT(11) NULL DEFAULT 1 AFTER tenant_id"); // Assuming tenant_id exists, fallback position if not
            echo "<div style='color: blue'>[SUCCESS] Added column '$column'.</div>";
        } catch (PDOException $e) {
            // Try adding at the end if tenant_id doesn't exist or other error
            try {
                $conn->exec("ALTER TABLE $table ADD COLUMN $column INT(11) NULL DEFAULT 1");
                echo "<div style='color: blue'>[SUCCESS] Added column '$column' (at end).</div>";
            } catch (PDOException $ex) {
                echo "<div style='color: darkred'>[ERROR] Failed to add column: " . $ex->getMessage() . "</div>";
            }
        }
    }
}

echo "<h1>Database Branch Check</h1>";
checkAndAddColumn($conn, 'journal_entries', 'branch_id');
checkAndAddColumn($conn, 'cash_transactions', 'branch_id');
checkAndAddColumn($conn, 'pos_orders', 'branch_id');

echo "<br><hr><br>";
echo "<h3>Recent Data Check (Branch ID)</h3>";

function showRecent($conn, $table, $idCol)
{
    echo "<b>$table:</b><br>";
    if (!$conn) {
        echo "Database connection is NULL<br>";
        return;
    }
    $stmt = $conn->query("SELECT $idCol, branch_id FROM $table ORDER BY $idCol DESC LIMIT 3");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            echo "ID: " . $r[$idCol] . " => Branch: " . ($r['branch_id'] ?? 'NULL') . "<br>";
        }
    } else {
        echo "No data.<br>";
    }
    echo "<br>";
}

showRecent($conn, 'journal_entries', 'journal_id');
showRecent($conn, 'cash_transactions', 'cash_id');
showRecent($conn, 'pos_orders', 'order_id');
