<?php
require 'api-php/config.php';
try {
    $_POST = json_decode('{"id": 2}', true);
    $_GET['action'] = 'approve';
    // Emulate POST request
    $method = 'POST';
    $action = 'approve';
    $input = ['id' => 2];

    $id = $input['id'] ?? null;
    $conn->beginTransaction();

    $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=? AND status='need_approve'");
    $doCheck->execute([$id]);
    $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

    if (!$doData) {
        throw new Exception("DO tidak valid atau sudah diapprove");
    }

    echo "Found DO!\n";
    $conn->rollBack();
} catch (Exception $e) {
    echo $e->getMessage();
}
