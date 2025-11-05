<?php
// users/api.php

// ===============================
// JSON Response Setup
// ===============================
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    // ===============================
    // Include Database Connection
    // ===============================
    // api.php lives in /assets/api/, so db_connect.php is two levels up in /include/
    include_once __DIR__ . '/../../include/db_connect.php';

    if (!isset($conn) || !$conn) {
        throw new Exception("Database connection failed");
    }

    // ===============================
    // Handle POST Actions
    // ===============================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'fetch':
                fetchUsers($conn);
                break;

            case 'search':
                searchUsers($conn);
                break;

            case 'add':
                addUser($conn);
                break;

            case 'delete':
                deleteUser($conn);
                break;

            case 'get_user_details':
                getUserDetails($conn);
                break;

            default:
                echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    } else {
        throw new Exception("Invalid request method");
    }

} catch (Exception $e) {
    // ===============================
    // Global Catch Handler
    // ===============================
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}



// ============================================================
// FUNCTION: Fetch All Users
// ============================================================
function fetchUsers($conn)
{
    try {
        $sql = "SELECT u.*, 
                       COUNT(b.id) AS past_bookings_count,
                       cu.unit_number AS current_unit
                FROM users u
                LEFT JOIN bookings b ON u.id = b.user_id AND b.status = 'completed'
                LEFT JOIN (
                    SELECT user_id, unit_number 
                    FROM bookings 
                    WHERE check_out >= CURDATE() 
                    ORDER BY check_in DESC 
                    LIMIT 1
                ) cu ON u.id = cu.user_id
                GROUP BY u.id
                ORDER BY u.created_at DESC";

        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("Database query failed: " . $conn->error);
        }

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        echo json_encode($users);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}



// ============================================================
// FUNCTION: Search Users
// ============================================================
function searchUsers($conn)
{
    try {
        $search = $_POST['search'] ?? '';
        $role = $_POST['role'] ?? 'all';
        $status = $_POST['status'] ?? 'all';

        $sql = "SELECT u.*, 
                       COUNT(b.id) AS past_bookings_count,
                       cu.unit_number AS current_unit
                FROM users u
                LEFT JOIN bookings b ON u.id = b.user_id AND b.status = 'completed'
                LEFT JOIN (
                    SELECT user_id, unit_number 
                    FROM bookings 
                    WHERE check_out >= CURDATE() 
                    ORDER BY check_in DESC 
                    LIMIT 1
                ) cu ON u.id = cu.user_id
                WHERE 1=1";

        $params = [];

        if (!empty($search)) {
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR cu.unit_number LIKE ?)";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }

        if ($role !== 'all') {
            $sql .= " AND u.role = ?";
            $params[] = $role;
        }

        if ($status !== 'all') {
            $sql .= " AND u.status = ?";
            $params[] = $status;
        }

        $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }

        if ($params) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $users = [];

        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        echo json_encode($users);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}



// ============================================================
// FUNCTION: Add User
// ============================================================
function addUser($conn)
{
    try {
        $name = $_POST['name'] ?? null;
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $role = $_POST['role'] ?? null;

        if (!$name || !$email || !$password || !$role) {
            throw new Exception("Missing required fields");
        }

        $password = password_hash($password, PASSWORD_DEFAULT);

        // Check if email exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if (!$checkStmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }

        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
            return;
        }

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, status, verified, created_at)
                                VALUES (?, ?, ?, ?, 'Active', 0, NOW())");
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }

        $stmt->bind_param("ssss", $name, $email, $password, $role);

        if (!$stmt->execute()) {
            throw new Exception("Failed to add user: " . $stmt->error);
        }

        echo json_encode(['status' => 'success', 'message' => 'User added successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}



// ============================================================
// FUNCTION: Delete User
// ============================================================
function deleteUser($conn)
{
    try {
        $id = $_POST['id'] ?? null;

        if (!$id) {
            throw new Exception("User ID is required");
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Failed to delete user: " . $stmt->error);
        }

        echo json_encode(['status' => 'deleted', 'message' => 'User deleted successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}



// ============================================================
// FUNCTION: Get User Details
// ============================================================
function getUserDetails($conn)
{
    try {
        $id = $_POST['id'] ?? null;

        if (!$id) {
            throw new Exception("User ID is required");
        }

        // Get user basic info
        $userStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        if (!$userStmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }

        $userStmt->bind_param("i", $id);
        $userStmt->execute();
        $user = $userStmt->get_result()->fetch_assoc();

        if (!$user) {
            throw new Exception("User not found");
        }

        // Get current booking
        $currentStmt = $conn->prepare("SELECT unit_number, check_in, check_out 
                                       FROM bookings 
                                       WHERE user_id = ? AND check_out >= CURDATE() 
                                       ORDER BY check_in DESC LIMIT 1");
        $currentStmt->bind_param("i", $id);
        $currentStmt->execute();
        $currentBooking = $currentStmt->get_result()->fetch_assoc();

        // Get past bookings
        $pastStmt = $conn->prepare("SELECT unit_number, check_in, check_out, status 
                                    FROM bookings 
                                    WHERE user_id = ? AND status = 'completed' 
                                    ORDER BY check_out DESC LIMIT 10");
        $pastStmt->bind_param("i", $id);
        $pastStmt->execute();
        $pastBookings = $pastStmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $user['current_unit'] = $currentBooking['unit_number'] ?? null;
        $user['check_in'] = $currentBooking['check_in'] ?? null;
        $user['check_out'] = $currentBooking['check_out'] ?? null;
        $user['past_bookings'] = $pastBookings;
 
        echo json_encode($user);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>
