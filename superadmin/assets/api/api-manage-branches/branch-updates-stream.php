<?php
// Server-Sent Events (SSE) feed for branch updates
error_reporting(E_ALL);
ini_set('display_errors', 0); // do not send warnings to client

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

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
// Prevent PHP from timing out and allow client disconnect
set_time_limit(0);
ignore_user_abort(true);

if (!$db_found) {
    // Send an SSE comment so client doesn't treat response as HTML
    echo ": error - database configuration not found\n\n";
    // send debug paths as a comment (do not reveal sensitive info in production)
    foreach ($possible_paths as $p) {
        echo ": checked: {$p}\n";
    }
    echo "\n";
    flush();
    exit;
}

require_once $db_path;

// Turn off output buffering so events flush immediately
while (ob_get_level() > 0) { ob_end_flush(); }
ob_implicit_flush(true);

while (!connection_aborted()) {
    try {
        // Check for new branch events
        $sql = "SELECT * FROM branch_events 
                WHERE processed = 0 
                ORDER BY created_at ASC
                LIMIT 10";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while ($event = $result->fetch_assoc()) {
                // Format the event data
                $data = [
                    'type' => $event['event_type'],
                    'branchId' => $event['branch_id'],
                    'status' => $event['status'],
                    'staffCount' => $event['staff_count'],
                    'propertyCount' => $event['property_count']
                ];
                
                // Send the event
                echo "data: " . json_encode($data) . "\n\n";
                
                // Mark event as processed
                $update_sql = "UPDATE branch_events 
                             SET processed = 1, 
                                 processed_at = NOW() 
                             WHERE id = " . intval($event['id']);
                $conn->query($update_sql);
            }
        }
        
        // Flush the output buffer to ensure data is sent immediately
        @ob_flush();
        @flush();
        
        // Wait for a short period before checking again, break early if client disconnected
        $sleep = 2;
        for ($i = 0; $i < $sleep; $i++) {
            if (connection_aborted()) break 2;
            sleep(1);
        }
    } catch (Exception $e) {
        // Log error and continue
        error_log("Branch updates stream error: " . $e->getMessage());
        sleep(5); // Wait longer on error before retrying
    }
}