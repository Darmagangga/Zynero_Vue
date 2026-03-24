<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

// ============================================================
// AUTO-CREATE TABLES
// ============================================================
$conn->exec("CREATE TABLE IF NOT EXISTS stock_movements (
    id              BIGINT AUTO_INCREMENT PRIMARY KEY,
    tgl_mutasi      DATE NOT NULL,
    jenis           ENUM('stok_awal','masuk','keluar','transfer_masuk','transfer_keluar','retur_beli','retur_jual','opname_plus','opname_minus') NOT NULL,
    ref_type        VARCHAR(30)  COMMENT 'Jenis dokumen: PO, SO, GRN, DO, OPNAME, STOK_AWAL, dll',
    ref_id          INT          COMMENT 'ID dokumen asal',
    ref_no          VARCHAR(60)  COMMENT 'Nomor dokumen asal',
    product_id      INT NOT NULL,
    satuan_id       INT          COMMENT 'Satuan yang digunakan dalam transaksi',
    gudang_id       INT,
    gudang_tujuan_id INT         COMMENT 'Hanya untuk transfer',
    qty             DECIMAL(15,4) NOT NULL DEFAULT 0,
    qty_dasar       DECIMAL(15,4) NOT NULL DEFAULT 0 COMMENT 'Qty dikonversi ke satuan dasar',
    harga_satuan    DECIMAL(15,4) DEFAULT 0,
    total_nilai     DECIMAL(15,2) DEFAULT 0,
    saldo_setelum   DECIMAL(15,4) DEFAULT 0,
    saldo_sesudah   DECIMAL(15,4) DEFAULT 0,
    no_batch        VARCHAR(100),
    tgl_expired     DATE,
    no_serial       VARCHAR(100),
    keterangan      TEXT,
    branch_id       INT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->exec("CREATE TABLE IF NOT EXISTS stock_balances (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    product_id      INT NOT NULL,
    gudang_id       INT NOT NULL,
    qty             DECIMAL(15,4) NOT NULL DEFAULT 0,
    avg_price       DECIMAL(15,4) DEFAULT 0,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_gudang (product_id, gudang_id)
)");

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// ============================================================
// GET
// ============================================================
if ($method === 'GET') {

    // Summary: saldo stok per produk per gudang
    if ($action === 'balances') {
        $gudang_id  = $_GET['gudang_id'] ?? null;
        $product_id = $_GET['product_id'] ?? null;

        $where = ['1=1'];
        $params = [];
        if ($gudang_id) {
            $where[] = 'sb.gudang_id = ?';
            $params[] = $gudang_id;
        }
        if ($product_id) {
            $where[] = 'sb.product_id = ?';
            $params[] = $product_id;
        }

        $sql = "SELECT sb.*, p.price as avg_price,
                    p.code as produk_kode, p.name as produk_nama,
                    s.skode as satuan_kode, s.snama as satuan_nama,
                    g.gkode as gudang_kode, g.gnama as gudang_nama
                FROM stock_gudang sb
                LEFT JOIN pos_products p ON sb.product_id = p.id
                LEFT JOIN satuan s       ON p.satuan = s.sid
                LEFT JOIN pos_gudang g   ON sb.gudang_id = g.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.name, g.gkode";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

        // Mutasi log
    } else {
        $product_id = $_GET['product_id'] ?? null;
        $gudang_id  = $_GET['gudang_id'] ?? null;
        $jenis      = $_GET['jenis'] ?? null;
        $date_from  = $_GET['date_from'] ?? null;
        $date_to    = $_GET['date_to'] ?? null;
        $limit      = (int)($_GET['limit'] ?? 500);

        $where  = ['1=1'];
        $params = [];

        if ($product_id) {
            $where[] = 'sm.product_id = ?';
            $params[] = $product_id;
        }
        if ($gudang_id) {
            $where[] = 'sm.gudang_id = ?';
            $params[] = $gudang_id;
        }
        if ($jenis) {
            $where[] = 'sm.jenis = ?';
            $params[] = $jenis;
        }
        if ($date_from) {
            $where[] = 'sm.tgl_mutasi >= ?';
            $params[] = $date_from;
        }
        if ($date_to) {
            $where[] = 'sm.tgl_mutasi <= ?';
            $params[] = $date_to;
        }

        $sql = "SELECT sm.*,
                    p.code as produk_kode, p.name as produk_nama,
                    sat.skode as satuan_kode,
                    g.gkode as gudang_kode, g.gnama as gudang_nama,
                    gt.gkode as gudang_tujuan_kode, gt.gnama as gudang_tujuan_nama
                FROM stock_movements sm
                LEFT JOIN pos_products p ON sm.product_id = p.id
                LEFT JOIN satuan sat     ON sm.satuan_id = sat.sid
                LEFT JOIN pos_gudang g   ON sm.gudang_id = g.id
                LEFT JOIN pos_gudang gt  ON sm.gudang_tujuan_id = gt.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY sm.tgl_mutasi DESC, sm.id DESC
                LIMIT $limit";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// ============================================================
// POST — Manual entry (stok_awal, koreksi, dll)
// ============================================================
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['product_id']) || empty($input['jenis']) || !isset($input['qty'])) {
        http_response_code(400);
        echo json_encode(['error' => 'product_id, jenis, dan qty wajib diisi']);
        exit;
    }

    $conn->beginTransaction();
    try {
        // Hitung qty_dasar (konversi satuan jika ada)
        $qtyDasar = (float)$input['qty'];
        if (!empty($input['satuan_id'])) {
            $uStmt = $conn->prepare("SELECT konversi FROM pos_product_units WHERE product_id = ? AND satuan_id = ?");
            $uStmt->execute([$input['product_id'], $input['satuan_id']]);
            $u = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($u) $qtyDasar = (float)$input['qty'] * (float)$u['konversi'];
        }

        // Saldo sebelum
        $balStmt = $conn->prepare("SELECT qty FROM stock_balances WHERE product_id = ? AND gudang_id = ?");
        $balStmt->execute([$input['product_id'], $input['gudang_id'] ?? 0]);
        $bal = $balStmt->fetch(PDO::FETCH_ASSOC);
        $saldoSebelum = $bal ? (float)$bal['qty'] : 0;

        // Hitung saldo sesudah
        $isKeluar = in_array($input['jenis'], ['keluar', 'transfer_keluar', 'retur_beli', 'opname_minus']);
        $delta    = $isKeluar ? -$qtyDasar : $qtyDasar;
        $saldoSesudah = $saldoSebelum + $delta;

        // Insert mutasi
        $stmt = $conn->prepare("INSERT INTO stock_movements
            (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id,
             qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah,
             no_batch, tgl_expired, no_serial, keterangan, branch_id, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $input['tgl_mutasi'] ?? date('Y-m-d'),
            $input['jenis'],
            $input['ref_type'] ?? null,
            $input['ref_id'] ?? null,
            $input['ref_no'] ?? null,
            $input['product_id'],
            $input['satuan_id'] ?? null,
            $input['gudang_id'] ?? null,
            $input['gudang_tujuan_id'] ?? null,
            (float)$input['qty'],
            $qtyDasar,
            $input['harga_satuan'] ?? 0,
            $input['total_nilai'] ?? ((float)$input['qty'] * (float)($input['harga_satuan'] ?? 0)),
            $saldoSebelum,
            $saldoSesudah,
            $input['no_batch'] ?? null,
            $input['tgl_expired'] ?? null,
            $input['no_serial'] ?? null,
            $input['keterangan'] ?? null,
            $input['branch_id'] ?? null,
            $input['created_by'] ?? null,
        ]);

        // Upsert stock_balances
        $conn->prepare("INSERT INTO stock_balances (product_id, gudang_id, qty)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE qty = qty + ?")->execute([
            $input['product_id'],
            $input['gudang_id'] ?? 0,
            $delta,
            $delta
        ]);

        $conn->commit();
        echo json_encode(['message' => 'Mutasi berhasil dicatat', 'saldo_sesudah' => $saldoSesudah]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
