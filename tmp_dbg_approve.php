<?php
require 'api-php/config.php';

$id = 1;
try {
    $conn->beginTransaction();

    // ensure it is need_approve before we approve
    $conn->query("UPDATE delivery_orders SET status='need_approve' WHERE id=$id");

    $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=? AND status='need_approve'");
    $doCheck->execute([$id]);
    $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

    if (!$doData) {
        throw new Exception("DO tidak valid atau sudah diapprove");
    }

    $stmt = $conn->prepare("UPDATE delivery_orders SET status='approved' WHERE id=?");
    $stmt->execute([$id]);

    // Deduct Stock and Update SO 
    $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
    $itemsStmt->execute([$id]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Processing " . count($items) . " items...\n";

    foreach ($items as $item) {
        $qtyDasar = (float)$item['qty_dasar'];

        // Update stock_gudang
        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
        $qsb->execute([$item['product_id'], $doData['gudang_id']]);
        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
        $saldoSsdh = $saldoSblm - $qtyDasar;

        $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id=? AND gudang_id=?")
            ->execute([$qtyDasar, $item['product_id'], $doData['gudang_id']]);

        // Insert into stock_movements
        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'keluar', 'DO', ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'Kirim DO')")
            ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

        echo "Stock deduction done for product {$item['product_id']} (Qty: $qtyDasar)\n";

        // Update batch transactions
        $bStmt = $conn->prepare("SELECT batch_in_id, qty_out FROM pos_batch_out WHERE ref_type='DO' AND ref_id=? AND product_id=?");
        $bStmt->execute([$id, $item['product_id']]);
        $doBatches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

        echo "Found " . count($doBatches) . " batches to deduct\n";

        $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id, product_id, gudang_id, mutation_type, qty, ref_type, ref_id) VALUES (?,?,?,?,?,?,?)");
        $potongBatch = $conn->prepare("UPDATE pos_batch_in SET qty_available = qty_available - ? WHERE id=?");

        foreach ($doBatches as $b) {
            $potongBatch->execute([$b['qty_out'], $b['batch_in_id']]);
            $transStmt->execute([$b['batch_in_id'], $item['product_id'], $doData['gudang_id'], 'out', $b['qty_out'], 'DO', $id]);
        }

        // Update SO Item qty_dikirim
        if (!empty($item['so_item_id'])) {
            $conn->prepare("UPDATE sales_order_items SET qty_dikirim = qty_dikirim + ? WHERE id=?")
                ->execute([$qtyDasar, $item['so_item_id']]);
            echo "SO Item updated\n";
        }
    }

    $conn->commit();
    echo "\nCommit success.\n";
} catch (Exception $e) {
    if (isset($conn)) $conn->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
