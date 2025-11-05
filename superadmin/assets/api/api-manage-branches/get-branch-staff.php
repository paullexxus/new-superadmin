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
    $sql = "SELECT u.id, u.name, u.email, u.role, ba.status
            FROM branch_assignments ba
            JOIN users u ON ba.user_id = u.id
            WHERE ba.branch_id = ?
            ORDER BY u.name";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $branch_id);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $staff = [];
        while ($row = $result->fetch_assoc()) {
            $staff[] = $row;
        }
        echo json_encode(['success' => true, 'staff' => $staff]);
    } else {
        throw new Exception("Error fetching staff details");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}