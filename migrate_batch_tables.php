<?php
require 'api-php/config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. pos_batch_in: Mencatat SEMUA barang masuk yang memiliki Batch/Serial
    // Ini juga menjadi acuan "Stok per Batch" karena ada field qty_available
    $sqlBatchIn = "CREATE TABLE IF NOT EXISTS pos_batch_in (
        id INT PRIMARY KEY AUTO_INCREMENT,
        product_id INT NOT NULL,
        gudang_id INT NOT NULL,
        batch_no VARCHAR(100) NOT NULL,
        type ENUM('batch', 'serial') DEFAULT 'batch',
        tgl_produksi DATE,
        tgl_expired DATE,
        qty_in DECIMAL(15,4) NOT NULL,
        qty_available DECIMAL(15,4) NOT NULL,
        cost DECIMAL(15,4) DEFAULT 0,
        ref_type VARCHAR(50) NOT NULL COMMENT 'e.g., GRN, Opening, Adjustment',
        ref_id INT NOT NULL COMMENT 'ID dari transaksi asal',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(product_id),
        INDEX(batch_no),
        INDEX(gudang_id)
    )";
    $conn->exec($sqlBatchIn);
    echo "Tabel pos_batch_in berhasil dibuat.\n";

    // 2. pos_batch_out: Mencatat barang keluar dari Batch/Serial tertentu
    // Berelasi dengan pos_batch_in(id) untuk tahu batch mana yang keluar (FIFO/FEFO)
    $sqlBatchOut = "CREATE TABLE IF NOT EXISTS pos_batch_out (
        id INT PRIMARY KEY AUTO_INCREMENT,
        batch_in_id INT NOT NULL,
        product_id INT NOT NULL,
        gudang_id INT NOT NULL,
        qty_out DECIMAL(15,4) NOT NULL,
        ref_type VARCHAR(50) NOT NULL COMMENT 'e.g., Sales, Transfer_Out',
        ref_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (batch_in_id) REFERENCES pos_batch_in(id) ON DELETE CASCADE
    )";
    $conn->exec($sqlBatchOut);
    echo "Tabel pos_batch_out berhasil dibuat.\n";

    // 3. pos_batch_transactions: Ledger/Riwayat mutasi untuk setiap Batch/Serial
    // Berelasi otomatis dengan pos_batch_in, menyatukan IN dan OUT
    $sqlBatchTrans = "CREATE TABLE IF NOT EXISTS pos_batch_transactions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        batch_in_id INT NOT NULL,
        batch_out_id INT DEFAULT NULL,
        product_id INT NOT NULL,
        gudang_id INT NOT NULL,
        mutation_type ENUM('in', 'out', 'adjustment') NOT NULL,
        qty DECIMAL(15,4) NOT NULL COMMENT 'Positif untuk in, negatif untuk out',
        ref_type VARCHAR(50) NOT NULL,
        ref_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (batch_in_id) REFERENCES pos_batch_in(id) ON DELETE CASCADE,
        FOREIGN KEY (batch_out_id) REFERENCES pos_batch_out(id) ON DELETE CASCADE
    )";
    $conn->exec($sqlBatchTrans);
    echo "Tabel pos_batch_transactions berhasil dibuat.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
