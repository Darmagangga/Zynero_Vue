<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query('DESCRIBE delivery_orders');
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($cols as $c) echo $c['Field']."\n";
} catch (Exception $e) {
    echo $e->getMessage();
}
