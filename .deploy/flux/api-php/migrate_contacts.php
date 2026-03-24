<?php
require_once 'config.php';

try {
    $db = new PDO("mysql:host=localhost;dbname=synero", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create pos_contacts table
    $sql = "CREATE TABLE IF NOT EXISTS pos_contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipe VARCHAR(50) NOT NULL COMMENT 'Customer, Supplier, Karyawan, Lainnya',
        kode VARCHAR(50) NOT NULL UNIQUE,
        nama VARCHAR(150) NOT NULL,
        no_hp VARCHAR(50) NULL,
        is_active TINYINT DEFAULT 1,
        
        -- TAB INFORMASI --
        branch_id INT NULL,
        gudang_id INT NULL,
        lokasi VARCHAR(100) NULL,
        sub_divisi VARCHAR(100) NULL,
        divisi VARCHAR(100) NULL,
        kategori_supplier VARCHAR(100) NULL,
        kategori_customer VARCHAR(100) NULL,
        kategori_salesman VARCHAR(100) NULL,
        salesman VARCHAR(100) NULL,
        kontak_person VARCHAR(100) NULL,
        area VARCHAR(100) NULL,
        termin_global TINYINT DEFAULT 0,
        
        -- TAB ALAMAT TAGIHAN --
        bill_alamat TEXT NULL,
        bill_kota VARCHAR(100) NULL,
        bill_kodepos VARCHAR(20) NULL,
        bill_email VARCHAR(100) NULL,
        bill_telp1 VARCHAR(50) NULL,
        bill_no_izin VARCHAR(100) NULL,
        bill_no_sertifikasi VARCHAR(100) NULL,
        bill_propinsi VARCHAR(100) NULL,
        bill_kontak VARCHAR(100) NULL,
        bill_negara VARCHAR(100) NULL,
        bill_telp2 VARCHAR(50) NULL,
        bill_fax VARCHAR(50) NULL,
        
        -- TAB ALAMAT KIRIM --
        ship_alamat TEXT NULL,
        ship_kota VARCHAR(100) NULL,
        ship_propinsi VARCHAR(100) NULL,
        ship_negara VARCHAR(100) NULL,
        
        -- TAB TRANSAKSI PEMBELIAN --
        buy_termin VARCHAR(100) NULL,
        buy_pajak VARCHAR(100) NULL,
        buy_bag_pembelian VARCHAR(100) NULL,
        buy_batas_hutang DECIMAL(15,2) DEFAULT 0,
        buy_rek_hutang INT NULL COMMENT 'COA ID',
        buy_edit_user_lain TINYINT DEFAULT 0,
        buy_konsinyasi TINYINT DEFAULT 0,
        
        -- TAB TRANSAKSI PENJUALAN --
        sell_termin VARCHAR(100) NULL,
        sell_pajak VARCHAR(100) NULL,
        sell_bag_penjualan VARCHAR(100) NULL,
        sell_komisi DECIMAL(10,2) DEFAULT 0,
        sell_batas_piutang DECIMAL(15,2) DEFAULT 0,
        sell_rek_piutang INT NULL COMMENT 'COA ID',
        sell_tingkat_harga INT DEFAULT 0,
        
        -- TAB LAIN-LAIN --
        tgl_kontrak DATE NULL,
        bank VARCHAR(100) NULL,
        jenis_kelamin VARCHAR(20) NULL,
        is_pkp TINYINT DEFAULT 0,
        catatan TEXT NULL,
        perusahaan VARCHAR(100) NULL,
        npwp VARCHAR(50) NULL,
        tgl_lahir DATE NULL,
        komisi_penjualan DECIMAL(10,2) DEFAULT 0,
        tgl_nikah DATE NULL,
        kontak_er VARCHAR(100) NULL,
        
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    $db->exec($sql);
    echo "Table pos_contacts updated.\n";

    // Create pos_contact_prices table
    $sqlPrices = "CREATE TABLE IF NOT EXISTS pos_contact_prices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        contact_id INT NOT NULL,
        product_id INT NOT NULL,
        harga DECIMAL(15,2) DEFAULT 0,
        diskon_percent DECIMAL(5,2) DEFAULT 0,
        berlaku_dari DATE NULL,
        berlaku_sampai DATE NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (contact_id) REFERENCES pos_contacts(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES pos_products(id) ON DELETE CASCADE
    )";

    $db->exec($sqlPrices);
    echo "Table pos_contact_prices updated.\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
}
