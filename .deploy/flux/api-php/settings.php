<?php
// Izinkan akses dari mana saja (CORS) - PENTING untuk Vue Dev Server
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle Preflight Request (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
ensureSettingsColumns($conn);

if ($method === 'GET') {
    // Ambil Data Settings (ID Selalu 1)
    $stmt = $conn->prepare("SELECT * FROM sys_settings WHERE setting_id = 1");
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Pastikan tipe data boolean (0/1) dikonversi agar frontend mudah baca
    if ($data) {
        $data['enable_approval'] = (bool)$data['enable_approval'];
        $data['allow_edit_posted'] = (bool)$data['allow_edit_posted'];
        $images = json_decode($data['login_background_images'] ?? '[]', true);
        $data['login_background_images'] = is_array($images) ? $images : [];
        $data['login_background_interval'] = max(3000, (int)($data['login_background_interval'] ?? 13000));
    }

    echo json_encode($data);
} elseif ($method === 'POST') {
    // Simpan Data Settings
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid Input or Empty JSON"]);
        exit;
    }

    $sql = "UPDATE sys_settings SET 
            company_name = ?, company_address = ?, company_phone = ?, company_email = ?,
            village = ?, district = ?, regency = ?,
            enable_approval = ?, allow_edit_posted = ?, primary_color = ?, hpp_type = ?,
            company_logo = ?, login_background_images = ?, login_background_interval = ?
            WHERE setting_id = 1";

    $stmt = $conn->prepare($sql);

    $loginImages = $input['login_background_images'] ?? [];
    if (!is_array($loginImages)) {
        $loginImages = [];
    }
    $loginImages = array_values(array_filter(array_map(function ($item) {
        return is_string($item) ? trim($item) : '';
    }, $loginImages)));
    $loginInterval = max(3000, (int)($input['login_background_interval'] ?? 13000));

    try {
        $stmt->execute([
            $input['company_name'] ?? '',
            $input['company_address'] ?? '',
            $input['company_phone'] ?? '',
            $input['company_email'] ?? '',
            $input['village'] ?? '',
            $input['district'] ?? '',
            $input['regency'] ?? '',
            isset($input['enable_approval']) && $input['enable_approval'] ? 1 : 0,
            isset($input['allow_edit_posted']) && $input['allow_edit_posted'] ? 1 : 0,
            $input['primary_color'] ?? '#0ea5e9',
            $input['hpp_type'] ?? 'AVERAGE',
            $input['company_logo'] ?? null,
            json_encode($loginImages),
            $loginInterval
        ]);
        echo json_encode(["message" => "Settings updated successfully"]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Failed to update: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
}

function ensureSettingsColumns(PDO $conn): void
{
    ensureSettingsColumn($conn, 'login_background_images', "ALTER TABLE sys_settings ADD COLUMN login_background_images TEXT NULL");
    ensureSettingsColumn($conn, 'login_background_interval', "ALTER TABLE sys_settings ADD COLUMN login_background_interval INT NOT NULL DEFAULT 13000");
}

function ensureSettingsColumn(PDO $conn, string $columnName, string $alterSql): void
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM `sys_settings` LIKE ?");
    $stmt->execute([$columnName]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec($alterSql);
    }
}
