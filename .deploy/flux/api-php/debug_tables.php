<?php
require 'config.php';
function ls_cols($conn, $table)
{
    echo "\n--- $table columns ---\n";
    $stmt = $conn->query("DESCRIBE $table");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo $row['Field'] . " (" . $row['Type'] . ") " . ($row['Null'] == 'NO' ? 'NOT NULL' : 'NULL') . "\n";
    }
}
ls_cols($conn, 'journal_entries');
ls_cols($conn, 'journal_entry_lines');
ls_cols($conn, 'coa_accounts');
