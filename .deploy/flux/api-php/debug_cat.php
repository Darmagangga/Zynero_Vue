<?php
require 'config.php';
$stmt = $conn->query("DESCRIBE category_product");
$out = "";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $out .= implode(" | ", $row) . "\n";
}
file_put_contents('category_product_desc.txt', $out);
echo "Wrote to category_product_desc.txt";
