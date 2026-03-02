<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;


require __DIR__ . "/vendor/autoload.php";

$mail = new PHPMailer(true);



$mail->isSMTP();
$mail->SMTPAuth = true;


$mail->SMTPSecure = "tls";
$mail->Host = 'smtp.gmail.com';                 
$mail->Port = 465;                              
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
$mail->SMTPAuth = true;                        
$mail->Username = 'havenspacee.ph@gmail.com';     
$mail->Password = 'havenspace2026'; 



$mail->isHTML(true);

return $mail;



?>