<?php
require 'config.php';

$assets = [
    // Header Level 1
    ['code' => '1', 'name' => 'HARTA', 'parent' => null, 'level' => 1, 'class' => 'ASSET', 'sub' => 'OTHER_CURRENT_ASSET', 'postable' => 0],

    // Header Level 2
    ['code' => '1.1', 'name' => 'Aset Lancar', 'parent' => '1', 'level' => 2, 'class' => 'ASSET', 'sub' => 'OTHER_CURRENT_ASSET', 'postable' => 0],

    // Level 3 - KAS
    ['code' => '1.1.01', 'name' => 'Kas', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'CASH', 'postable' => 0],
    ['code' => '1.1.01.01', 'name' => 'Kas Umum', 'parent' => '1.1.01', 'level' => 4, 'class' => 'ASSET', 'sub' => 'CASH', 'postable' => 1],
    ['code' => '1.1.02.01', 'name' => 'Kas Payment', 'parent' => '1.1.01', 'level' => 4, 'class' => 'ASSET', 'sub' => 'CASH', 'postable' => 1],
    ['code' => '1.1.02.02', 'name' => 'Kas (Ketapang)', 'parent' => '1.1.01', 'level' => 4, 'class' => 'ASSET', 'sub' => 'CASH', 'postable' => 1],

    // Level 3 - BANK
    ['code' => '1.1.03', 'name' => 'Bank', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'BANK', 'postable' => 0],
    ['code' => '1.1.03.01', 'name' => 'Bank BPD', 'parent' => '1.1.03', 'level' => 4, 'class' => 'ASSET', 'sub' => 'BANK', 'postable' => 1],
    ['code' => '1.1.03.02', 'name' => 'Bank BPD (Ketapang)', 'parent' => '1.1.03', 'level' => 4, 'class' => 'ASSET', 'sub' => 'BANK', 'postable' => 1],
    ['code' => '1.1.04.01', 'name' => 'Bank LPD', 'parent' => '1.1.03', 'level' => 4, 'class' => 'ASSET', 'sub' => 'BANK', 'postable' => 1],

    // Level 3 - PIUTANG
    ['code' => '1.1.06', 'name' => 'Piutang', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'AR', 'postable' => 0],
    ['code' => '1.1.06.01', 'name' => 'Piutang Dagang', 'parent' => '1.1.06', 'level' => 4, 'class' => 'ASSET', 'sub' => 'AR', 'postable' => 1],
    ['code' => '1.1.07.01', 'name' => 'Piutang Payment', 'parent' => '1.1.06', 'level' => 4, 'class' => 'ASSET', 'sub' => 'AR', 'postable' => 1],
    ['code' => '1.1.08.01', 'name' => 'Pinjaman', 'parent' => '1.1.06', 'level' => 4, 'class' => 'ASSET', 'sub' => 'AR', 'postable' => 1],
    ['code' => '1.1.10.01', 'name' => 'Pinjaman Lainnya', 'parent' => '1.1.06', 'level' => 4, 'class' => 'ASSET', 'sub' => 'AR', 'postable' => 1],

    // Persediaan & Asset Lainnya
    ['code' => '1.1.11.01', 'name' => 'Persediaan Barang', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'INVENTORY', 'postable' => 1],
    ['code' => '1.1.12.01', 'name' => 'Asset Ternak (Sapi)', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'OTHER_CURRENT_ASSET', 'postable' => 1],

    // Biaya Dibayar Dimuka
    ['code' => '1.1.13', 'name' => 'Biaya Dibayar Dimuka', 'parent' => '1.1', 'level' => 3, 'class' => 'ASSET', 'sub' => 'PREPAID', 'postable' => 0],
    ['code' => '1.1.13.01', 'name' => 'Biaya Dibayar Dimuka', 'parent' => '1.1.13', 'level' => 4, 'class' => 'ASSET', 'sub' => 'PREPAID', 'postable' => 1],
    ['code' => '1.1.14.01', 'name' => 'Amortisasi Biaya Dibayar Dimuka', 'parent' => '1.1.13', 'level' => 4, 'class' => 'ASSET', 'sub' => 'PREPAID', 'postable' => 1],

    // Header Level 2 - Aktiva Tetap
    ['code' => '1.2', 'name' => 'Aktiva Tetap', 'parent' => '1', 'level' => 2, 'class' => 'ASSET', 'sub' => 'FIXED_ASSET', 'postable' => 0],
    ['code' => '1.2.01.01', 'name' => 'Aktiva Tetap/Inventaris', 'parent' => '1.2', 'level' => 3, 'class' => 'ASSET', 'sub' => 'FIXED_ASSET', 'postable' => 1],
    ['code' => '1.2.02.01', 'name' => 'Akumulasi Penyusutan Inventaris', 'parent' => '1.2', 'level' => 3, 'class' => 'ASSET', 'sub' => 'ACC_DEPRECIATION', 'postable' => 1],

    // Header Level 2 - Rupa-rupa
    ['code' => '1.3', 'name' => 'Aktiva Lain-lain', 'parent' => '1', 'level' => 2, 'class' => 'ASSET', 'sub' => 'OTHER_CURRENT_ASSET', 'postable' => 0],
    ['code' => '1.3.01.99', 'name' => 'Rupa-rupa Aktiva', 'parent' => '1.3', 'level' => 3, 'class' => 'ASSET', 'sub' => 'OTHER_CURRENT_ASSET', 'postable' => 1],
];

try {
    $conn->beginTransaction();

    // Clear existing for clean start (only if needed, but user said "input baru")
    // $conn->exec("DELETE FROM coa_accounts");

    $stmt = $conn->prepare("INSERT INTO coa_accounts (tenant_id, coa_code, coa_name, parent_coa_id, coa_level, account_class, account_subclass, normal_balance, is_postable, is_active, created_by) VALUES (1,?,?,?,?,?,?,?,?,?,1)");

    $codeToId = [];

    foreach ($assets as $a) {
        $parentId = null;
        if ($a['parent'] && isset($codeToId[$a['parent']])) {
            $parentId = $codeToId[$a['parent']];
        }

        $stmt->execute([
            $a['code'],
            $a['name'],
            $parentId,
            $a['level'],
            $a['class'],
            $a['sub'],
            'D', // Assets are Debit normal
            $a['postable'],
            1 // is_active
        ]);

        $codeToId[$a['code']] = $conn->lastInsertId();
    }

    $conn->commit();
    echo "SUCCESS: Inserted " . count($assets) . " accounts for AKTIVA.\n";
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
