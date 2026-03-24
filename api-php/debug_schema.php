<?php
require 'config.php';
$table = 'journal_entry_lines';
$stmt = $conn->query("SHOW CREATE TABLE $table");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
