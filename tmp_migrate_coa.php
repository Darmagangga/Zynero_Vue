<?php
$period_utils = <<<'PHP'
<?php
function checkPeriodLock($conn, $date) {
    if (!$date) return;
    $period = date('Y-m', strtotime($date));
    $stmt = $conn->prepare("SELECT status FROM accounting_periods WHERE period_month = ?");
    $stmt->execute([$period]);
    $status = $stmt->fetchColumn();
    if ($status === 'closed') {
        http_response_code(400);
        echo json_encode(['statusMessage' => "Transaksi ditolak. Periode akuntansi untuk bulan $period sudah ditutup (Locked)."]);
        exit;
    }
}
PHP;

file_put_contents('c:\\laragon\\www\\Zynero_Vue\\api-php\\period_lock.php', $period_utils);

$finance_coa = <<<'PHP'
<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once 'config.php';
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $conn->prepare("SELECT * FROM coa_accounts WHERE coa_id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { http_response_code(404); echo json_encode(['statusMessage' => 'Not found']); exit; }
            echo json_encode($row);
            exit;
        }

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $sql = "SELECT coa_id, coa_code, coa_name, coa_level, account_class, normal_balance, is_active, is_postable FROM coa_accounts";
        $cSql = "SELECT COUNT(*) FROM coa_accounts";
        $params = [];
        if ($search) {
            $where = " WHERE coa_code LIKE ? OR coa_name LIKE ?";
            $sql .= $where; $cSql .= $where;
            $params = ["%$search%", "%$search%"];
        }
        $sql .= " ORDER BY coa_code ASC LIMIT $limit OFFSET $offset";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cStmt = $conn->prepare($cSql);
        $cStmt->execute($params);
        $total = $cStmt->fetchColumn();

        echo json_encode([
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => ceil($total / $limit)
        ]);
        exit;
    }

    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $coaLevel = 1;
        if (!empty($body['parent_coa_id'])) {
            $stmt = $conn->prepare("SELECT coa_level FROM coa_accounts WHERE coa_id = ?");
            $stmt->execute([$body['parent_coa_id']]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($p) $coaLevel = $p['coa_level'] + 1;
        }

        $normalBalance = $body['normal_balance'] ?? '';
        if (!$normalBalance) {
            $normalBalance = in_array($body['account_class'] ?? '', ['ASSET', 'EXPENSE']) ? 'D' : 'K';
        }

        $stmt = $conn->prepare("INSERT INTO coa_accounts (tenant_id, coa_code, coa_name, parent_coa_id, coa_level, account_class, account_subclass, normal_balance, is_postable, is_active, cashflow_category, coa_note, created_by) VALUES (1,?,?,?,?,?,?,?,?,?,?,?,1)");
        $stmt->execute([
            $body['coa_code'] ?? '', $body['coa_name'] ?? '',
            $body['parent_coa_id'] ?: null, $coaLevel,
            $body['account_class'] ?? '', $body['account_subclass'] ?? '',
            $normalBalance, !empty($body['is_postable']) ? 1:0, !empty($body['is_active']) ? 1:0,
            $body['cashflow_category'] ?: null, $body['coa_note'] ?: null
        ]);
        echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
        exit;
    }

    if ($method === 'PUT') {
        $id = $_GET['id'] ?? null;
        $body = json_decode(file_get_contents('php://input'), true);

        $coaLevel = 1;
        if (!empty($body['parent_coa_id'])) {
            $stmt = $conn->prepare("SELECT coa_level FROM coa_accounts WHERE coa_id = ?");
            $stmt->execute([$body['parent_coa_id']]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($p) $coaLevel = $p['coa_level'] + 1;
        }

        $normalBalance = $body['normal_balance'] ?? '';
        if (!$normalBalance) {
            $normalBalance = in_array($body['account_class'] ?? '', ['ASSET', 'EXPENSE']) ? 'D' : 'K';
        }

        $stmt = $conn->prepare("UPDATE coa_accounts SET coa_code=?, coa_name=?, parent_coa_id=?, coa_level=?, account_class=?, account_subclass=?, normal_balance=?, is_postable=?, is_active=?, cashflow_category=?, coa_note=?, updated_at=NOW() WHERE coa_id=?");
        $stmt->execute([
            $body['coa_code'] ?? '', $body['coa_name'] ?? '',
            $body['parent_coa_id'] ?: null, $coaLevel,
            $body['account_class'] ?? '', $body['account_subclass'] ?? '',
            $normalBalance, !empty($body['is_postable']) ? 1:0, !empty($body['is_active']) ? 1:0,
            $body['cashflow_category'] ?: null, $body['coa_note'] ?: null, $id
        ]);
        echo json_encode(['success' => true]);
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['statusMessage' => $e->getMessage()]);
}
PHP;
file_put_contents('c:\\laragon\\www\\Zynero_Vue\\api-php\\finance_coa.php', $finance_coa);

// Script to parse Vue files and replace /api/finance/coa/*
$dirs = ['c:\\laragon\\www\\Zynero_Vue\\pages', 'c:\\laragon\\www\\Zynero_Vue\\components'];
foreach ($dirs as $dir) {
    $itr = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($itr as $f) {
        if ($f->isFile() && $f->getExtension() === 'vue') {
            $content = file_get_contents($f->getPathname());

            // replace /api/finance/coa/list => /api-php/finance_coa.php
            $new = preg_replace('/\'\/api\/finance\/coa\/list(\?.*?)\'/', "'/api-php/finance_coa.php$1'", $content);
            $new = preg_replace('/\'\/api\/finance\/coa\/list\'/', "'/api-php/finance_coa.php'", $new);

            // replace /api/finance/coa/create => /api-php/finance_coa.php
            $new = preg_replace('/\'\/api\/finance\/coa\/create\'/', "'/api-php/finance_coa.php'", $new);

            // replace /api/finance/coa/${id} => /api-php/finance_coa.php?id=${id}
            $new = preg_replace('/`\/api\/finance\/coa\/\$\{([^}]+)\}`/', '`/api-php/finance_coa.php?id=${$1}`', $new);

            if ($new !== $content) {
                file_put_contents($f->getPathname(), $new);
                echo "Replaced COA API in {$f->getPathname()}\n";
            }
        }
    }
}
echo "COA Migrated!\n";
