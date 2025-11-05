<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../include/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

// Get and validate input
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$host = isset($_POST['host']) && $_POST['host'] !== '' ? trim($_POST['host']) : null;
$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : '';
// optional branch_id (required by schema) - fall back to branch 1 for compatibility
$branch_id = isset($_POST['branch_id']) ? (int)$_POST['branch_id'] : 1;
// optional extra fields
$location = isset($_POST['location']) && $_POST['location'] !== '' ? trim($_POST['location']) : null;
$price = isset($_POST['price']) && $_POST['price'] !== '' ? trim($_POST['price']) : null;

// Validate required fields
if (!$name) {
    echo json_encode(['success' => false, 'error' => 'Name is required']);
    exit;
}

// host can be null in the schema; validate lengths
if ($host !== null && strlen($host) > 100) {
    echo json_encode(['success' => false, 'error' => 'Host value too long']);
    exit;
}

// Validate type enum
$validTypes = ['Apartment', 'Condo', 'House', 'Villa', 'Cabin'];
if (!in_array($type, $validTypes)) {
    echo json_encode(['success' => false, 'error' => 'Invalid property type']);
    exit;
}

// Validate status enum
$validStatuses = ['active', 'pending', 'suspended'];
if (!in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status']);
    exit;
}

if ($id > 0) {
    // Update existing listing - include branch_id in case it should be changed
    $sql = "UPDATE properties SET branch_id=?, name=?, host=?, location=?, type=?, status=?, price=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('issssssi', $branch_id, $name, $host, $location, $type, $status, $price, $id);
} else {
    // Insert new listing - include branch_id to satisfy foreign key
    $sql = "INSERT INTO properties (branch_id, name, host, location, type, status, price) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('issssss', $branch_id, $name, $host, $location, $type, $status, $price);
}

if ($stmt->execute()) {
    $newId = $id ?: $stmt->insert_id;
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $newId,
            'name' => $name,
            'host' => $host,
            'type' => $type,
            'status' => $status
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}

$stmt->close();