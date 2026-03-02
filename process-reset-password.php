<?php 
session_start();

if (!isset($_POST["token"])) {
    $_SESSION['error'] = "Token not provided.";
    header("Location: changepass.php");
    exit();
}


$TOKEN = $_POST["token"];
$TOKEN_HASH = hash("sha256", $TOKEN);

$mysqli = require __DIR__ . "/connect.php";

$sql = "SELECT * FROM users WHERE reset_token_hash = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $TOKEN_HASH);
$stmt->execute();

$result = $stmt->get_result();
$users = $result->fetch_assoc();

if ($users == null) {
    $_SESSION['error'] = "Invalid or missing token.";
    header("Location: ChangePasswordProcess.php");
    exit();
}

if (strtotime($users["reset_token_expires"]) <= time()) {
    $_SESSION['error'] = "Token is expired.";
    header("Location: ChangePasswordProcess.php");
    exit();
}

if (strlen($_POST["password"]) < 8) {
    $_SESSION['error'] = "Password must be at least 8 characters.";
    header("Location: ChangePasswordProcess.php");
    exit();
}

if (!preg_match("/[a-z]/i", $_POST["password"])) {
    $_SESSION['error'] = "Password must contain at least one letter.";
    header("Location: ChangePasswordProcess.php");
    exit();
}

if (!preg_match("/[0-9]/", $_POST["password"])) {
    $_SESSION['error'] = "Password must contain at least one number.";
    header("Location: ChangePasswordProcess.php");
    exit();
}

if ($_POST["password"] !== $_POST["password_confirmation"]) {
    $_SESSION['error'] = "Passwords must match.";
    header("Location: ChangePassswordProcess.php");
    exit();
}

$password = password_hash($_POST["password"], PASSWORD_DEFAULT);

$sql = "UPDATE users SET password = ?, reset_token_hash = NULL, reset_token_expires = NULL WHERE UserID = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ss", $password, $users["UserID"]);
$stmt->execute();

$_SESSION['success'] = "Password updated successfully. You can now login.";
header("Location: index.php");
exit();
?>
