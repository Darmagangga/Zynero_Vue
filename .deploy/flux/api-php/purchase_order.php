<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

// ── AUTO-CREATE TABLES ──────────────────────────────────────────────────────
$conn->exec("CREATE TABLE IF NOT EXISTS purchase_orders (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    nomor_po            VARCHAR(50) NOT NULL UNIQUE,
    tgl_po              DATE NOT NULL,
    tgl_kirim           DATE,
    supplier_id         INT,
    uraian              VARCHAR(255),
    branch_id           INT COMMENT 'Lokasi / Cabang',
    uang                VARCHAR(10) DEFAULT 'IDR',
    kurs                DECIMAL(15,4) DEFAULT 1,
    status              ENUM('draft','need_approve','approved','partial','done','void') DEFAULT 'need_approve',
    termasuk_pajak      TINYINT(1) DEFAULT 0,
    diskon_persen       DECIMAL(10,4) DEFAULT 0,
    diskon_nominal      DECIMAL(15,2) DEFAULT 0,
    biaya_lain_persen   DECIMAL(10,4) DEFAULT 0,
    biaya_lain_nominal  DECIMAL(15,2) DEFAULT 0,
    pajak_id            INT,
    subtotal            DECIMAL(15,2) DEFAULT 0,
    total_diskon        DECIMAL(15,2) DEFAULT 0,
    total_biaya_lain    DECIMAL(15,2) DEFAULT 0,
    total_pajak         DECIMAL(15,2) DEFAULT 0,
    total_transaksi     DECIMAL(15,2) DEFAULT 0,
    gudang_id           INT,
    kontak_person       VARCHAR(100),
    no_ref              VARCHAR(100),
    tgl_no_ref          DATE,
    termin_id           INT,
    tgl_jatuh_tempo     DATE,
    catatan             TEXT,
    alamat_supplier     TEXT,
    alamat_kirim        TEXT,
    approved_by         INT,
    approved_at         DATETIME,
    void_by             INT,
    void_at             DATETIME,
    void_reason         VARCHAR(255),
    created_by          INT,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$conn->exec("CREATE TABLE IF NOT EXISTS purchase_order_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    po_id           INT NOT NULL,
    product_id      INT NOT NULL,
    satuan_id       INT,
    konversi        DECIMAL(15,4) DEFAULT 1,
    tgl_kirim       DATE,
    qty             DECIMAL(15,4) DEFAULT 0,
    qty_dasar       DECIMAL(15,4) DEFAULT 0,
    qty_diterima    DECIMAL(15,4) DEFAULT 0,
    harga_satuan    DECIMAL(15,4) DEFAULT 0,
    diskon_persen   DECIMAL(10,4) DEFAULT 0,
    diskon_nominal  DECIMAL(15,4) DEFAULT 0,
    subtotal        DECIMAL(15,2) DEFAULT 0,
    pajak_id        INT,
    pajak_persen    DECIMAL(10,4) DEFAULT 0,
    jml_pajak       DECIMAL(15,2) DEFAULT 0,
    total           DECIMAL(15,2) DEFAULT 0,
    no_ref_pr       VARCHAR(50),
    catatan         VARCHAR(255),
    cost_center     VARCHAR(100),
    proyek          VARCHAR(100),
    urutan          INT DEFAULT 0
)");

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// ── GET ─────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // AUTONUMBER generation
    if ($action === 'autonumber') {
        $branchId = $_GET['branch_id'] ?? null;
        $branchKode = 'HO';
        if ($branchId) {
            $r = $conn->prepare("SELECT code FROM branches WHERE id = ? LIMIT 1");
            $r->execute([$branchId]);
            $b = $r->fetch(PDO::FETCH_ASSOC);
            if ($b) $branchKode = strtoupper($b['code']);
        }
        $yy = date('y');
        $mm = date('m');
        $prefix = "PO.{$branchKode}.{$yy}.{$mm}.";
        $stmt = $conn->prepare("SELECT nomor_po FROM purchase_orders WHERE nomor_po LIKE ? ORDER BY nomor_po DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = 1;
        if ($last) {
            $parts = explode('.', $last);
            $seq = (int)end($parts) + 1;
        }
        echo json_encode(['nomor_po' => $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT)]);
        exit;
    }

    // Single PO with items
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("
            SELECT po.*,
                c.kode as supplier_kode, c.nama as supplier_nama,
                c.bill_alamat as supplier_alamat,
                g.gkode as gudang_kode, g.gnama as gudang_nama,
                t.kode as termin_kode, t.nama as termin_nama,
                p.kode as pajak_kode, p.nama as pajak_nama, p.nilai as pajak_nilai
            FROM purchase_orders po
            LEFT JOIN pos_contacts c ON po.supplier_id = c.id
            LEFT JOIN pos_gudang g   ON po.gudang_id = g.id
            LEFT JOIN termin t       ON po.termin_id = t.id
            LEFT JOIN pajak p        ON po.pajak_id = p.id
            WHERE po.id = ?
        ");
        $stmt->execute([$id]);
        $po = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($po) {
            $iStmt = $conn->prepare("
                SELECT poi.*,
                    pr.code as produk_kode, pr.name as produk_nama,
                    s.skode as satuan_kode, s.snama as satuan_nama,
                    px.kode as pajak_kode, px.nama as pajak_nama, px.nilai as pajak_nilai
                FROM purchase_order_items poi
                LEFT JOIN pos_products pr ON poi.product_id = pr.id
                LEFT JOIN satuan s        ON poi.satuan_id = s.sid
                LEFT JOIN pajak px        ON poi.pajak_id = px.id
                WHERE poi.po_id = ?
                ORDER BY poi.urutan, poi.id
            ");
            $iStmt->execute([$id]);
            $po['items'] = $iStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode($po ?: null);
        exit;
    }

    // List POs
    $status     = $_GET['status'] ?? null;
    $supplierId = $_GET['supplier_id'] ?? null;
    $dateFrom   = $_GET['date_from'] ?? null;
    $dateTo     = $_GET['date_to'] ?? null;
    $search     = $_GET['search'] ?? null;

    $where  = ['1=1'];
    $params = [];
    if ($status) {
        $where[] = 'po.status = ?';
        $params[] = $status;
    }
    if ($supplierId) {
        $where[] = 'po.supplier_id = ?';
        $params[] = $supplierId;
    }
    if ($dateFrom) {
        $where[] = 'po.tgl_po >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo) {
        $where[] = 'po.tgl_po <= ?';
        $params[] = $dateTo;
    }
    if ($search) {
        $where[] = '(po.nomor_po LIKE ? OR c.nama LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql = "SELECT po.id, po.nomor_po, po.tgl_po, po.tgl_kirim, po.status,
                po.subtotal, po.total_diskon, po.total_pajak, po.total_transaksi,
                po.termasuk_pajak, po.uraian,
                c.kode as supplier_kode, c.nama as supplier_nama,
                g.gnama as gudang_nama,
                po.created_at
            FROM purchase_orders po
            LEFT JOIN pos_contacts c ON po.supplier_id = c.id
            LEFT JOIN pos_gudang g   ON po.gudang_id = g.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY po.tgl_po DESC, po.id DESC
            LIMIT 500";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// ── POST ─────────────────────────────────────────────────────────────────────
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'void') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }
        $stmt = $conn->prepare("UPDATE purchase_orders SET status='void', void_by=?, void_at=NOW(), void_reason=? WHERE id=? AND status NOT IN ('done','void')");
        $stmt->execute([$input['void_by'] ?? null, $input['alasan'] ?? null, $id]);
        echo json_encode(['message' => 'PO berhasil di-void']);
        exit;
    }

    if ($action === 'approve') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }
        $stmt = $conn->prepare("UPDATE purchase_orders SET status='approved', approved_by=?, approved_at=NOW() WHERE id=? AND status='need_approve'");
        $stmt->execute([$input['approved_by'] ?? null, $id]);
        echo json_encode(['message' => 'PO berhasil diapprove']);
        exit;
    }

    // CREATE / UPDATE
    // nomor_po boleh kosong jika auto_nomor=true (akan di-generate server-side)
    if (empty($input['supplier_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Supplier wajib dipilih']);
        exit;
    }
    if (empty($input['nomor_po']) && empty($input['auto_nomor'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Nomor PO wajib diisi (atau aktifkan auto-nomor)']);
        exit;
    }

    $conn->beginTransaction();
    try {
        $fields = [
            'nomor_po',
            'tgl_po',
            'tgl_kirim',
            'supplier_id',
            'uraian',
            'branch_id',
            'uang',
            'kurs',
            'status',
            'termasuk_pajak',
            'diskon_persen',
            'diskon_nominal',
            'biaya_lain_persen',
            'biaya_lain_nominal',
            'pajak_id',
            'subtotal',
            'total_diskon',
            'total_biaya_lain',
            'total_pajak',
            'total_transaksi',
            'gudang_id',
            'kontak_person',
            'no_ref',
            'tgl_no_ref',
            'termin_id',
            'tgl_jatuh_tempo',
            'catatan',
            'alamat_supplier',
            'alamat_kirim',
            'created_by'
        ];

        $dateNullable = ['tgl_kirim', 'tgl_no_ref', 'tgl_jatuh_tempo'];
        foreach ($dateNullable as $f) {
            if (isset($input[$f]) && trim($input[$f]) === '') $input[$f] = null;
        }

        if ($action === 'create') {
            // ── Generate nomor_po di dalam transaksi (atomic via UNIQUE constraint) ──
            if (empty($input['nomor_po']) || !empty($input['auto_nomor'])) {
                $branchKode = 'HO';
                $branchId   = $input['branch_id'] ?? null;
                if ($branchId) {
                    $r = $conn->prepare("SELECT branch_code FROM branches WHERE branch_id = ? LIMIT 1");
                    $r->execute([(int)$branchId]);
                    $b = $r->fetch(PDO::FETCH_ASSOC);
                    $r->closeCursor();   // ← tutup cursor sebelum query berikutnya
                    if ($b && !empty($b['branch_code'])) $branchKode = strtoupper($b['branch_code']);
                }
                $yy     = date('y');
                $mm     = date('m');
                $prefix = "PO.{$branchKode}.{$yy}.{$mm}.";

                // Cari nomor terakhir (tanpa FOR UPDATE — UNIQUE constraint jadi safety net)
                $lk = $conn->prepare("SELECT nomor_po FROM purchase_orders WHERE nomor_po LIKE ? ORDER BY id DESC LIMIT 1");
                $lk->execute([$prefix . '%']);
                $last = $lk->fetchColumn();
                $lk->closeCursor();   // ← tutup cursor
                $seq = 1;
                if ($last) {
                    $parts = explode('.', $last);
                    $seq   = (int)end($parts) + 1;
                }
                $input['nomor_po'] = $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
            }

            // Check duplicate — jika duplicate, UNIQUE constraint juga akan catch
            $chk = $conn->prepare("SELECT id FROM purchase_orders WHERE nomor_po = ? LIMIT 1");
            $chk->execute([$input['nomor_po']]);
            $dup = $chk->fetchColumn();
            $chk->closeCursor();
            if ($dup) {
                $conn->rollBack();
                http_response_code(409);
                echo json_encode(['error' => 'Nomor PO sudah digunakan, silakan coba lagi']);
                exit;
            }

            $ph = rtrim(str_repeat('?,', count($fields)), ',');
            $stmt = $conn->prepare("INSERT INTO purchase_orders (" . implode(',', $fields) . ") VALUES ($ph)");
            $vals = array_values(array_map(function ($f) use ($input) {
                return $input[$f] ?? null;
            }, $fields));
            $stmt->execute($vals);
            $poId = $conn->lastInsertId();
        } else {
            $poId = $input['id'] ?? null;
            if (!$poId) {
                $conn->rollBack();
                http_response_code(400);
                echo json_encode(['error' => 'ID wajib']);
                exit;
            }
            // array_values() → pastikan sequential keys setelah array_filter
            $setFields = array_values(array_filter($fields, function ($f) {
                return $f !== 'nomor_po' && $f !== 'created_by';
            }));
            $set  = implode('=?,', $setFields) . '=?';
            $stmt = $conn->prepare("UPDATE purchase_orders SET $set WHERE id=?");
            $vals = array_values(array_map(function ($f) use ($input) {
                return $input[$f] ?? null;
            }, $setFields));
            $vals[] = $poId;
            $stmt->execute($vals);
        }

        // Save items (replace strategy)
        $conn->prepare("DELETE FROM purchase_order_items WHERE po_id = ?")->execute([$poId]);
        if (!empty($input['items']) && is_array($input['items'])) {
            $iStmt = $conn->prepare("INSERT INTO purchase_order_items
                (po_id,product_id,satuan_id,konversi,tgl_kirim,qty,qty_dasar,harga_satuan,
                 diskon_persen,diskon_nominal,subtotal,pajak_id,pajak_persen,jml_pajak,total,
                 no_ref_pr,catatan,cost_center,proyek,urutan)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($input['items'] as $i => $item) {
                if (empty($item['product_id'])) continue;
                $iStmt->execute([
                    $poId,
                    $item['product_id'],
                    $item['satuan_id'] ?? null,
                    $item['konversi'] ?? 1,
                    !empty($item['tgl_kirim']) ? $item['tgl_kirim'] : null,
                    $item['qty'] ?? 0,
                    ($item['qty'] ?? 0) * ($item['konversi'] ?? 1),
                    $item['harga_satuan'] ?? 0,
                    $item['diskon_persen'] ?? 0,
                    $item['diskon_nominal'] ?? 0,
                    $item['subtotal'] ?? 0,
                    $item['pajak_id'] ?? null,
                    $item['pajak_persen'] ?? 0,
                    $item['jml_pajak'] ?? 0,
                    $item['total'] ?? 0,
                    $item['no_ref_pr'] ?? null,
                    $item['catatan'] ?? null,
                    $item['cost_center'] ?? null,
                    $item['proyek'] ?? null,
                    $i
                ]);
            }
        }

        $conn->commit();
        echo json_encode([
            'message' => $action === 'create' ? 'PO berhasil dibuat' : 'PO berhasil diupdate',
            'id' => $poId,
            'nomor_po' => $input['nomor_po']
        ]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID wajib']);
        exit;
    }
    try {
        // Only allow delete if draft
        $chk = $conn->prepare("SELECT status FROM purchase_orders WHERE id = ?");
        $chk->execute([$id]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'PO tidak ditemukan']);
            exit;
        }
        if (!in_array($row['status'], ['draft', 'need_approve'])) {
            http_response_code(403);
            echo json_encode(['error' => 'PO yang sudah diapprove tidak dapat dihapus']);
            exit;
        }
        $conn->prepare("DELETE FROM purchase_order_items WHERE po_id = ?")->execute([$id]);
        $conn->prepare("DELETE FROM purchase_orders WHERE id = ?")->execute([$id]);
        echo json_encode(['message' => 'PO berhasil dihapus']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
