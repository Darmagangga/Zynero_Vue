<?php
require 'api-php/config.php';
try {
    $stmt = $conn->query("SELECT id, status, tgl_do, gudang_id, nomor_do FROM delivery_orders ORDER BY id DESC LIMIT 2");
    $dos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "DOs:\n";
    print_r($dos);

    foreach ($dos as $do) {
        if ($do['status'] == 'approved') {
            $movements = $conn->prepare("SELECT * FROM stock_movements WHERE ref_type='DO_APPROVE' AND ref_id=?");
            $movements->execute([$do['id']]);
            echo "Movements for DO " . $do['id'] . ":\n";
            print_r($movements->fetchAll(PDO::FETCH_ASSOC));

            $items = $conn->prepare("SELECT product_id, qty_dasar FROM delivery_order_items WHERE do_id=?");
            $items->execute([$do['id']]);
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it) {
                echo "Stock for product " . $it['product_id'] . ":\n";
                $st = $conn->prepare("SELECT * FROM stock_gudang WHERE product_id=?");
                $st->execute([$it['product_id']]);
                print_r($st->fetchAll(PDO::FETCH_ASSOC));
            }
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
