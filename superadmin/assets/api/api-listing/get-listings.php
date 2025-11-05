<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Calculate the correct path to db_connect.php
$root_path = dirname(dirname(dirname(dirname(__DIR__))));
$db_path = $root_path . '/include/db_connect.php';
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
        'error' => 'Database configuration not found',
        'draw' => isset($_GET['draw']) ? (int)$_GET['draw'] : 1,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => []
    ]));
}

require_once $db_path;

if (!isset($conn) || !$conn) {
    echo json_encode([
        'error' => 'Database connection failed',
        'draw' => isset($_GET['draw']) ? (int)$_GET['draw'] : 1,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => []
    ]);
    exit;
}

// Handle search and pagination parameters from DataTables
$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
$start = isset($_GET['start']) ? (int)$_GET['start'] : 0;
$length = isset($_GET['length']) ? (int)$_GET['length'] : 10;
$search = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';

try {
    // Base query
$sql = "SELECT SQL_CALC_FOUND_ROWS 
            p.id, 
            p.name, 
            p.host, 
            COALESCE(b.name, 'Unassigned') as branch, 
            p.type, 
            p.status, 
            COALESCE(p.price, 0) as price, 
            COALESCE(p.created_at, CURRENT_TIMESTAMP) as created_at
        FROM properties p 
        LEFT JOIN branches b ON p.branch_id = b.id";
$params = [];
$types = "";

// Add search condition if search term exists
if ($search) {
    $sql .= " WHERE p.name LIKE ? OR p.host LIKE ? OR p.type LIKE ? OR p.status LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $types = "ssss";
}

// Add sorting
$sql .= " ORDER BY id DESC";

// Add pagination
$sql .= " LIMIT ?, ?";
$params[] = $start;
$params[] = $length;
$types .= "ii";

// Prepare and execute the main query
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}

$data = [];
if (!$stmt->execute()) {
    throw new Exception("Query execution failed: " . $stmt->error);
}

$result = $stmt->get_result();
if (!$result) {
    throw new Exception("Failed to get result set: " . $conn->error);
}

while ($row = $result->fetch_assoc()) {
    // Format the row data as an object
    $data[] = [
        'id' => $row['id'],
        'name' => htmlspecialchars($row['name']),
        'branch' => htmlspecialchars($row['branch'] ?? ''),
        'host' => htmlspecialchars($row['host']),
        'type' => htmlspecialchars($row['type']),
        'status' => $row['status'],
        'price' => number_format((float)($row['price'] ?? 0), 2),
        'created_at' => date('Y-m-d H:i:s', strtotime($row['created_at'] ?? 'now'))
    ];
}

// Get total count
$totalResult = $conn->query("SELECT FOUND_ROWS() as total");
if (!$totalResult) {
    throw new Exception("Failed to get total count: " . $conn->error);
}
$total = $totalResult->fetch_assoc()['total'];

$response = [
    'draw' => $draw,
    'recordsTotal' => (int)$total,
    'recordsFiltered' => (int)$total,
    'data' => $data
];

$json = json_encode($response);
if ($json === false) {
    throw new Exception("JSON encoding failed: " . json_last_error_msg());
}

echo $json;

} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
}