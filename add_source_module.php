<?php
require 'api-php/config.php';

try {
    // Tambahkan kolom source_module jika belum ada
    $stmt = $conn->query("DESCRIBE journal_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('source_module', $columns)) {
        $conn->exec("ALTER TABLE journal_entries ADD COLUMN source_module VARCHAR(50) DEFAULT 'MANUAL' AFTER branch_id");
        echo "Kolom 'source_module' berhasil ditambahkan ke tabel journal_entries.\n";
    } else {
        echo "Kolom 'source_module' sudah ada.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
