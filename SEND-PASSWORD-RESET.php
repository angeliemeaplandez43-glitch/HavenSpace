<?php
date_default_timezone_set('Asia/Manila');
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$email = $_POST["email"] ?? '';

if (empty($email)) {
    die("Email is required.");
}

$TOKEN = bin2hex(random_bytes(16));
$TOKEN_HASH = hash("sha256", $TOKEN);
$expiry = date("Y-m-d H:i:s", time() + 60 * 60); // 1 hour expiry

$mysqli = require __DIR__ . "/connect.php";

$sql = "UPDATE users SET reset_token_hash = ?, reset_token_expires = ? WHERE email = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("sss", $TOKEN_HASH, $expiry, $email);
$stmt->execute();

if ($mysqli->affected_rows > 0) {
    $mail = require __DIR__ . "/mailer.php";
    $mail->setFrom('havenspacee.ph@gmail.com', 'HavenSpace');
    $mail->addAddress($email);
    $mail->Subject = "Password Reset";
    
    $resetLink = "http://localhost/HavenSpace/reset-password.php?token=$TOKEN";
    $mail->isHTML(true);
    $mail->Body = "To reset your password, click this link: <a href='$resetLink'>Reset Password</a>";

    try {
        $mail->send();
        echo "Password reset link sent to your email.";
    } catch (Exception $e) {
        echo "Message could not be sent. Mailer error: {$mail->ErrorInfo}";
    }
} else {
    echo "No user found with that email address.";
}
?>
