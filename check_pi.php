<?php
require 'api-php/config.php';
$stmt = $conn->query("SHOW TABLES LIKE '%purchase_invoice%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
