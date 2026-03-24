<?php
// CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

ensureProductSerialSchema($conn);

// GET: FETCH PRODUCTS (with COA) OR FETCH COA (for dropdown)
if ($method === 'GET') {
    if ($action === 'coa') {
        // Broad search using confirmed columns: coa_id, coa_code, coa_name
        $sql = "SELECT coa_id as id, coa_code as code, coa_name as name FROM coa_accounts 
                WHERE UPPER(account_class) LIKE '%REVENUE%' 
                   OR UPPER(account_class) LIKE '%INCOME%'
                   OR UPPER(coa_name) LIKE '%PENDAPATAN%'
                   OR UPPER(coa_name) LIKE '%PENJUALAN%'
                   OR coa_code LIKE '4%' 
                ORDER BY coa_code";
        $stmt = $conn->query($sql);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fallback: If empty, show first 100
        if (count($results) === 0) {
            $stmt = $conn->query("SELECT coa_id as id, coa_code as code, coa_name as name FROM coa_accounts ORDER BY coa_code LIMIT 100");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode($results);
    } elseif (isset($_GET['id'])) {
        // Fetch single product with its units
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare(
            "SELECT p.*, p.code as kode, s.skode as satuan_kode, s.snama as satuan_nama
             FROM pos_products p
             LEFT JOIN satuan s ON p.satuan = s.sid
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            // Fetch product units
            $uStmt = $conn->prepare(
                "SELECT pu.*, s.skode, s.snama
                 FROM pos_product_units pu
                 LEFT JOIN satuan s ON pu.satuan_id = s.sid
                 WHERE pu.product_id = ?
                 ORDER BY pu.id"
            );
            $uStmt->execute([$id]);
            $product['units'] = $uStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode($product ?: null);
    } else {
        // Fetch All Products with COA Name/Code
        $sql = "SELECT p.*, p.code as kode, c.coa_name as revenue_account_name, c.coa_code as revenue_account_code, s.skode as satuan_kode 
                FROM pos_products p 
                LEFT JOIN coa_accounts c ON p.revenue_account_id = c.coa_id 
                LEFT JOIN satuan s ON p.satuan = s.sid
                ORDER BY p.category, p.name";
        $stmt = $conn->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'reset_ticket_counter') {
        if (empty($input['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID produk wajib diisi']);
            exit;
        }

        $rawStartNo = (int)($input['ticket_start_no'] ?? 1);
        if ($rawStartNo < 1 || $rawStartNo > 9999) {
            http_response_code(400);
            echo json_encode(['error' => 'Nomor awal ticket harus antara 0001 sampai 9999']);
            exit;
        }
        $startNo = $rawStartNo;
        $requestedBatch = isset($input['ticket_reset_batch']) ? max(1, (int)$input['ticket_reset_batch']) : null;

        try {
            $productStmt = $conn->prepare("SELECT id, COALESCE(ticket_reset_batch, 1) AS current_batch FROM pos_products WHERE id = ? AND is_serial = 1");
            $productStmt->execute([(int)$input['id']]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                http_response_code(404);
                echo json_encode(['error' => 'Produk serial tidak ditemukan']);
                exit;
            }

            $currentBatch = (int)$product['current_batch'];
            $targetBatch = $requestedBatch ?: ($currentBatch + 1);

            if ($targetBatch !== $currentBatch) {
                $batchUsedStmt = $conn->prepare("SELECT COUNT(*) FROM pos_order_item_serials WHERE product_id = ? AND reset_batch = ?");
                $batchUsedStmt->execute([(int)$input['id'], $targetBatch]);
                $batchUsedCount = (int)$batchUsedStmt->fetchColumn();

                if ($batchUsedCount > 0) {
                    http_response_code(409);
                    echo json_encode(['error' => 'Nomor batch tersebut sudah pernah dipakai. Gunakan nomor batch lain agar tidak membingungkan histori.']);
                    exit;
                }
            }

            $stmt = $conn->prepare("UPDATE pos_products SET ticket_start_no = ?, ticket_last_no = ?, ticket_reset_batch = ? WHERE id = ? AND is_serial = 1");
            $stmt->execute([$startNo, $startNo - 1, $targetBatch, (int)$input['id']]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['error' => 'Produk serial tidak ditemukan']);
                exit;
            }

            echo json_encode([
                'message' => 'Nomor awal ticket berhasil direset',
                'ticket_start_no' => $startNo,
                'ticket_last_no' => $startNo - 1,
                'ticket_reset_batch' => $targetBatch
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    if (empty($input['name']) || empty($input['price']) || empty($input['category'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Name, Category, and Price are required']);
        exit;
    }

    if (!empty($input['is_serial'])) {
        $serialStartNo = (int)($input['ticket_start_no'] ?? 1);
        if ($serialStartNo < 1 || $serialStartNo > 9999) {
            http_response_code(400);
            echo json_encode(['error' => 'Nomor awal ticket harus antara 0001 sampai 9999']);
            exit;
        }
    }

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO pos_products (code, barcode, name, merk, category, satuan, price, price_sell, diskon_beli, diskon_jual, jenis, is_batch, is_serial, is_taxable, berat, stok_minimum, lokasi_rak, revenue_account_id, persediaan_coa_id, hpp_coa_id, retur_penjualan_coa_id, diskon_jual_coa_id, retur_pembelian_coa_id, diskon_beli_coa_id, konsinyasi_coa_id, image_color, commission_coa_id, commission_type, commission_amount, ticket_prefix, ticket_start_no, ticket_last_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['kode'] ?? '',
                $input['barcode'] ?? null,
                $input['name'],
                $input['merk'] ?? null,
                $input['category'],
                isset($input['satuan']) ? (int)$input['satuan'] : null,
                $input['price'] ?? 0,
                $input['price_sell'] ?? 0,
                $input['diskon_beli'] ?? 0,
                $input['diskon_jual'] ?? 0,
                isset($input['jenis']) ? (int)$input['jenis'] : 0,
                isset($input['is_batch']) ? (int)$input['is_batch'] : 0,
                isset($input['is_serial']) ? (int)$input['is_serial'] : 0,
                isset($input['is_taxable']) ? (int)$input['is_taxable'] : 0,
                $input['berat'] ?? 0,
                isset($input['stok_minimum']) ? (int)$input['stok_minimum'] : 0,
                $input['lokasi_rak'] ?? null,
                $input['revenue_account_id'] ?? null,
                $input['persediaan_coa_id'] ?? null,
                $input['hpp_coa_id'] ?? null,
                $input['retur_penjualan_coa_id'] ?? null,
                $input['diskon_jual_coa_id'] ?? null,
                $input['retur_pembelian_coa_id'] ?? null,
                $input['diskon_beli_coa_id'] ?? null,
                $input['konsinyasi_coa_id'] ?? null,
                $input['image_color'] ?? 'slate',
                $input['commission_coa_id'] ?? null,
                $input['commission_type'] ?? 'percentage',
                $input['commission_amount'] ?? 0,
                $input['ticket_prefix'] ?? '',
                max(1, min(9999, (int)($input['ticket_start_no'] ?? 1))),
                !empty($input['ticket_last_no']) ? (int)$input['ticket_last_no'] : null
            ]);
            $productId = $conn->lastInsertId();

            // Save product units
            if (!empty($input['units']) && is_array($input['units'])) {
                saveProductUnits($conn, $productId, $input['units']);
            }

            echo json_encode(['message' => 'Product created successfully', 'id' => $productId]);
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required for update']);
                exit;
            }

            $sql = "UPDATE pos_products SET code=?, barcode=?, name=?, merk=?, category=?, satuan=?, price=?, price_sell=?, diskon_beli=?, diskon_jual=?, jenis=?, is_batch=?, is_serial=?, is_taxable=?, berat=?, stok_minimum=?, lokasi_rak=?, revenue_account_id=?, persediaan_coa_id=?, hpp_coa_id=?, retur_penjualan_coa_id=?, diskon_jual_coa_id=?, retur_pembelian_coa_id=?, diskon_beli_coa_id=?, konsinyasi_coa_id=?, image_color=?, is_active=?, commission_coa_id=?, commission_type=?, commission_amount=?, ticket_prefix=?, ticket_start_no=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['kode'] ?? '',
                $input['barcode'] ?? null,
                $input['name'],
                $input['merk'] ?? null,
                $input['category'],
                isset($input['satuan']) ? (int)$input['satuan'] : null,
                $input['price'] ?? 0,
                $input['price_sell'] ?? 0,
                $input['diskon_beli'] ?? 0,
                $input['diskon_jual'] ?? 0,
                isset($input['jenis']) ? (int)$input['jenis'] : 0,
                isset($input['is_batch']) ? (int)$input['is_batch'] : 0,
                isset($input['is_serial']) ? (int)$input['is_serial'] : 0,
                isset($input['is_taxable']) ? (int)$input['is_taxable'] : 0,
                $input['berat'] ?? 0,
                isset($input['stok_minimum']) ? (int)$input['stok_minimum'] : 0,
                $input['lokasi_rak'] ?? null,
                $input['revenue_account_id'] ?? null,
                $input['persediaan_coa_id'] ?? null,
                $input['hpp_coa_id'] ?? null,
                $input['retur_penjualan_coa_id'] ?? null,
                $input['diskon_jual_coa_id'] ?? null,
                $input['retur_pembelian_coa_id'] ?? null,
                $input['diskon_beli_coa_id'] ?? null,
                $input['konsinyasi_coa_id'] ?? null,
                $input['image_color'] ?? 'slate',
                isset($input['is_active']) ? $input['is_active'] : 1,
                $input['commission_coa_id'] ?? null,
                $input['commission_type'] ?? 'percentage',
                $input['commission_amount'] ?? 0,
                $input['ticket_prefix'] ?? '',
                max(1, min(9999, (int)($input['ticket_start_no'] ?? 1))),
                $input['id']
            ]);

            // Replace product units
            $conn->prepare("DELETE FROM pos_product_units WHERE product_id = ?")->execute([$input['id']]);
            if (!empty($input['units']) && is_array($input['units'])) {
                saveProductUnits($conn, $input['id'], $input['units']);
            }

            echo json_encode(['message' => 'Product updated successfully']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function ensureProductSerialSchema(PDO $conn): void
{
    ensureProductColumnExists($conn, 'pos_products', 'ticket_prefix', "ALTER TABLE pos_products ADD COLUMN ticket_prefix VARCHAR(30) DEFAULT ''");
    ensureProductColumnExists($conn, 'pos_products', 'ticket_start_no', "ALTER TABLE pos_products ADD COLUMN ticket_start_no INT DEFAULT 1");
    ensureProductColumnExists($conn, 'pos_products', 'ticket_last_no', "ALTER TABLE pos_products ADD COLUMN ticket_last_no INT NULL");
    ensureProductColumnExists($conn, 'pos_products', 'ticket_reset_batch', "ALTER TABLE pos_products ADD COLUMN ticket_reset_batch INT NOT NULL DEFAULT 1");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS pos_order_item_serials (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_item_id INT NOT NULL,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            serial_number VARCHAR(100) NOT NULL,
            sequence_number INT NOT NULL,
            reset_batch INT NOT NULL DEFAULT 1,
            serial_uid VARCHAR(36) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_product_batch_sequence (product_id, reset_batch, sequence_number),
            UNIQUE KEY uq_serial_uid (serial_uid),
            KEY idx_order_item (order_item_id),
            KEY idx_order (order_id)
        )
    ");
    ensureProductColumnExists($conn, 'pos_order_item_serials', 'reset_batch', "ALTER TABLE pos_order_item_serials ADD COLUMN reset_batch INT NOT NULL DEFAULT 1");
    ensureProductColumnExists($conn, 'pos_order_item_serials', 'serial_uid', "ALTER TABLE pos_order_item_serials ADD COLUMN serial_uid VARCHAR(36) NULL");
    dropProductIndexIfExists($conn, 'pos_order_item_serials', 'uq_serial_number');
    dropProductIndexIfExists($conn, 'pos_order_item_serials', 'uq_product_sequence');
    dropProductIndexIfExists($conn, 'pos_order_item_serials', 'uq_product_serial');
    ensureProductIndexExists($conn, 'pos_order_item_serials', 'uq_product_batch_sequence', "ALTER TABLE pos_order_item_serials ADD UNIQUE KEY uq_product_batch_sequence (product_id, reset_batch, sequence_number)");
    ensureProductIndexExists($conn, 'pos_order_item_serials', 'uq_serial_uid', "ALTER TABLE pos_order_item_serials ADD UNIQUE KEY uq_serial_uid (serial_uid)");
}

function ensureProductColumnExists(PDO $conn, string $tableName, string $columnName, string $alterSql): void
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
    $stmt->execute([$columnName]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec($alterSql);
    }
}

function ensureProductIndexExists(PDO $conn, string $tableName, string $indexName, string $alterSql): void
{
    $stmt = $conn->prepare("SHOW INDEX FROM `$tableName` WHERE Key_name = ?");
    $stmt->execute([$indexName]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec($alterSql);
    }
}

function dropProductIndexIfExists(PDO $conn, string $tableName, string $indexName): void
{
    $stmt = $conn->prepare("SHOW INDEX FROM `$tableName` WHERE Key_name = ?");
    $stmt->execute([$indexName]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec("ALTER TABLE `$tableName` DROP INDEX `$indexName`");
    }
}

// Helper: save product units rows
function saveProductUnits($conn, $productId, $units)
{
    $stmt = $conn->prepare(
        "INSERT INTO pos_product_units (product_id, satuan_id, konversi, barcode) VALUES (?, ?, ?, ?)"
    );
    foreach ($units as $u) {
        if (empty($u['satuan_id'])) continue;
        $stmt->execute([
            $productId,
            (int)$u['satuan_id'],
            isset($u['konversi']) ? (float)$u['konversi'] : 1,
            $u['barcode'] ?? null
        ]);
    }
}

// DELETE
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        exit;
    }

    try {
        $stmt = $conn->prepare("DELETE FROM pos_products WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Product deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Cannot delete product linked to transactions']);
    }
}
