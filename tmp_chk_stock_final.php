<?php
require 'api-php/config.php';
try {
    $stm = $conn->query("SELECT * FROM stock_movements ORDER BY id DESC LIMIT 5");
    print_r($stm->fetchAll(PDO::FETCH_ASSOC));

    $stm2 = $conn->query("SELECT * FROM stock_gudang");
    print_r($stm2->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
