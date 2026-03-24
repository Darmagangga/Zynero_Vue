<?php
require 'api-php/config.php';
try {
    $trStmt = $conn->query("SELECT id, gnama FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
    $transit = $trStmt->fetch(PDO::FETCH_ASSOC);
    if ($transit) {
        $gudang_id = $transit['id'];
        echo "Gudang: " . $transit['gnama'] . " (ID: $gudang_id)\n";

        $stockStmt = $conn->prepare("SELECT product_id, qty FROM stock_gudang WHERE gudang_id = ?");
        $stockStmt->execute([$gudang_id]);
        $stocks = $stockStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($stocks) > 0) {
            echo "Ada " . count($stocks) . " macam barang:\n";
            print_r($stocks);
        } else {
            echo "Stok di gudang transit saat ini KOSONG (0).\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
