<?php
require 'api-php/config.php';
try {
    $conn->exec("ALTER TABLE stock_movements MODIFY COLUMN jenis enum('stok_awal','masuk','keluar','mutasi_masuk','mutasi_keluar','transfer_masuk','transfer_keluar','retur_beli','retur_jual','opname_plus','opname_minus') NOT NULL");
    echo "Schema updated successfully.\n";

    // reset things
    $conn->query("UPDATE delivery_orders SET status='need_approve' WHERE id=2");
} catch (Exception $e) {
    echo $e->getMessage();
}
