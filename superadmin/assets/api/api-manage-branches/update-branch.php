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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $data = $_POST;
    
    if (empty($data['id']) || empty($data['name']) || empty($data['location']) || empty($data['status'])) {
        throw new Exception('Required fields are missing');
    }

    $sql = "UPDATE branches 
            SET name = ?, 
                location = ?, 
                status = ?, 
                notes = ?,
                updated_at = NOW()
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssssi', $data['name'], $data['location'], $data['status'], $data['notes'], $data['id']);
    
    if ($stmt->execute()) {
        // Log the activity
        $activity_sql = "INSERT INTO activity_logs (branch_id, user_id, activity_type, description, created_at)
                        VALUES (?, ?, 'UPDATE', 'Branch details updated', NOW())";
        $activity_stmt = $conn->prepare($activity_sql);
        $user_id = $_SESSION['user_id'] ?? null;
        $activity_stmt->bind_param('ii', $data['id'], $user_id);
        $activity_stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Branch updated successfully']);
    } else {
        throw new Exception("Error updating branch");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}