<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("DESC stock_movements");
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($result);
} catch (Exception $e) {
    echo $e->getMessage();
}
