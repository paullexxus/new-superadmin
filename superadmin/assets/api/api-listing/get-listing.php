<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Calculate the correct path to db_connect.php
$root_path = dirname(dirname(dirname(dirname(__DIR__))));
$db_path = $root_path . '/include/db_connect.php';

// Debug information
error_log("Looking for db_connect.php at: " . $db_path);
if (!file_exists($db_path)) {
    error_log("File not found at: " . $db_path);
}
// Try multiple possible locations for db_connect.php
$possible_paths = [
    $db_path,
    __DIR__ . '/../../../../include/db_connect.php',
    $_SERVER['DOCUMENT_ROOT'] . '/superadmin/include/db_connect.php'
];

$db_found = false;
foreach ($possible_paths as $try_path) {
    if (file_exists($try_path)) {
        $db_path = $try_path;
        $db_found = true;
        break;
    }
}

if (!$db_found) {
    error_log("Database configuration not found in any of these locations:");
    foreach ($possible_paths as $path) {
        error_log("- " . $path);
    }
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'error' => 'Database configuration not found'
    ]));
}


require_once $db_path;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid id']);
    exit;
}

$sql = "SELECT id, branch_id, name, host, location, type, status, price, created_at, updated_at 
        FROM properties WHERE id = ? LIMIT 1";

if ($stmt = $conn->prepare($sql)) {
    if (!$stmt->bind_param('i', $id)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB bind error', 'detail' => $stmt->error]);
        exit;
    }

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB execute error', 'detail' => $stmt->error]);
        exit;
    }

    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Property not found']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB prepare error', 'detail' => $conn->error]);
}

if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
