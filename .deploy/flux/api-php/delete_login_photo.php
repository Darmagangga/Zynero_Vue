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

$input = json_decode(file_get_contents('php://input'), true);
$filename = $input['filename'] ?? '';
$filename = basename((string)$filename);

if (!$filename || !preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid filename"]);
    exit;
}

$publicPath = __DIR__ . '/../public/uploads/login/' . $filename;
$legacyPath = __DIR__ . '/../uploads/login/' . $filename;

$deleted = false;
if (file_exists($publicPath)) {
    $deleted = @unlink($publicPath) || $deleted;
}
if (file_exists($legacyPath)) {
    $deleted = @unlink($legacyPath) || $deleted;
}

echo json_encode([
    "success" => true,
    "deleted" => $deleted
]);
