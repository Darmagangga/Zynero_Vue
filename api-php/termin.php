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

$method = $_SERVER['REQUEST_METHOD'];

// GET: Fetch all or single
if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $conn->prepare("SELECT * FROM termin WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($item ?: null);
    } else {
        $stmt = $conn->query("SELECT * FROM termin ORDER BY kode");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST: Create or Update
elseif ($method === 'POST') {
    $action = $_GET['action'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['kode']) || empty($input['nama'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode dan Nama wajib diisi']);
        exit;
    }

    try {
        if ($action === 'create') {
            // Auto-create table if not exists
            $conn->exec("CREATE TABLE IF NOT EXISTS termin (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kode VARCHAR(20) NOT NULL UNIQUE,
                nama VARCHAR(100) NOT NULL,
                diskon1 DECIMAL(10,2) DEFAULT 0,
                hari_diskon1 INT DEFAULT 0,
                diskon2 DECIMAL(10,2) DEFAULT 0,
                hari_diskon2 INT DEFAULT 0,
                denda DECIMAL(10,2) DEFAULT 0,
                jatuh_tempo INT DEFAULT 0,
                periode_denda VARCHAR(20) DEFAULT 'Bulan',
                catatan TEXT,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");

            $sql = "INSERT INTO termin (kode, nama, diskon1, hari_diskon1, diskon2, hari_diskon2, denda, jatuh_tempo, periode_denda, catatan, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                strtoupper($input['kode']),
                $input['nama'],
                $input['diskon1'] ?? 0,
                $input['hari_diskon1'] ?? 0,
                $input['diskon2'] ?? 0,
                $input['hari_diskon2'] ?? 0,
                $input['denda'] ?? 0,
                $input['jatuh_tempo'] ?? 0,
                $input['periode_denda'] ?? 'Bulan',
                $input['catatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
            ]);
            echo json_encode(['message' => 'Termin berhasil ditambahkan', 'id' => $conn->lastInsertId()]);
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID diperlukan untuk update']);
                exit;
            }
            $sql = "UPDATE termin SET kode=?, nama=?, diskon1=?, hari_diskon1=?, diskon2=?, hari_diskon2=?, denda=?, jatuh_tempo=?, periode_denda=?, catatan=?, is_active=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                strtoupper($input['kode']),
                $input['nama'],
                $input['diskon1'] ?? 0,
                $input['hari_diskon1'] ?? 0,
                $input['diskon2'] ?? 0,
                $input['hari_diskon2'] ?? 0,
                $input['denda'] ?? 0,
                $input['jatuh_tempo'] ?? 0,
                $input['periode_denda'] ?? 'Bulan',
                $input['catatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
                $input['id']
            ]);
            echo json_encode(['message' => 'Termin berhasil diperbarui']);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Action tidak valid']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(['error' => 'Kode Termin sudah terdaftar!']);
        } else {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}

// DELETE
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID diperlukan']);
        exit;
    }
    try {
        $stmt = $conn->prepare("DELETE FROM termin WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Termin berhasil dihapus']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menghapus, data mungkin sedang digunakan']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
}
