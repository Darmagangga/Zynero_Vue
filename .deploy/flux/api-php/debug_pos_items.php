<?php
require 'config.php';
$stmt = $conn->query("DESCRIBE pos_order_items");
$out = "";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $out .= implode(" | ", $row) . "\n";
}
file_put_contents('pos_order_items_desc.txt', $out);
echo "Wrote to pos_order_items_desc.txt";
