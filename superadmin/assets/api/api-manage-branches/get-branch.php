<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

// resolve include path
$root_path = dirname(dirname(dirname(__DIR__)));
$db_path = $root_path . '/include/db_connect.php';
$possible_paths = [
    $db_path,
    __DIR__ . '/../../include/db_connect.php',
    $_SERVER['DOCUMENT_ROOT'] . '/superadmin/include/db_connect.php'
];

$db_found = false;
foreach ($possible_paths as $try) {
    if (file_exists($try)) {
        $db_path = $try;
        $db_found = true;
        break;
    }
}

header('Content-Type: application/json');
if (!$db_found) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database configuration not found']);
    exit;
}

require_once $db_path;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid branch ID']);
    exit;
}

$branch_id = (int)$_GET['id'];

try {
    $sql = "SELECT b.*,
                   COUNT(DISTINCT p.id) as property_count,
                   COUNT(DISTINCT ba.user_id) as staff_count,
                   COALESCE(MAX(al.created_at), b.created_at) as last_activity
            FROM branches b
            LEFT JOIN properties p ON b.id = p.branch_id
            LEFT JOIN branch_assignments ba ON b.id = ba.branch_id
            LEFT JOIN activity_logs al ON b.id = al.branch_id
            WHERE b.id = ?
            GROUP BY b.id";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $branch_id);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $branch = $result->fetch_assoc();
        
        if ($branch) {
            echo json_encode(['success' => true, 'branch' => $branch]);
        } else {
            throw new Exception("Branch not found");
        }
    } else {
        throw new Exception("Error fetching branch details");
    }
} catch (Exception $e) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}