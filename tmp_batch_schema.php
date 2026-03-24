<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("DESCRIBE pos_batch_in");
    print_r(array_map(fn($c) => $c['Field'], $stmt->fetchAll(PDO::FETCH_ASSOC)));
} catch (Exception $e) {
    echo $e->getMessage();
}
