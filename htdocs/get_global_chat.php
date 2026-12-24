<?php
/**
 * get_global_chat.php
 * Real-time data fetcher for the Neural Network Hub
 * Fetches the latest 50 signals and orders them chronologically.
 */
include 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Login required']); exit; }

// 1. Ensure database connection is active
if (!$conn) {
    http_response_code(500);
    echo json_encode(["error" => "Database link offline"]);
    exit();
}

// 2. Tactical Query: Fetch LATEST 50 signals (ordered by ID descending to get newest)
$sql = "SELECT gc.*, u.username FROM global_chat gc 
        JOIN users u ON gc.user_id = u.id 
        WHERE u.is_banned=0 AND ".fpVisible('u.id')." ORDER BY gc.id DESC LIMIT 50";

$res = mysqli_query($conn, $sql);
$messages = [];

// 3. Process Result with Safety Checks
if ($res) {
    while($row = mysqli_fetch_assoc($res)) {
        $messages[] = [
            'user_id'  => $row['user_id'],
            'username' => htmlspecialchars($row['username']),
            'message'  => htmlspecialchars($row['message']),
            'time'     => date('H:i', strtotime($row['created_at']))
        ];
    }
    
    // 4. Reverse the array so the messages appear in chronological order (Oldest to Newest) for the UI
    $messages = array_reverse($messages);
    
} else {
    // If the table 'global_chat' doesn't exist or there is a syntax error
    http_response_code(404);
    echo json_encode(["error" => "Community chat unavailable"]);
    exit();
}

// 5. Transmit JSON data to dashboard
echo json_encode($messages);
