<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("DESCRIBE pos_batch_out");
    print_r(array_map(fn($c) => $c['Field'], $stmt->fetchAll(PDO::FETCH_ASSOC)));
    $stmt2 = $conn->query("DESCRIBE delivery_order_items");
    print_r(array_map(fn($c) => $c['Field'], $stmt2->fetchAll(PDO::FETCH_ASSOC)));
} catch (Exception $e) {
    echo $e->getMessage();
}
