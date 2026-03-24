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

// Auto-create table
$conn->exec("CREATE TABLE IF NOT EXISTS pajak (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    nilai DECIMAL(10,4) NOT NULL DEFAULT 0,
    akun_beli_id BIGINT,
    akun_jual_id BIGINT,
    catatan TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $conn->prepare("
            SELECT p.*,
                CONCAT(a.coa_code, ' - ', a.coa_name) AS akun_beli_label,
                CONCAT(b.coa_code, ' - ', b.coa_name) AS akun_jual_label
            FROM pajak p
            LEFT JOIN coa_accounts a ON a.coa_id = p.akun_beli_id
            LEFT JOIN coa_accounts b ON b.coa_id = p.akun_jual_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    } else {
        $stmt = $conn->query("
            SELECT p.*,
                CONCAT(a.coa_code, ' - ', a.coa_name) AS akun_beli_label,
                CONCAT(b.coa_code, ' - ', b.coa_name) AS akun_jual_label
            FROM pajak p
            LEFT JOIN coa_accounts a ON a.coa_id = p.akun_beli_id
            LEFT JOIN coa_accounts b ON b.coa_id = p.akun_jual_id
            ORDER BY p.kode
        ");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
} elseif ($method === 'POST') {
    $action = $_GET['action'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['kode']) || empty($input['nama'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode dan Nama wajib diisi']);
        exit;
    }

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO pajak (kode, nama, nilai, akun_beli_id, akun_jual_id, catatan, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                strtoupper($input['kode']),
                $input['nama'],
                $input['nilai'] ?? 0,
                $input['akun_beli_id'] ?: null,
                $input['akun_jual_id'] ?: null,
                $input['catatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
            ]);
            echo json_encode(['message' => 'Pajak berhasil ditambahkan', 'id' => $conn->lastInsertId()]);
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID diperlukan untuk update']);
                exit;
            }
            $sql = "UPDATE pajak SET kode=?, nama=?, nilai=?, akun_beli_id=?, akun_jual_id=?, catatan=?, is_active=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                strtoupper($input['kode']),
                $input['nama'],
                $input['nilai'] ?? 0,
                $input['akun_beli_id'] ?: null,
                $input['akun_jual_id'] ?: null,
                $input['catatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
                $input['id']
            ]);
            echo json_encode(['message' => 'Pajak berhasil diperbarui']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(['error' => 'Kode Pajak sudah terdaftar!']);
        } else {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
} elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID diperlukan']);
        exit;
    }
    try {
        $stmt = $conn->prepare("DELETE FROM pajak WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Pajak berhasil dihapus']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menghapus, data mungkin sedang digunakan']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
}
