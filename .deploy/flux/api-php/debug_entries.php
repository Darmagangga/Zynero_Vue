<?php
require 'config.php';
$table = 'journal_entries';
$stmt = $conn->query("DESCRIBE $table");
$out = "";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $out .= implode(" | ", $row) . "\n";
}
file_put_contents('entries_desc.txt', $out);
echo "Wrote to entries_desc.txt";
