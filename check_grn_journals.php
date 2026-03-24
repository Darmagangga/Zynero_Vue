<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT * FROM journal_entries WHERE source_module = 'GRN'");
$journals = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "GRN Journals Found:\n";
print_r($journals);

$stmtLines = $conn->query("SELECT l.* FROM journal_entry_lines l JOIN journal_entries e ON l.journal_id = e.journal_id WHERE e.source_module = 'GRN'");
$lines = $stmtLines->fetchAll(PDO::FETCH_ASSOC);
echo "\nLines:\n";
print_r($lines);
