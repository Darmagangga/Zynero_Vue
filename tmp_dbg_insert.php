<?php
require 'api-php/config.php';
try {
    $conn->beginTransaction();
    $id = 1;
    $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=?");
    $doCheck->execute([$id]);
    $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

    $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
    $itemsStmt->execute([$id]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $qtyDasar = (float)$item['qty_dasar'];
        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
        $qsb->execute([$item['product_id'], $doData['gudang_id']]);
        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
        $saldoSsdh = $saldoSblm - $qtyDasar;

        echo "Updating gudang: qty_dasar=$qtyDasar, saldoSblm=$saldoSblm, saldoSsdh=$saldoSsdh\n";

        $res = $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'keluar', 'DO', ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'Kirim DO')")
            ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

        echo "Insert stock_movements result: " . ($res ? "success" : "failed") . "\n";
    }
    $conn->rollBack();
} catch (Exception $e) {
    $conn->rollBack();
    echo "Exception: " . $e->getMessage();
}
