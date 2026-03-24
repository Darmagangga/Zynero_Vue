<?php
require 'api-php/config.php';
try {
    $stm = $conn->query("SELECT id, tgl_mutasi, jenis, ref_no, gudang_id, gudang_tujuan_id, qty_dasar, keterangan, created_at FROM stock_movements ORDER BY id DESC LIMIT 5");
    print_r($stm->fetchAll(PDO::FETCH_ASSOC));

    $stmt = $conn->query("SELECT id, status FROM delivery_orders ORDER BY id DESC LIMIT 1");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
