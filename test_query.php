<?php
require 'api-php/config.php';
try {
    $sql = "SELECT pb.id, pb.nomor_gr, pb.tgl_terima, pb.uraian, k.nama as supplier_nama 
            FROM penerimaan_barang pb
            LEFT JOIN kontak_bisnis k ON pb.supplier_id = k.id
            WHERE pb.status = 'approved'
            ORDER BY pb.id DESC LIMIT 20 OFFSET 0";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    echo "OK";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
