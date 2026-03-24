<?php
require_once 'config.php';

function checkTableCols($table)
{
    global $conn;
    try {
        $cols = $conn->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_ASSOC);
        echo "Table: $table\n";
        foreach ($cols as $col) {
            echo " - {$col['Field']} ({$col['Type']})\n";
        }
        echo "--------------------------\n";
    } catch (Exception $e) {
        echo "Table $table not found.\n";
    }
}

checkTableCols('users');
checkTableCols('branches');
checkTableCols('journal_entries');
checkTableCols('cash_transactions');
checkTableCols('pos_orders');
checkTableCols('roles');
