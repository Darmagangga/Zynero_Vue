<?php
require 'api-php/config.php';
try {
    $stm = $conn->query("SELECT id, tgl_mutasi, jenis, ref_no, Gudang_id, qty_dasar, keterangan, created_at FROM stock_movements ORDER BY id DESC LIMIT 10");
    print_r($stm->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
