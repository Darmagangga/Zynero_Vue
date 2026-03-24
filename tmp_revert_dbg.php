<?php
require 'api-php/config.php';
try {
    // Revert the debug script approve
    $conn->query("DELETE FROM stock_movements WHERE id=6 AND keterangan='Kirim DO'");

    // Fix stock_gudang for product 12 to 10
    $conn->query("UPDATE stock_gudang SET qty = 10 WHERE product_id=12 AND gudang_id=1");

    // Reset DO status to need_approve so the user can see it in UI and test
    $conn->query("UPDATE delivery_orders SET status='need_approve' WHERE id=1");

    // Restore batch for pos_batch_in
    $conn->query("UPDATE pos_batch_in SET qty_available = qty_available + 3 WHERE id=(SELECT batch_in_id FROM pos_batch_out WHERE ref_type='DO' AND ref_id=1 LIMIT 1)");

    $conn->query("DELETE FROM pos_batch_transactions WHERE mutation_type='out' AND ref_type='DO' AND ref_id=1");

    echo "Reset complete.\n";
} catch (Exception $e) {
    echo $e->getMessage();
}
