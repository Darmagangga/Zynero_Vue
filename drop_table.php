<?php
require 'api-php/config.php';
try {
    $conn->exec("DROP TABLE IF EXISTS penerimaan_barang_batch");
    echo "Tabel penerimaan_barang_batch berhasil dihapus.\n";
} catch (Exception $e) {
    echo $e->getMessage();
}
