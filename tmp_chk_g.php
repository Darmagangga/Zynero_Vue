<?php
require 'api-php/config.php';
try {
    $stm = $conn->query("SELECT id, gkode, gnama FROM pos_gudang");
    print_r($stm->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
