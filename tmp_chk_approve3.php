<?php
require 'api-php/config.php';
try {
    $conn->beginTransaction();

    // reset to need_approve unconditionally for test
    $conn->query("UPDATE delivery_orders SET status='need_approve' WHERE id=2");

    $id = 2;
    $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=? AND status='need_approve'");
    $doCheck->execute([$id]);
    $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

    echo "Attempting to approve DO #$id...\n";

    if (!$doData) throw new Exception("DO tidak valid atau sudah diapprove");

    $stmt = $conn->prepare("UPDATE delivery_orders SET status='approved' WHERE id=?");
    $stmt->execute([$id]);

    $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
    $transit_gudang_id = $trStmt->fetchColumn();
    if (!$transit_gudang_id) {
        $conn->query("INSERT INTO pos_gudang (gkode, gnama, glokasi, is_active) VALUES ('G-TRANSIT', 'Gudang Transit / Pengiriman', '1', 1)");
        $transit_gudang_id = $conn->lastInsertId();
    }

    $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
    $itemsStmt->execute([$id]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $qtyDasar = (float)$item['qty_dasar'];
        echo "Processing item prod: {$item['product_id']}, qty: $qtyDasar\n";

        // 1. UPDATE GUDANG ASAL (Keluaran)
        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
        $qsb->execute([$item['product_id'], $doData['gudang_id']]);
        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
        $saldoSsdh = $saldoSblm - $qtyDasar;

        $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id=? AND gudang_id=?")
            ->execute([$qtyDasar, $item['product_id'], $doData['gudang_id']]);

        // Insert into stock_movements (Gudang Asal)
        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_keluar', 'DO_APPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'DO: Pindah ke Gudang Transit')")
            ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $transit_gudang_id, $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

        // 2. UPDATE GUDANG TRANSIT (Masukan)
        $qTrans = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
        $qTrans->execute([$item['product_id'], $transit_gudang_id]);
        if ($qTrans->rowCount() > 0) {
            $saldoTransitSblm = (float)$qTrans->fetchColumn();
            $conn->prepare("UPDATE stock_gudang SET qty = qty + ? WHERE product_id=? AND gudang_id=?")->execute([$qtyDasar, $item['product_id'], $transit_gudang_id]);
        } else {
            $saldoTransitSblm = 0;
            $conn->prepare("INSERT INTO stock_gudang (product_id, gudang_id, satuan_id, qty) VALUES (?, ?, ?, ?)")->execute([$item['product_id'], $transit_gudang_id, $item['satuan_id'], $qtyDasar]);
        }
        $saldoTransitSsdh = $saldoTransitSblm + $qtyDasar;

        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_masuk', 'DO_APPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'DO: Masuk ke Gudang Transit')")
            ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $transit_gudang_id, $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoTransitSblm, $saldoTransitSsdh]);

        echo "Stock deducted and movements inserted successfully for item {$item['product_id']}\n";
    }

    $conn->commit();
    echo "Approval complete.\n";
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "Error: " . $e->getMessage() . "\n";
}
