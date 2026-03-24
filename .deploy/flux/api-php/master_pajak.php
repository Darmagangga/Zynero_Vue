<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET — list semua pajak (join COA untuk nama akun)
if ($method === 'GET') {
    $id = $_GET['id'] ?? null;

    if ($id) {
        // Single pajak by id
        $stmt = $conn->prepare("
            SELECT p.*, 
                   ab.coa_code as akun_beli_code, ab.coa_name as akun_beli_name,
                   aj.coa_code as akun_jual_code, aj.coa_name as akun_jual_name
            FROM pajak p
            LEFT JOIN coa_accounts ab ON p.akun_beli_id = ab.coa_id
            LEFT JOIN coa_accounts aj ON p.akun_jual_id = aj.coa_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        sendResponse($data ?: ['error' => 'Not found']);
    } else {
        $activeOnly = isset($_GET['active']) ? (bool)$_GET['active'] : false;
        $sql = "
            SELECT p.*, 
                   ab.coa_code as akun_beli_code, ab.coa_name as akun_beli_name,
                   aj.coa_code as akun_jual_code, aj.coa_name as akun_jual_name
            FROM pajak p
            LEFT JOIN coa_accounts ab ON p.akun_beli_id = ab.coa_id
            LEFT JOIN coa_accounts aj ON p.akun_jual_id = aj.coa_id
        ";
        if ($activeOnly) $sql .= " WHERE p.is_active = 1";
        $sql .= " ORDER BY p.kode ASC";

        $rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        sendResponse($rows);
    }
}

// POST — create
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    // Jika is_default=1, reset yang lain dulu
    if (!empty($input['is_default'])) {
        $conn->exec('UPDATE pajak SET is_default = 0');
    }
    $stmt = $conn->prepare("
        INSERT INTO pajak (kode, nama, nilai, akun_beli_id, akun_jual_id, catatan, is_active, is_default)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $input['kode'],
        $input['nama'],
        $input['nilai'],
        $input['akun_beli_id'] ?: null,
        $input['akun_jual_id'] ?: null,
        $input['catatan'] ?? '',
        $input['is_active'] ?? 1,
        $input['is_default'] ?? 0
    ]);
    sendResponse(['id' => $conn->lastInsertId(), 'message' => 'Pajak created']);
}

// PUT — update
elseif ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['id'])) {
        http_response_code(400);
        sendResponse(['error' => 'ID required']);
        exit;
    }

    // Jika set_default action
    if (isset($input['action']) && $input['action'] === 'set_default') {
        $conn->exec('UPDATE pajak SET is_default = 0');
        $conn->prepare('UPDATE pajak SET is_default = 1 WHERE id = ?')->execute([$input['id']]);
        sendResponse(['message' => 'Default pajak updated']);
        exit;
    }

    // Jika is_default=1, reset yang lain dulu
    if (!empty($input['is_default'])) {
        $conn->exec('UPDATE pajak SET is_default = 0');
    }
    $stmt = $conn->prepare("
        UPDATE pajak SET kode=?, nama=?, nilai=?, akun_beli_id=?, akun_jual_id=?, catatan=?, is_active=?, is_default=?, updated_at=NOW()
        WHERE id=?
    ");
    $stmt->execute([
        $input['kode'],
        $input['nama'],
        $input['nilai'],
        $input['akun_beli_id'] ?: null,
        $input['akun_jual_id'] ?: null,
        $input['catatan'] ?? '',
        $input['is_active'] ?? 1,
        $input['is_default'] ?? 0,
        $input['id']
    ]);
    sendResponse(['message' => 'Pajak updated']);
}

// DELETE
elseif ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        sendResponse(['error' => 'ID required']);
        exit;
    }
    $conn->prepare("DELETE FROM pajak WHERE id=?")->execute([$id]);
    sendResponse(['message' => 'Pajak deleted']);
}
