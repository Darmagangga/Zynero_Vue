<?php
require 'config.php';
$table = 'journal_entry_lines';
$stmt = $conn->query("DESCRIBE $table");
$out = "";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $out .= implode(" | ", $row) . "\n";
}
file_put_contents('lines_desc.txt', $out);
echo "Wrote to lines_desc.txt";
