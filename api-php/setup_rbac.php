<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Table: Roles
    $conn->exec("CREATE TABLE IF NOT EXISTS roles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(50) NOT NULL UNIQUE,
        description TEXT
    )");
    echo "Table 'roles' ready.<br>";

    // 2. Table: Permissions (List of system capabilities)
    $conn->exec("CREATE TABLE IF NOT EXISTS permissions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        perm_key VARCHAR(50) NOT NULL UNIQUE,
        label VARCHAR(100) NOT NULL,
        perm_group VARCHAR(50) NOT NULL
    )");
    echo "Table 'permissions' ready.<br>";

    // 3. Table: Role Permissions (Pivot)
    $conn->exec("CREATE TABLE IF NOT EXISTS role_permissions (
        role_id INT,
        perm_key VARCHAR(50),
        PRIMARY KEY (role_id, perm_key),
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (perm_key) REFERENCES permissions(perm_key) ON DELETE CASCADE
    )");
    echo "Table 'role_permissions' ready.<br>";

    // 4. Populate Default Permissions
    $perms = [
        // ── MAIN ──
        ['menu_dashboard',   'View Dashboard',              'Main'],

        // ── APPS ──
        ['menu_pos',         'Access Point of Sale (POS)',  'Apps'],
        ['menu_pos_history', 'Access POS Transaction History', 'Apps'],

        // ── FINANCE ──
        ['menu_journal',     'Access Adjustment Journal',   'Finance'],
        ['menu_cash',        'Access Cash Transaction',      'Finance'],
        ['menu_coa',         'Access Chart of Accounts',    'Finance'],
        ['menu_period',      'Access Close Period',         'Finance'],

        // ── REPORTS ──
        ['menu_reports',     'Access Financial Reports',    'Reports'],
        ['menu_ledger',      'Access General Ledger',       'Reports'],

        // ── DATA MASTER ──
        ['menu_products',    'Access Master Products, Kategori, Satuan, Termin, Pajak, Gudang, Kontak', 'Data Master'],
        ['menu_payments',    'Access Payment Methods',      'Data Master'],
        ['menu_branches',    'Access Branch Management',    'Data Master'],

        // ── PEMBELIAN ──
        ['menu_po',          'Access Purchase Order (PO)',  'Pembelian'],
        ['menu_penerimaan',  'Access Penerimaan Barang (GRN)', 'Pembelian'],
        ['menu_pi',          'Access Faktur Pembelian (PI)', 'Pembelian'],

        // ── PENJUALAN ──
        ['menu_so',          'Access Sales Order (SO)',     'Penjualan'],
        ['menu_do',          'Access Delivery Order (DO)',  'Penjualan'],
        ['menu_dr',          'Access Delivery Report (DR)', 'Penjualan'],
        ['menu_si',          'Access Sales Invoice (SI)',   'Penjualan'],

        // ── INVENTORY ──
        ['menu_mutasi',      'Access Mutasi Stok / Saldo Stok', 'Inventory'],

        // ── SYSTEM ──
        ['menu_users',       'Access User Management',      'System'],
        ['menu_roles',       'Access Role & Permission Management', 'System'],
        ['menu_settings',    'Access System Settings',      'System'],

        // ── ACTIONS ──
        ['action_approve',          'Approve / Post Transactions',           'Actions'],
        ['action_edit_posted',      'Edit Posted Transactions (Override)',    'Actions'],
        ['action_delete_posted',    'Delete Posted Transactions',            'Actions'],
        ['action_export',           'Export Data (PDF / Excel)',              'Actions'],
    ];

    $stmt = $conn->prepare("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES (?, ?, ?)");
    foreach ($perms as $p) {
        $stmt->execute($p);
    }
    echo "Default permissions populated.<br>";

    // 5. Populate Default Roles
    $roles = ['Admin', 'Manager', 'Staff'];
    $stmtRole = $conn->prepare("INSERT IGNORE INTO roles (name) VALUES (?)");
    foreach ($roles as $r) {
        $stmtRole->execute([$r]);
    }
    echo "Default roles populated.<br>";

    // 6. Assign Default Permissions
    // Admin: All
    $adminId = $conn->query("SELECT id FROM roles WHERE name='Admin'")->fetchColumn();
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) SELECT $adminId, perm_key FROM permissions");

    // Manager: All Menu except Users/Settings/Roles, can Approve
    $managerId = $conn->query("SELECT id FROM roles WHERE name='Manager'")->fetchColumn();
    $managerPerms = ['menu_dashboard', 'menu_journal', 'menu_cash', 'menu_reports', 'menu_ledger', 'menu_coa', 'action_approve'];
    foreach ($managerPerms as $mp) {
        $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES ($managerId, '$mp')");
    }

    // Staff: Input only, No Approve
    $staffId = $conn->query("SELECT id FROM roles WHERE name='Staff'")->fetchColumn();
    $staffPerms = ['menu_dashboard', 'menu_journal', 'menu_cash', 'menu_reports', 'menu_ledger'];
    foreach ($staffPerms as $sp) {
        $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES ($staffId, '$sp')");
    }

    echo "Role permissions assigned.<br>";

    // 7. Update Users Table to link to Roles
    // We need to add role_id column if not exists
    $cols = $conn->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('role_id', $cols)) {
        $conn->exec("ALTER TABLE users ADD COLUMN role_id INT DEFAULT NULL");
        $conn->exec("ALTER TABLE users ADD CONSTRAINT fk_user_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL");
        echo "Column 'role_id' added to users.<br>";

        // Migrate existing string roles to IDs
        $conn->exec("UPDATE users SET role_id = $adminId WHERE role = 'admin'");
        $conn->exec("UPDATE users SET role_id = $managerId WHERE role = 'manager'");
        $conn->exec("UPDATE users SET role_id = $staffId WHERE role = 'staff'");
        echo "Migrated existing user roles.<br>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
