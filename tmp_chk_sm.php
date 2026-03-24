<?php
require 'api-php/config.php';
try {
    $stm = $conn->query("SELECT * FROM stock_movements ORDER BY id DESC LIMIT 10");
    print_r($stm->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
