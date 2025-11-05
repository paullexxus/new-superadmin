<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); // don't send PHP warnings to client

// Resolve db_connect path reliably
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
    echo json_encode([
        'success' => false,
        'message' => 'Database configuration not found',
        'paths_checked' => $possible_paths
    ]);
    exit;
}

require_once $db_path;

try {
    $sql = "SELECT b.*, 
                   COUNT(DISTINCT p.id) as property_count,
                   COUNT(DISTINCT ba.user_id) as staff_count,
                   COALESCE(MAX(al.created_at), b.created_at) as last_activity
            FROM branches b
            LEFT JOIN properties p ON b.id = p.branch_id
            LEFT JOIN branch_assignments ba ON b.id = ba.branch_id
            LEFT JOIN activity_logs al ON b.id = al.branch_id
            GROUP BY b.id
            ORDER BY b.created_at DESC";
    
    $result = $conn->query($sql);
    if ($result) {
        $branches = [];
        while ($row = $result->fetch_assoc()) {
            $branches[] = $row;
        }

        // If DataTables server-side params are present, return the expected structure
        $draw = isset($_GET['draw']) ? (int)$_GET['draw'] : null;
        if ($draw !== null) {
            $total = count($branches);
            $response = [
                'draw' => $draw,
                'recordsTotal' => $total,
                'recordsFiltered' => $total,
                'data' => $branches
            ];
            echo json_encode($response);
        } else {
            echo json_encode(['success' => true, 'branches' => $branches]);
        }
    } else {
        throw new Exception("Error fetching branches");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}