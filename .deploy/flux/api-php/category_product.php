<?php
// Let window CORS requests pass through correctly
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
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Function to get active COA accounts for dropdowns
function getCoaAccounts($conn)
{
    $stmt = $conn->prepare("SELECT coa_id as id, coa_code as code, coa_name as name, account_class FROM coa_accounts WHERE is_active = 1 AND is_postable = 1 ORDER BY coa_code ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

try {
    if ($method === 'GET') {
        if ($action === 'coa') {
            echo json_encode(getCoaAccounts($conn));
            exit;
        }

        // Fetch all categories
        $query = "
            SELECT 
                c.kbid as id, 
                c.kbkode, 
                c.kbnama, 
                c.persediaan_coa_id,
                cp.coa_code as persediaan_code,
                cp.coa_name as persediaan_name,
                c.hpp_coa_id,
                ch.coa_code as hpp_code,
                ch.coa_name as hpp_name,
                c.revenue_coa_id,
                cr.coa_code as revenue_code,
                cr.coa_name as revenue_name,
                c.category_type
            FROM category_product c
            LEFT JOIN coa_accounts cp ON c.persediaan_coa_id = cp.coa_id
            LEFT JOIN coa_accounts ch ON c.hpp_coa_id = ch.coa_id
            LEFT JOIN coa_accounts cr ON c.revenue_coa_id = cr.coa_id
            ORDER BY c.kbkode ASC
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($categories);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $kbkode = $input['kbkode'] ?? '';
        $kbnama = $input['kbnama'] ?? '';
        $persediaan_coa_id = !empty($input['persediaan_coa_id']) ? $input['persediaan_coa_id'] : null;
        $hpp_coa_id = !empty($input['hpp_coa_id']) ? $input['hpp_coa_id'] : null;
        $revenue_coa_id = !empty($input['revenue_coa_id']) ? $input['revenue_coa_id'] : null;
        $category_type = $input['category_type'] ?? 'Revenue';

        if (empty($kbkode) || empty($kbnama)) {
            throw new Exception("Kode dan Nama wajib diisi.");
        }

        if ($action === 'create') {
            $stmt = $conn->prepare("INSERT INTO category_product (kbkode, kbnama, persediaan_coa_id, hpp_coa_id, revenue_coa_id, category_type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$kbkode, $kbnama, $persediaan_coa_id, $hpp_coa_id, $revenue_coa_id, $category_type]);
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil ditambahkan.']);
        } elseif ($action === 'update') {
            $id = $input['id'] ?? null;
            if (!$id) throw new Exception("ID Kategori tidak ditemukan.");

            $stmt = $conn->prepare("UPDATE category_product SET kbkode = ?, kbnama = ?, persediaan_coa_id = ?, hpp_coa_id = ?, revenue_coa_id = ?, category_type = ? WHERE kbid = ?");
            $stmt->execute([$kbkode, $kbnama, $persediaan_coa_id, $hpp_coa_id, $revenue_coa_id, $category_type, $id]);
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil diperbarui.']);
        }
        exit;
    }

    if ($method === 'DELETE') {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id <= 0) throw new Exception("ID tidak valid.");

        // Additional check: maybe check if category is used by products before deleting, but we skip for now assuming cascaded checks or simple delete
        $stmt = $conn->prepare("DELETE FROM category_product WHERE kbid = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Kategori berhasil dihapus.']);
        exit;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
