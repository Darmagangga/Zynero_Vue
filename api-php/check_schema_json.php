<?php
require_once 'config.php';

$tables = ['users', 'branches', 'journal_entries'];
$result = [];

foreach ($tables as $t) {
    try {
        $cols = $conn->query("SHOW COLUMNS FROM $t")->fetchAll(PDO::FETCH_ASSOC);
        $result[$t] = array_column($cols, 'Field');
    } catch (Exception $e) {
        $result[$t] = 'NOT FOUND';
    }
}

echo json_encode($result);
