<?php
require_once 'config.php';
$cols = $conn->query("SHOW COLUMNS FROM journal_entries")->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $cols);
