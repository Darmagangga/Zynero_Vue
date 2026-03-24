<?php
require 'api-php/config.php';

try {

    // 1. Sales Orders
    $conn->exec("CREATE TABLE IF NOT EXISTS sales_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_so VARCHAR(50) NOT NULL UNIQUE,
        tgl_so DATE NOT NULL,
        customer_id INT,
        branch_id INT,
        gudang_id INT, -- default warehouse to pick from
        uraian VARCHAR(255),
        uang VARCHAR(10) DEFAULT 'IDR',
        kurs DECIMAL(15,4) DEFAULT 1,
        status ENUM('draft', 'need_approve', 'approved', 'partial', 'completed', 'void') DEFAULT 'draft',
        subtotal DECIMAL(15,2) DEFAULT 0,
        diskon DECIMAL(15,2) DEFAULT 0,
        pajak DECIMAL(15,2) DEFAULT 0,
        total DECIMAL(15,2) DEFAULT 0,
        catatan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS sales_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        so_id INT NOT NULL,
        product_id INT NOT NULL,
        satuan_id INT,
        konversi DECIMAL(15,4) DEFAULT 1,
        qty_pesan DECIMAL(15,4) DEFAULT 0,
        qty_dasar DECIMAL(15,4) DEFAULT 0,
        harga_satuan DECIMAL(15,4) DEFAULT 0,
        diskon DECIMAL(15,2) DEFAULT 0,
        subtotal DECIMAL(15,2) DEFAULT 0,
        catatan VARCHAR(255),
        cost_center VARCHAR(100),
        proyek VARCHAR(100),
        urutan INT DEFAULT 0
    )");

    // 2. Delivery Orders
    $conn->exec("CREATE TABLE IF NOT EXISTS delivery_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_do VARCHAR(50) NOT NULL UNIQUE,
        tgl_do DATE NOT NULL,
        ref_so_id INT,
        customer_id INT,
        branch_id INT,
        gudang_id INT,
        uraian VARCHAR(255),
        status ENUM('draft', 'need_approve', 'approved', 'partial_dr', 'completed', 'void') DEFAULT 'draft',
        catatan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS delivery_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        do_id INT NOT NULL,
        so_item_id INT,
        product_id INT NOT NULL,
        satuan_id INT,
        konversi DECIMAL(15,4) DEFAULT 1,
        qty_kirim DECIMAL(15,4) DEFAULT 0,
        qty_dasar DECIMAL(15,4) DEFAULT 0,
        use_batch TINYINT(1) DEFAULT 0,
        use_serial TINYINT(1) DEFAULT 0,
        catatan VARCHAR(255),
        urutan INT DEFAULT 0
    )");

    // 3. Delivery Reports
    $conn->exec("CREATE TABLE IF NOT EXISTS delivery_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_dr VARCHAR(50) NOT NULL UNIQUE,
        tgl_dr DATE NOT NULL,
        ref_do_id INT,
        customer_id INT,
        branch_id INT,
        gudang_id INT,
        uraian VARCHAR(255),
        status ENUM('draft', 'need_approve', 'approved', 'partial_si', 'completed', 'void') DEFAULT 'draft',
        penerima VARCHAR(100),
        catatan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS delivery_report_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        dr_id INT NOT NULL,
        do_item_id INT,
        product_id INT NOT NULL,
        satuan_id INT,
        konversi DECIMAL(15,4) DEFAULT 1,
        qty_diterima DECIMAL(15,4) DEFAULT 0,
        qty_dasar DECIMAL(15,4) DEFAULT 0,
        kondisi ENUM('baik', 'rusak', 'hilang') DEFAULT 'baik',
        use_batch TINYINT(1) DEFAULT 0,
        use_serial TINYINT(1) DEFAULT 0,
        catatan VARCHAR(255),
        urutan INT DEFAULT 0
    )");

    // 4. Sales Invoices
    $conn->exec("CREATE TABLE IF NOT EXISTS sales_invoices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_si VARCHAR(50) NOT NULL UNIQUE,
        tgl_si DATE NOT NULL,
        tgl_jatuh_tempo DATE,
        ref_dr_id INT,
        customer_id INT,
        branch_id INT,
        uraian VARCHAR(255),
        uang VARCHAR(10) DEFAULT 'IDR',
        kurs DECIMAL(15,4) DEFAULT 1,
        status ENUM('draft', 'need_approve', 'approved', 'paid', 'void') DEFAULT 'draft',
        subtotal DECIMAL(15,2) DEFAULT 0,
        diskon DECIMAL(15,2) DEFAULT 0,
        pajak DECIMAL(15,2) DEFAULT 0,
        total DECIMAL(15,2) DEFAULT 0,
        catatan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS sales_invoice_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        si_id INT NOT NULL,
        dr_item_id INT,
        product_id INT NOT NULL,
        satuan_id INT,
        konversi DECIMAL(15,4) DEFAULT 1,
        qty_tagih DECIMAL(15,4) DEFAULT 0,
        qty_dasar DECIMAL(15,4) DEFAULT 0,
        harga_satuan DECIMAL(15,4) DEFAULT 0,
        diskon DECIMAL(15,2) DEFAULT 0,
        subtotal DECIMAL(15,2) DEFAULT 0,
        use_batch TINYINT(1) DEFAULT 0,
        use_serial TINYINT(1) DEFAULT 0,
        cost_center VARCHAR(100),
        proyek VARCHAR(100),
        catatan VARCHAR(255),
        urutan INT DEFAULT 0
    )");

    echo "Sales tables created successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
