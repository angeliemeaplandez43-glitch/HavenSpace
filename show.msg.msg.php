<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['user_id'])) {
    die('Not logged in');
}

$current_user_id = $_SESSION['user_id'];
$other_user_id = (int)$_POST['incoming_id'];
if ($other_user_id <= 0) die('Invalid user ID');

$stmt = $conn->prepare("
    SELECT m.*, u.fname, u.lname, u.photo_path,
           CASE WHEN m.outgoing_msg_id = ? THEN 'outgoing' ELSE 'incoming' END AS message_type
    FROM messages m
    JOIN users u ON u.UserID = m.outgoing_msg_id
    WHERE (m.outgoing_msg_id = ? AND m.incoming_msg_id = ?)
       OR (m.outgoing_msg_id = ? AND m.incoming_msg_id = ?)
    ORDER BY m.msg_id ASC
");
$stmt->bind_param("iiiii",
    $current_user_id,
    $current_user_id, $other_user_id,
    $other_user_id, $current_user_id
);
$stmt->execute();
$result = $stmt->get_result();

$output = '';
while ($row = $result->fetch_assoc()) {
    if ($row['message_type'] === 'outgoing') {
        $output .= '<div class="self-end bg-purple-600 text-white p-2 my-1 max-w-xs rounded-xl break-words">'.htmlspecialchars($row['msg']).'</div>';
    } else {
        $output .= '<div class="flex items-start gap-2 my-1 max-w-xs">
                        <img src="'.htmlspecialchars($row['photo_path']).'" class="h-8 w-8 rounded-full object-cover">
                        <div class="bg-gray-700 text-white p-2 rounded-xl break-words">'.htmlspecialchars($row['msg']).'</div>
                    </div>';
    }
}

echo $output ?: '<div class="text-gray-400 italic">No messages yet. Start chatting!</div>';

$stmt->close();