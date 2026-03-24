<?php
require_once 'config.php';
header("Content-Type: application/json");
try {
    $stmt = $conn->query("SELECT * FROM pos_payment_methods");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
