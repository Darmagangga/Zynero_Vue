<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query('SELECT so.id, so.nomor_so, so.tgl_so, so.status, so.total_transaksi as total, so.uraian, k.nama as customer_nama, g.gnama as gudang_nama FROM sales_orders so LEFT JOIN pos_contacts k ON so.customer_id = k.id LEFT JOIN pos_gudang g ON so.gudang_id = g.id LIMIT 5');
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
