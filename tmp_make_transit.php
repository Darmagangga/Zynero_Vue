<?php
require 'api-php/config.php';
try {
    $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
    $transit_gudang_id = $trStmt->fetchColumn();
    if (!$transit_gudang_id) {
        $conn->query("INSERT INTO pos_gudang (gkode, gnama, glokasi, is_active) VALUES ('G-TRANSIT', 'Gudang Transit / Pengiriman', '1', 1)");
        $transit_gudang_id = $conn->lastInsertId();
        echo "Created Transit Warehouse ID: $transit_gudang_id\n";
    } else {
        echo "Found Transit Warehouse ID: $transit_gudang_id\n";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
