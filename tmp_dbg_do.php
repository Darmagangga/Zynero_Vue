<?php
require 'api-php/config.php';

try {
    $stm = $conn->query("SELECT id FROM delivery_orders ORDER BY id DESC LIMIT 1");
    $doId = $stm->fetchColumn();
    if ($doId) {
        $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=?");
        $doCheck->execute([$doId]);
        $doData = $doCheck->fetch(PDO::FETCH_ASSOC);
        print_r($doData);

        $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
        $itemsStmt->execute([$doId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        print_r($items);
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
