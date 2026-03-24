<?php
require 'config.php';

$pasiva = [
    // --- 2. HUTANG (Liabilities) ---
    ['code' => '2', 'name' => 'HUTANG', 'parent' => null, 'level' => 1, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 0],

    // Header Level 2
    ['code' => '2.1', 'name' => 'Hutang Lancar', 'parent' => '2', 'level' => 2, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 0],

    // Details
    ['code' => '2.1.01.01', 'name' => 'Simpanan', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 1],
    ['code' => '2.1.02.01', 'name' => 'Utang jasa Wisata', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 1],
    ['code' => '2.1.03.01', 'name' => 'Utang Dagang', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'AP', 'postable' => 1],
    ['code' => '2.1.04.01', 'name' => 'Utang pada Pihak II', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 1],
    ['code' => '2.1.05.01', 'name' => 'Utang PAD', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 1],
    ['code' => '2.1.99.01', 'name' => 'Utang Lainnya', 'parent' => '2.1', 'level' => 3, 'class' => 'LIABILITY', 'sub' => 'OTHER_CURRENT_LIABILITY', 'postable' => 1],

    // --- 3. MODAL (Equity) ---
    ['code' => '3', 'name' => 'MODAL', 'parent' => null, 'level' => 1, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 0],

    // Header Level 2 - Modal Disetor
    ['code' => '3.1', 'name' => 'Modal Disetor', 'parent' => '3', 'level' => 2, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 0],

    // Details Modal
    ['code' => '3.1.01.01', 'name' => 'Penyertaan Modal Desa', 'parent' => '3.1', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 1],
    ['code' => '3.1.01.02', 'name' => 'Penyertaan Modal Desa (Ketapang)', 'parent' => '3.1', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 1],
    ['code' => '3.1.02.01', 'name' => 'Penyertaan Modal Masyarakat', 'parent' => '3.1', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 1],
    ['code' => '3.1.03.01', 'name' => 'Bantuan Pihak III', 'parent' => '3.1', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'CAPITAL', 'postable' => 1],

    // Header Level 2 - Laba/Rugi
    ['code' => '3.2', 'name' => 'Laba / Rugi', 'parent' => '3', 'level' => 2, 'class' => 'EQUITY', 'sub' => 'RETAINED_EARNINGS', 'postable' => 0],

    // Details Laba/Rugi
    ['code' => '3.2.01.01', 'name' => 'Laba/ Rugi ditahan', 'parent' => '3.2', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'RETAINED_EARNINGS', 'postable' => 1],
    ['code' => '3.2.01.02', 'name' => 'Laba/ Rugi ditahan (Ketapang)', 'parent' => '3.2', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'RETAINED_EARNINGS', 'postable' => 1],
    ['code' => '3.2.02.01', 'name' => 'Laba Tahun Berjalan', 'parent' => '3.2', 'level' => 3, 'class' => 'EQUITY', 'sub' => 'RETAINED_EARNINGS', 'postable' => 1],
];

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("INSERT INTO coa_accounts (tenant_id, coa_code, coa_name, parent_coa_id, coa_level, account_class, account_subclass, normal_balance, is_postable, is_active, created_by) VALUES (1,?,?,?,?,?,?,?,?,?,1)");

    // Map code to existing coa_id and new coa_id
    $codeToId = [];

    // Load existing mapping if any
    $existing = $conn->query("SELECT coa_id, coa_code FROM coa_accounts")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($existing as $ex) $codeToId[$ex['coa_code']] = $ex['coa_id'];

    foreach ($pasiva as $p) {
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
            'K', // Pasiva (Liab/Equity) are Credit normal
            $p['postable'],
            1 // is_active
        ]);

        $codeToId[$p['code']] = $conn->lastInsertId();
    }

    $conn->commit();
    echo "SUCCESS: Inserted " . count($pasiva) . " accounts for PASIVA.\n";
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
