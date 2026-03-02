<?php
date_default_timezone_set('Asia/Manila');



if (!isset($_GET["token"])) {
    die("Token is missing in the URL.");
}

$TOKEN = $_GET["token"];
$TOKEN_hash = hash("sha256", $TOKEN);

$mysqli = require __DIR__ . "/connect.php";

// Fetch user by token hash
$sql = "SELECT * FROM users WHERE reset_token_hash = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $TOKEN_hash);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("Token not found.");
}

// Check if token has expired
$current_time = time();
$token_expiry = strtotime($user["reset_token_expires"]);

if ($token_expiry <= $current_time) {
    die("Token has expired.");
}

session_start();
$_SESSION['token'] = $TOKEN;
header("Location:ChangePassswordProcess.php");
exit;
?>
