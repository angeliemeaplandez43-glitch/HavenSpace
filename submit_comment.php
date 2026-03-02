<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id']) || !isset($_POST['post_id']) || empty(trim($_POST['comment']))) {
    http_response_code(400);
    echo "Invalid input.";
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = (int)$_POST['post_id'];
$comment = trim($_POST['comment']);

$stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $post_id, $user_id, $comment);

$stmt->execute();


?>
