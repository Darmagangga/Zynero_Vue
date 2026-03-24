<?php
require 'config.php';
$stmt = $conn->query('SHOW COLUMNS FROM pos_products');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . "\n";
}
