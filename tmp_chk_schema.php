<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("SHOW COLUMNS FROM stock_movements LIKE 'jenis'");
    print_r($stmt->fetch(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
