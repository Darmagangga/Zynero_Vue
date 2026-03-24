<?php
require_once 'config.php';
header('Content-Type: application/json');

$no = $_GET['no'] ?? '';
if (!$no) {
    http_response_code(400);
    sendResponse(['error' => 'No journal number provided']);
    exit;
}

$stmt = $conn->prepare("SELECT j.*, b.branch_name FROM journal_entries j LEFT JOIN branches b ON j.branch_id = b.branch_id WHERE j.journal_number = ?");
$stmt->execute([$no]);
$journal = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$journal) {
    http_response_code(404);
    sendResponse(['error' => 'Journal not found']);
    exit;
}

$linesStmt = $conn->prepare("SELECT l.*, c.coa_name, c.coa_code FROM journal_entry_lines l LEFT JOIN coa_accounts c ON l.coa_id = c.coa_id WHERE l.journal_id = ? ORDER BY l.line_order ASC, l.line_id ASC");
$linesStmt->execute([$journal['journal_id']]);
$journal['lines'] = $linesStmt->fetchAll(PDO::FETCH_ASSOC);

sendResponse($journal);
