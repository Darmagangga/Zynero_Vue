<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["error" => "No file uploaded or error in upload"]);
    exit;
}

$file = $_FILES['logo'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

if (!in_array(strtolower($ext), $allowed)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid file type. Allowed: " . implode(', ', $allowed)]);
    exit;
}

$publicDir = realpath(__DIR__ . '/../public');
$targetDir = ($publicDir ? $publicDir : (__DIR__ . '/../public')) . '/uploads/logo/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}
$legacyDir = __DIR__ . '/../uploads/logo/';
if (!is_dir($legacyDir)) {
    @mkdir($legacyDir, 0777, true);
}

$filename = "logo_" . time() . "." . $ext;
$targetPath = $targetDir . $filename;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    $legacyPath = $legacyDir . $filename;
    if (is_dir($legacyDir) && !file_exists($legacyPath)) {
        @copy($targetPath, $legacyPath);
    }

    echo json_encode([
        "success" => true,
        "filename" => $filename,
        "url" => "/uploads/logo/" . $filename
    ]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Failed to move uploaded file"]);
}
