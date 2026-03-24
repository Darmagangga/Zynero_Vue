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
    $id = $_GET['id'] ?? null;

    try {
        if ($id) {
            $stmt = $conn->prepare("SELECT * FROM pos_gudang WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $conn->query("SELECT * FROM pos_gudang ORDER BY gkode ASC");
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

    if (!isset($input['gkode']) || !isset($input['gnama']) || !isset($input['glokasi'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode, Nama, dan Lokasi wajib diisi']);
        exit;
    }

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO pos_gudang (gkode, gnama, gdivisi, glokasi, galamat, galamat2, gkota, gkodepos, gtelp, gfax, gcatatan, is_active, stok_booking) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['gkode'],
                $input['gnama'],
                $input['gdivisi'] ?? null,
                $input['glokasi'],
                $input['galamat'] ?? null,
                $input['galamat2'] ?? null,
                $input['gkota'] ?? null,
                $input['gkodepos'] ?? null,
                $input['gtelp'] ?? null,
                $input['gfax'] ?? null,
                $input['gcatatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
                isset($input['stok_booking']) ? (int)$input['stok_booking'] : 0
            ]);
            echo json_encode(['message' => 'Gudang berhasil ditambahkan', 'id' => $conn->lastInsertId()]);
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required for update']);
                exit;
            }

            $sql = "UPDATE pos_gudang SET 
                    gkode=?, gnama=?, gdivisi=?, glokasi=?, galamat=?, galamat2=?, 
                    gkota=?, gkodepos=?, gtelp=?, gfax=?, gcatatan=?, is_active=?, stok_booking=? 
                    WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['gkode'],
                $input['gnama'],
                $input['gdivisi'] ?? null,
                $input['glokasi'],
                $input['galamat'] ?? null,
                $input['galamat2'] ?? null,
                $input['gkota'] ?? null,
                $input['gkodepos'] ?? null,
                $input['gtelp'] ?? null,
                $input['gfax'] ?? null,
                $input['gcatatan'] ?? null,
                isset($input['is_active']) ? (int)$input['is_active'] : 1,
                isset($input['stok_booking']) ? (int)$input['stok_booking'] : 0,
                $input['id']
            ]);
            echo json_encode(['message' => 'Gudang berhasil diupdate']);
        }
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            http_response_code(409);
            echo json_encode(['error' => 'Kode Gudang sudah digunakan.']);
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
        $stmt = $conn->prepare("DELETE FROM pos_gudang WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Gudang deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Tidak dapat menghapus gudang karena terkait dengan data lain']);
    }
}
