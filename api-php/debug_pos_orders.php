<?php
require 'config.php';
$stmt = $conn->query("DESCRIBE pos_orders");
$out = "";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $out .= implode(" | ", $row) . "\n";
}
file_put_contents('pos_orders_desc.txt', $out);
echo "Wrote to pos_orders_desc.txt";
