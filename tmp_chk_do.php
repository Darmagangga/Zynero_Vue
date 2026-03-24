<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("SELECT id, status, tgl_do, gudang_id, nomor_do FROM delivery_orders ORDER BY id DESC LIMIT 1");
    $doData = $stmt->fetch(PDO::FETCH_ASSOC);
    print_r($doData);

    if ($doData) {
        $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
        $itemsStmt->execute([$doData['id']]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        print_r($items);

        $movements = $conn->prepare("SELECT * FROM stock_movements WHERE ref_type='DO_APPROVE' AND ref_id=?");
        $movements->execute([$doData['id']]);
        print_r($movements->fetchAll(PDO::FETCH_ASSOC));
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
