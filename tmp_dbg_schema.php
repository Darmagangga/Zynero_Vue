<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("DESC delivery_orders");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    $stmt2 = $conn->query("DESC pos_gudang");
    print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
