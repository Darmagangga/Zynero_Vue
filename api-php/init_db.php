<?php
require_once 'config.php';
$sql = file_get_contents(__DIR__ . '/../database/system_tables.sql');
try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec($sql);
    echo "SQL Executed Successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
