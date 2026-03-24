<?php
require 'api-php/config.php';
$cols = $conn->query("SHOW COLUMNS FROM pos_products")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . "\n";
}
