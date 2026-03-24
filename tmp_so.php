<?php
require_once 'api-php/config.php';

$queries = [
    "ALTER TABLE sales_orders ADD COLUMN biaya_lain_persen DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_orders ADD COLUMN biaya_lain_nominal DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_orders ADD COLUMN biaya_lain_coa_id INT(11) NULL",
    "ALTER TABLE sales_orders ADD COLUMN termasuk_pajak TINYINT(1) DEFAULT 0",
    "ALTER TABLE sales_orders CHANGE diskon diskon_nominal DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_orders ADD COLUMN diskon_persen DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_orders CHANGE pajak total_pajak DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_orders CHANGE total total_transaksi DECIMAL(15,2) DEFAULT 0",
    
    "ALTER TABLE sales_order_items ADD COLUMN pajak_id INT(11) NULL",
    "ALTER TABLE sales_order_items ADD COLUMN pajak_persen DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_order_items ADD COLUMN jml_pajak DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_order_items ADD COLUMN total DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_order_items CHANGE diskon diskon_nominal DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE sales_order_items ADD COLUMN diskon_persen DECIMAL(15,2) DEFAULT 0"
];

foreach ($queries as $q) {
    try {
        $conn->exec($q);
        echo "OK: $q\n";
    } catch(Exception $e) {
        echo "ERR: " . $e->getMessage() . "\n";
    }
}
