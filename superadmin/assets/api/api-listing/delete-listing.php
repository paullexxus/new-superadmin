<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../include/db_connect.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

// Read ID
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid id']);
    exit;
}

// Delete safely
$sql = "DELETE FROM properties WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Not found or already deleted']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Execute failed']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'DB error']);
}
