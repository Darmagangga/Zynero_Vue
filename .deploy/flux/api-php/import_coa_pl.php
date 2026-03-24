<?php
require 'config.php';

$pl_accounts = [
    // --- 4. PENDAPATAN (Revenue) ---
    ['code' => '4', 'name' => 'PENDAPATAN', 'parent' => null, 'level' => 1, 'class' => 'REVENUE', 'sub' => 'SALES', 'postable' => 0, 'balance' => 'K'],

    // 4.1 Pendapatan Operasional
    ['code' => '4.1', 'name' => 'Pendapatan Operasional', 'parent' => '4', 'level' => 2, 'class' => 'REVENUE', 'sub' => 'SALES', 'postable' => 0, 'balance' => 'K'],
    ['code' => '4.1.01.01', 'name' => 'Penjualan', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SALES', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.01.02', 'name' => 'Penjualan Ternak', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SALES', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.02.01', 'name' => 'Pendapatan Tiket Masuk', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.03.01', 'name' => 'Pendapatan Parkir', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.04.01', 'name' => 'Pendapatan Sewa', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.05.01', 'name' => 'Pendapatan Iuran Sampah', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.06.01', 'name' => 'Pendapatan Kontribusi Dagang', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.1.07.01', 'name' => 'Pendapatan Jasa Pembayaran', 'parent' => '4.1', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'SERVICE_REVENUE', 'postable' => 1, 'balance' => 'K'],

    // 4.2 Pendapatan Non Operasional
    ['code' => '4.2', 'name' => 'Pendapatan Non Operasional', 'parent' => '4', 'level' => 2, 'class' => 'REVENUE', 'sub' => 'OTHER_REVENUE', 'postable' => 0, 'balance' => 'K'],
    ['code' => '4.2.01.01', 'name' => 'Bunga Bank BPD', 'parent' => '4.2', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'OTHER_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.2.01.02', 'name' => 'Bunga Bank BPD (Ketapang)', 'parent' => '4.2', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'OTHER_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.2.02.01', 'name' => 'Bunga Bank LPD', 'parent' => '4.2', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'OTHER_REVENUE', 'postable' => 1, 'balance' => 'K'],
    ['code' => '4.2.04.99', 'name' => 'Pendapatan Lain-lain', 'parent' => '4.2', 'level' => 3, 'class' => 'REVENUE', 'sub' => 'OTHER_REVENUE', 'postable' => 1, 'balance' => 'K'],

    // --- 5. BIAYA (Expense) ---
    ['code' => '5', 'name' => 'BIAYA', 'parent' => null, 'level' => 1, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 0, 'balance' => 'D'],

    // 5.1 HPP
    ['code' => '5.1', 'name' => 'Harga Pokok Penjualan', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'COGS', 'postable' => 0, 'balance' => 'D'],
    ['code' => '5.1.01.01', 'name' => 'Harga Pokok Penjualan', 'parent' => '5.1', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'COGS', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.1.01.02', 'name' => 'Harga Pokok Penjualan (Ternak)', 'parent' => '5.1', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'COGS', 'postable' => 1, 'balance' => 'D'],

    // 5.3 Biaya Operasional
    ['code' => '5.3', 'name' => 'Biaya Operasional', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 0, 'balance' => 'D'],
    ['code' => '5.3.01.01', 'name' => 'Honor /Insentif Direktur', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.02.01', 'name' => 'Honor /Insentif Penasehat', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.03.01', 'name' => 'Honor /Insentif Pengawas', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.04.01', 'name' => 'Honor dan insentif Pegawai', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.05.01', 'name' => 'Tunjangan Pengelola dan Karyawan', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.06.01', 'name' => 'Administrasi dan Umum', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.07.01', 'name' => 'Biaya Perlengkapan', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.08.01', 'name' => 'Transport', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.09.01', 'name' => 'Biaya Sewa Tempat Usaha', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.10.01', 'name' => 'Biaya Telepon', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.11.01', 'name' => 'Biaya Listrik', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.12.01', 'name' => 'Biaya PDAM (Air)', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.13.01', 'name' => 'Penyusutan Inventaris', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'ACC_DEPRECIATION', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.14.01', 'name' => 'Biaya Perbaikan', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.15.01', 'name' => 'Biaya Pemeliharaan', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.16.01', 'name' => 'Biaya Promosi/ Pemasaran', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.17.01', 'name' => 'Biaya Pertemuan/ Rapat', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.18.01', 'name' => 'Biaya Pelatihan', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.3.19.99', 'name' => 'Biaya Operasional Lainnya', 'parent' => '5.3', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OPERATING_EXPENSE', 'postable' => 1, 'balance' => 'D'],

    // 5.4 Biaya Lainnya
    ['code' => '5.4.01.01', 'name' => 'Biaya Penghapusan Piutang', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.4.02.01', 'name' => 'Biaya Kerugian Barang', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.4.03.01', 'name' => 'Biaya Kerugian Ternak', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 1, 'balance' => 'D'],

    // 5.5 Biaya Non Operasional
    ['code' => '5.5', 'name' => 'Biaya Non Operasional', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 0, 'balance' => 'D'],
    ['code' => '5.5.01.01', 'name' => 'Pajak Bunga Bank BPD', 'parent' => '5.5', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'TAX_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.5.02.01', 'name' => 'Administrasi Bank BPD', 'parent' => '5.5', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.5.03.01', 'name' => 'Pajak Bunga Bank BPD (Ketapang)', 'parent' => '5.5', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'TAX_EXPENSE', 'postable' => 1, 'balance' => 'D'],
    ['code' => '5.5.04.01', 'name' => 'Administrasi Bank BPD (Ketapang)', 'parent' => '5.5', 'level' => 3, 'class' => 'EXPENSE', 'sub' => 'OTHER_EXPENSE', 'postable' => 1, 'balance' => 'D'],

    // 5.6 Pajak
    ['code' => '5.6.01.02', 'name' => 'Biaya Pajak PPh', 'parent' => '5', 'level' => 2, 'class' => 'EXPENSE', 'sub' => 'TAX_EXPENSE', 'postable' => 1, 'balance' => 'D'],
];

try {
    $conn->beginTransaction();
    $stmt = $conn->prepare("INSERT INTO coa_accounts (tenant_id, coa_code, coa_name, parent_coa_id, coa_level, account_class, account_subclass, normal_balance, is_postable, is_active, created_by) VALUES (1,?,?,?,?,?,?,?,?,?,1)");

    $codeToId = [];
    $existing = $conn->query("SELECT coa_id, coa_code FROM coa_accounts")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($existing as $ex) $codeToId[$ex['coa_code']] = $ex['coa_id'];

    foreach ($pl_accounts as $p) {
        $parentId = null;
        if ($p['parent'] && isset($codeToId[$p['parent']])) {
            $parentId = $codeToId[$p['parent']];
        }

        $stmt->execute([
            $p['code'],
            $p['name'],
            $parentId,
            $p['level'],
            $p['class'],
            $p['sub'],
            $p['balance'],
            $p['postable'],
            1
        ]);
        $codeToId[$p['code']] = $conn->lastInsertId();
    }

    $conn->commit();
    echo "SUCCESS: Inserted " . count($pl_accounts) . " accounts for LABA RUGI.\n";
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
