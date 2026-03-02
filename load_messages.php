<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];

// Fetch distinct chat contacts
$chatUsers = [];
$sql = "SELECT DISTINCT u.UserID, u.fname, u.lname, u.photo_path
        FROM messages m
        JOIN users u ON (m.sender_id = u.UserID OR m.receiver_id = u.UserID)
        WHERE (m.sender_id = ? OR m.receiver_id = ?)
          AND u.UserID != ?
        ORDER BY m.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $chatUsers[] = $row;
}

$stmt->close();

// Output HTML for each user
if (empty($chatUsers)) {
    echo '<p class="text-center text-gray-400">No messages yet</p>';
} else {
    foreach ($chatUsers as $u) {
        $photo = !empty($u['photo_path']) ? $u['photo_path'] : 'default.png';
        echo '<div class="user flex items-center gap-2 p-2 hover:bg-gray-700 cursor-pointer" data-userid="'.$u['UserID'].'">';
        echo '<img src="'.htmlspecialchars($photo).'" class="w-8 h-8 rounded-full">';
        echo '<span class="text-white">'.htmlspecialchars($u['fname'].' '.$u['lname']).'</span>';
        echo '</div>';
    }
}
?>