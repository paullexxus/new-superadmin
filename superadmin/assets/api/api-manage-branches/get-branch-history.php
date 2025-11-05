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
    $sql = "SELECT al.*, u.name as user_name
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE al.branch_id = ?
            ORDER BY al.created_at DESC
            LIMIT 50"; // Limit to last 50 activities
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $branch_id);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = [
                'type' => $row['activity_type'],
                'description' => $row['description'],
                'user' => $row['user_name'],
                'timestamp' => $row['created_at']
            ];
        }
        echo json_encode(['success' => true, 'history' => $history]);
    } else {
        throw new Exception("Error fetching branch history");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}