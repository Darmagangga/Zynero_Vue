<?php
require 'api-php/config.php';
try {
    $conn->query("UPDATE delivery_orders SET status='need_approve' WHERE id=2");

    // Simulate approve
    $id = 2;
    $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=? AND status='need_approve'");
    $doCheck->execute([$id]);
    $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

    echo "DO Status: " . print_r($doData, true) . "\n";

    $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
    $transit_gudang_id = $trStmt->fetchColumn();
    echo "Transit Gudang: $transit_gudang_id\n";

    $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
    $itemsStmt->execute([$id]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Items: " . count($items) . "\n";

    foreach ($items as $item) {
        $qtyDasar = (float)$item['qty_dasar'];
        echo "Processing Item {$item['product_id']}, Qty: $qtyDasar\n";

        // 1. UPDATE GUDANG ASAL
        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
        $qsb->execute([$item['product_id'], $doData['gudang_id']]);
        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
        $saldoSsdh = $saldoSblm - $qtyDasar;

        echo "Stock Asal Sblm: $saldoSblm, Ssdh: $saldoSsdh\n";

        $res = $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_keluar', 'DO_APPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'DO: Pindah ke Gudang Transit')")
            ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $transit_gudang_id, $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

        echo "Insert Mutasi Keluar: " . ($res ? "OK" : "FAIL") . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
