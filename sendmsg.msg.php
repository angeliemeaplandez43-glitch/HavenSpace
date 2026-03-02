<?php
session_start();
include_once "connect.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Not logged in']));
}

$incoming_id = filter_input(INPUT_POST, 'incoming_id', FILTER_VALIDATE_INT);
$message = trim(filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING));

if (!$incoming_id || empty($message)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid message data']));
}

// Check incoming user exists
$stmt_check = $conn->prepare("SELECT COUNT(*) FROM users WHERE UserID = ?");
$stmt_check->bind_param("i", $incoming_id);
$stmt_check->execute();
$stmt_check->bind_result($user_count);
$stmt_check->fetch();
$stmt_check->close();

if ($user_count === 0) {
    http_response_code(400);
    die(json_encode(['error' => 'Incoming user not found']));
}

try {
    // Insert message
    $stmt = $conn->prepare("INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $incoming_id, $_SESSION['user_id'], $message);
    $stmt->execute();
    $stmt->close();

    // Fetch sender's full name
    $stmt_name = $conn->prepare("SELECT fname, lname FROM users WHERE UserID = ?");
    $stmt_name->bind_param("i", $_SESSION['user_id']);
    $stmt_name->execute();
    $stmt_name->bind_result($fname, $lname);
    $stmt_name->fetch();
    $sender_name = $fname . ' ' . $lname;
    $stmt_name->close();

    // Create notification
    $notifMsg = "$sender_name sent you a new message! <a href='tach.php?user_id=".$_SESSION['user_id']."' class='text-violet-600 underline'>View Message</a>";
    $notifStmt = $conn->prepare("INSERT INTO notifications (UserID, message) VALUES (?, ?)");
    $notifStmt->bind_param("is", $incoming_id, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?>