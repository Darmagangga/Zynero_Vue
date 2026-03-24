<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("SELECT * FROM delivery_orders ORDER BY id DESC LIMIT 2");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    $stmt2 = $conn->query("SELECT * FROM stock_movements ORDER BY id DESC LIMIT 5");
    print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
