<?php
require_once 'config.php';

// Set HTML output mode
header('Content-Type: text/html; charset=UTF-8');

$results = [];
$errors  = [];

function run($conn, string $sql, string $label, array $params = []): string
{
    try {
        if ($params) {
            $s = $conn->prepare($sql);
            $s->execute($params);
            $affected = $s->rowCount();
        } else {
            $affected = $conn->exec($sql);
        }
        return "<span style='color:#16a34a'>✅ $label</span> — $affected row(s) affected";
    } catch (PDOException $e) {
        return "<span style='color:#dc2626'>❌ $label</span> — " . htmlspecialchars($e->getMessage());
    }
}

// ────────────────────────────────────────────────
// 1. INSERT semua permission baru (IGNORE jika sudah ada)
// ────────────────────────────────────────────────

$perms = [
    // Main
    ['menu_dashboard',      'View Dashboard',                                               'Main'],
    // Apps
    ['menu_pos',            'Access Point of Sale (POS)',                                   'Apps'],
    ['menu_pos_history',    'Access POS Transaction History',                               'Apps'],
    // Finance
    ['menu_journal',        'Access Adjustment Journal',                                         'Finance'],
    ['menu_cash',           'Access Cash Transaction',                                      'Finance'],
    ['menu_coa',            'Access Chart of Accounts',                                     'Finance'],
    ['menu_period',         'Access Close Period',                                          'Finance'],
    // Reports
    ['menu_reports',        'Access Financial Reports',                                     'Reports'],
    ['menu_ledger',         'Access General Ledger',                                        'Reports'],
    // Data Master
    ['menu_products',       'Access Master Products, Kategori, Satuan, Termin, Pajak, Gudang, Kontak', 'Data Master'],
    ['menu_payments',       'Access Payment Methods',                                       'Data Master'],
    ['menu_branches',       'Access Branch Management',                                     'Data Master'],
    // Pembelian
    ['menu_po',             'Access Purchase Order (PO)',                                   'Pembelian'],
    ['menu_penerimaan',     'Access Penerimaan Barang (GRN)',                               'Pembelian'],
    ['menu_pi',             'Access Faktur Pembelian (PI)',                                 'Pembelian'],
    // Penjualan
    ['menu_so',             'Access Sales Order (SO)',                                      'Penjualan'],
    ['menu_do',             'Access Delivery Order (DO)',                                   'Penjualan'],
    ['menu_dr',             'Access Delivery Report (DR)',                                  'Penjualan'],
    ['menu_si',             'Access Sales Invoice (SI)',                                    'Penjualan'],
    // Inventory
    ['menu_mutasi',         'Access Mutasi Stok / Saldo Stok',                             'Inventory'],
    // System
    ['menu_users',          'Access User Management',                                       'System'],
    ['menu_roles',          'Access Role & Permission Management',                          'System'],
    ['menu_settings',       'Access System Settings',                                       'System'],
    // Actions
    ['action_approve',      'Approve / Post Transactions',                                  'Actions'],
    ['action_edit_posted',  'Edit Posted Transactions (Override)',                          'Actions'],
    ['action_delete_posted', 'Delete Posted Transactions',                                   'Actions'],
    ['action_export',       'Export Data (PDF / Excel)',                                    'Actions'],
];

$stmt = $conn->prepare("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES (?, ?, ?)");
$inserted = 0;
foreach ($perms as $p) {
    try {
        $stmt->execute($p);
        $inserted += $stmt->rowCount();
    } catch (PDOException $e) {
        $errors[] = htmlspecialchars($p[0] . ': ' . $e->getMessage());
    }
}
$results[] = "<span style='color:#16a34a'>✅ INSERT permissions</span> — $inserted baru ditambahkan";

// ────────────────────────────────────────────────
// 2. UPDATE perm_group yang lama (dari 'Menu'/'Action' → grup baru)
// ────────────────────────────────────────────────
$updates = [
    ['Main',    "perm_key = 'menu_dashboard'"],
    ['Finance', "perm_key IN ('menu_journal','menu_cash','menu_coa')"],
    ['Reports', "perm_key IN ('menu_reports','menu_ledger')"],
    ['System',  "perm_key IN ('menu_users','menu_roles','menu_settings')"],
    ['Actions', "perm_key IN ('action_approve','action_edit_posted')"],
];
$updTotal = 0;
foreach ($updates as [$group, $where]) {
    try {
        $n = $conn->exec("UPDATE permissions SET perm_group = '$group' WHERE ($where) AND perm_group IN ('Menu','Action')");
        $updTotal += $n;
    } catch (PDOException $e) {
        $errors[] = htmlspecialchars("UPDATE $group: " . $e->getMessage());
    }
}
$results[] = "<span style='color:#16a34a'>✅ UPDATE perm_group lama</span> — $updTotal row(s) diperbarui";

// ────────────────────────────────────────────────
// 3. Cari Admin role (id=1 atau name='Admin') lalu assign SEMUA permission
// ────────────────────────────────────────────────
try {
    $adminRow = $conn->query("SELECT id FROM roles WHERE name='Admin' OR id=1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($adminRow) {
        $adminId = $adminRow['id'];
        $n = $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) SELECT $adminId, perm_key FROM permissions");
        $results[] = "<span style='color:#16a34a'>✅ Admin (id=$adminId) diberi SEMUA permission</span> — $n baru ditambahkan";
    } else {
        $results[] = "<span style='color:#f59e0b'>⚠️ Role Admin tidak ditemukan, skip assign</span>";
    }
} catch (PDOException $e) {
    $errors[] = htmlspecialchars("Admin assign: " . $e->getMessage());
}

// ────────────────────────────────────────────────
// 4. Cek total permissions sekarang
// ────────────────────────────────────────────────
$totalPerms = $conn->query("SELECT COUNT(*) FROM permissions")->fetchColumn();
$totalGroups = $conn->query("SELECT COUNT(DISTINCT perm_group) FROM permissions")->fetchColumn();
$allPermsRows = $conn->query("SELECT perm_group, perm_key, label FROM permissions ORDER BY perm_group, perm_key")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Sync Permissions — Zynero</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            margin: 0;
            padding: 24px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        h1 {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.875rem;
            margin-bottom: 24px;
        }

        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card h2 {
            font-size: 1rem;
            font-weight: 700;
            margin: 0 0 12px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 8px;
        }

        .log-item {
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 6px;
            background: #f8fafc;
        }

        .error-item {
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 6px;
            background: #fef2f2;
            color: #dc2626;
        }

        .stats {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .stat {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 20px;
            flex: 1;
            min-width: 140px;
        }

        .stat .num {
            font-size: 2rem;
            font-weight: 800;
            color: #6366f1;
        }

        .stat .lbl {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }

        th {
            background: #f1f5f9;
            padding: 8px 12px;
            text-align: left;
            font-weight: 700;
            color: #475569;
        }

        td {
            padding: 7px 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        tr:hover td {
            background: #fafafa;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .g-Main {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .g-Apps {
            background: #ede9fe;
            color: #7c3aed;
        }

        .g-Finance {
            background: #d1fae5;
            color: #065f46;
        }

        .g-Reports {
            background: #e0f2fe;
            color: #0369a1;
        }

        .g-Data\.Master {
            background: #ffedd5;
            color: #c2410c;
        }

        .g-Pembelian {
            background: #fef3c7;
            color: #92400e;
        }

        .g-Penjualan {
            background: #fce7f3;
            color: #9d174d;
        }

        .g-Inventory {
            background: #ccfbf1;
            color: #0f766e;
        }

        .g-System {
            background: #f1f5f9;
            color: #475569;
        }

        .g-Actions {
            background: #fee2e2;
            color: #991b1b;
        }

        .success-banner {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            margin-top: 16px;
            padding: 10px 20px;
            background: #6366f1;
            color: #fff;
            border-radius: 8px;
            font-weight: 700;
            text-decoration: none;
            font-size: 0.875rem;
        }

        .btn:hover {
            background: #4f46e5;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>🔐 Sync Permissions — Zynero</h1>
        <p class="subtitle">Script untuk menambahkan semua permission yang belum ada ke database.</p>

        <!-- Stats -->
        <div class="stats">
            <div class="stat">
                <div class="num"><?= $totalPerms ?></div>
                <div class="lbl">Total Permissions</div>
            </div>
            <div class="stat">
                <div class="num"><?= $totalGroups ?></div>
                <div class="lbl">Grup</div>
            </div>
            <div class="stat">
                <div class="num"><?= $inserted ?></div>
                <div class="lbl">Baru Ditambahkan</div>
            </div>
            <div class="stat">
                <div class="num"><?= count($errors) ?></div>
                <div class="lbl">Error</div>
            </div>
        </div>

        <!-- Results -->
        <div class="card">
            <h2>📋 Hasil Eksekusi</h2>
            <?php foreach ($results as $r): ?>
                <div class="log-item"><?= $r ?></div>
            <?php endforeach; ?>
            <?php foreach ($errors as $e): ?>
                <div class="error-item">❌ <?= $e ?></div>
            <?php endforeach; ?>

            <?php if (empty($errors)): ?>
                <div style="margin-top:12px; padding:12px 16px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; color:#166534; font-weight:600; font-size:0.875rem;">
                    🎉 Semua permission berhasil disinkronisasi! Halaman Roles siap digunakan.
                </div>
            <?php endif; ?>
        </div>

        <!-- Permission Table -->
        <div class="card">
            <h2>📦 Semua Permission di Database (<?= $totalPerms ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th width="160">Grup</th>
                        <th width="220">Permission Key</th>
                        <th>Label / Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allPermsRows as $row):
                        $groupClass = 'g-' . str_replace(' ', '.', $row['perm_group']);
                    ?>
                        <tr>
                            <td><span class="badge <?= htmlspecialchars($groupClass) ?>"><?= htmlspecialchars($row['perm_group']) ?></span></td>
                            <td style="font-family:monospace; font-size:0.78rem; color:#6366f1"><?= htmlspecialchars($row['perm_key']) ?></td>
                            <td style="color:#475569"><?= htmlspecialchars($row['label']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <a href="/Zynero_Vue/#/settings/roles" class="btn">→ Buka Halaman Roles</a>
        <p style="margin-top:16px; font-size:0.75rem; color:#94a3b8;">
            ⚠️ Setelah berhasil, hapus file ini: <code>api-php/sync_permissions.php</code>
        </p>
    </div>
</body>

</html>