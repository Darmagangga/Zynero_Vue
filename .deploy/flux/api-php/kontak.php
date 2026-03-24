<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET Requests
if ($method === 'GET') {
    $id     = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? null;

    // ── Harga per kontak ──────────────────────────────────────────────────
    if ($action === 'price') {
        $contactId = $_GET['contact_id'] ?? null;
        $productId = $_GET['product_id'] ?? null;

        if (!$contactId || !$productId) {
            http_response_code(400);
            echo json_encode(['error' => 'contact_id dan product_id wajib']);
            exit;
        }

        try {
            $today = date('Y-m-d');
            // Cari harga khusus kontak, cek validity tanggal
            $stmt = $conn->prepare("
                SELECT cp.harga, cp.diskon_percent,
                       cp.berlaku_dari, cp.berlaku_sampai
                FROM pos_contact_prices cp
                WHERE cp.contact_id = ?
                  AND cp.product_id = ?
                  AND (cp.berlaku_dari  IS NULL OR cp.berlaku_dari  <= ?)
                  AND (cp.berlaku_sampai IS NULL OR cp.berlaku_sampai >= ?)
                ORDER BY cp.berlaku_dari DESC
                LIMIT 1
            ");
            $stmt->execute([$contactId, $productId, $today, $today]);
            $price = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($price) {
                echo json_encode([
                    'found'         => true,
                    'harga'         => (float)$price['harga'],
                    'diskon_persen' => (float)$price['diskon_percent'],
                    'berlaku_dari'  => $price['berlaku_dari'],
                    'berlaku_sampai' => $price['berlaku_sampai'],
                    'source'        => 'contact_price',
                ]);
            } else {
                echo json_encode(['found' => false, 'source' => 'master']);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    try {
        if ($id) {
            $stmt = $conn->prepare("SELECT * FROM pos_contacts WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                // Fetch Prices
                $stmtPrice = $conn->prepare("SELECT cp.*, p.name as product_name, p.code as product_code, p.satuan 
                                             FROM pos_contact_prices cp 
                                             LEFT JOIN pos_products p ON cp.product_id = p.id 
                                             WHERE cp.contact_id = ?");
                $stmtPrice->execute([$id]);
                $result['prices'] = $stmtPrice->fetchAll(PDO::FETCH_ASSOC);
            }
        } else {
            $stmt = $conn->query("SELECT * FROM pos_contacts ORDER BY kode ASC");
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode($result ?: []);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// POST / PUT Requests (Create/Update)
elseif ($method === 'POST' || $method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $_GET['action'] ?? ($method === 'POST' ? 'create' : 'update');

    if (empty($input['kode']) || empty($input['nama']) || empty($input['tipe'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Kategori (Tipe), Kode, dan Nama wajib diisi']);
        exit;
    }

    try {
        $conn->beginTransaction();

        $columns = [
            'tipe',
            'kode',
            'nama',
            'no_hp',
            'is_active',
            'branch_id',
            'gudang_id',
            'lokasi',
            'sub_divisi',
            'divisi',
            'kategori_supplier',
            'kategori_customer',
            'kategori_salesman',
            'salesman',
            'kontak_person',
            'area',
            'termin_global',
            'bill_alamat',
            'bill_kota',
            'bill_kodepos',
            'bill_email',
            'bill_telp1',
            'bill_no_izin',
            'bill_no_sertifikasi',
            'bill_propinsi',
            'bill_kontak',
            'bill_negara',
            'bill_telp2',
            'bill_fax',
            'ship_alamat',
            'ship_kota',
            'ship_propinsi',
            'ship_negara',
            'buy_termin',
            'buy_pajak',
            'buy_bag_pembelian',
            'buy_batas_hutang',
            'buy_rek_hutang',
            'buy_edit_user_lain',
            'buy_konsinyasi',
            'sell_termin',
            'sell_pajak',
            'sell_bag_penjualan',
            'sell_komisi',
            'sell_batas_piutang',
            'sell_rek_piutang',
            'sell_tingkat_harga',
            'tgl_kontrak',
            'bank',
            'jenis_kelamin',
            'is_pkp',
            'catatan',
            'perusahaan',
            'npwp',
            'tgl_lahir',
            'komisi_penjualan',
            'tgl_nikah',
            'kontak_er'
        ];

        // Format dates correctly from blank strings to NULL
        $dateFields = ['tgl_kontrak', 'tgl_lahir', 'tgl_nikah'];
        foreach ($dateFields as $df) {
            if (isset($input[$df]) && trim($input[$df]) === '') {
                $input[$df] = null;
            }
        }

        if ($action === 'create') {
            $placeholders = rtrim(str_repeat('?,', count($columns)), ',');
            $sql = "INSERT INTO pos_contacts (" . implode(',', $columns) . ") VALUES ($placeholders)";

            $stmt = $conn->prepare($sql);
            $values = [];
            foreach ($columns as $col) {
                // Ensure default 0 for numbers if empty
                if (in_array($col, ['buy_batas_hutang', 'buy_rek_hutang', 'buy_edit_user_lain', 'buy_konsinyasi', 'sell_komisi', 'sell_batas_piutang', 'sell_rek_piutang', 'sell_tingkat_harga', 'is_pkp', 'termin_global', 'komisi_penjualan', 'is_active', 'branch_id', 'gudang_id'])) {
                    $values[] = isset($input[$col]) && $input[$col] !== '' ? $input[$col] : (in_array($col, ['branch_id', 'gudang_id', 'buy_rek_hutang', 'sell_rek_piutang']) ? null : 0);
                } else {
                    $values[] = $input[$col] ?? null;
                }
            }
            $stmt->execute($values);
            $contactId = $conn->lastInsertId();
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required for update']);
                $conn->rollBack();
                exit;
            }
            $contactId = $input['id'];

            $setClause = implode('=?,', $columns) . '=?';
            $sql = "UPDATE pos_contacts SET $setClause WHERE id=?";

            $stmt = $conn->prepare($sql);
            $values = [];
            foreach ($columns as $col) {
                if (in_array($col, ['buy_batas_hutang', 'buy_rek_hutang', 'buy_edit_user_lain', 'buy_konsinyasi', 'sell_komisi', 'sell_batas_piutang', 'sell_rek_piutang', 'sell_tingkat_harga', 'is_pkp', 'termin_global', 'komisi_penjualan', 'is_active', 'branch_id', 'gudang_id'])) {
                    $values[] = isset($input[$col]) && $input[$col] !== '' ? $input[$col] : (in_array($col, ['branch_id', 'gudang_id', 'buy_rek_hutang', 'sell_rek_piutang']) ? null : 0);
                } else {
                    $values[] = $input[$col] ?? null;
                }
            }
            $values[] = $contactId;
            $stmt->execute($values);
        }

        // SAVE CUSTOM PRICES (Replace ALL approach)
        $conn->query("DELETE FROM pos_contact_prices WHERE contact_id = $contactId");

        if (isset($input['prices']) && is_array($input['prices'])) {
            $stmtPrice = $conn->prepare("INSERT INTO pos_contact_prices (contact_id, product_id, harga, diskon_percent, berlaku_dari, berlaku_sampai) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($input['prices'] as $price) {
                if (!empty($price['product_id'])) {
                    $stmtPrice->execute([
                        $contactId,
                        $price['product_id'],
                        $price['harga'] ?? 0,
                        $price['diskon_percent'] ?? 0,
                        !empty($price['berlaku_dari']) ? $price['berlaku_dari'] : null,
                        !empty($price['berlaku_sampai']) ? $price['berlaku_sampai'] : null
                    ]);
                }
            }
        }

        $conn->commit();
        echo json_encode(['message' => 'Kontak berhasil ' . ($action === 'create' ? 'ditambahkan' : 'diupdate'), 'id' => $contactId]);
    } catch (PDOException $e) {
        $conn->rollBack();
        if ($e->errorInfo[1] == 1062) {
            http_response_code(409);
            echo json_encode(['error' => 'Kode Kontak sudah digunakan.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}

// DELETE Request
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        exit;
    }

    try {
        $stmt = $conn->prepare("DELETE FROM pos_contacts WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Kontak deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Tidak dapat menghapus kontak karena terkait dengan data lain']);
    }
}
