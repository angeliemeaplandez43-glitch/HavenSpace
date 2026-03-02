<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['user_id'])) {
    echo "Unauthorized access";
    exit;
}

$outgoing_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE UserID != {$outgoing_id} ORDER BY UserID DESC";
$query = mysqli_query($conn, $sql);

$output = "";

if (mysqli_num_rows($query) == 0) {
    $output .= "No users are available to chat";
} else {
   
    include "porperty.dtadata.php";
}
?>
