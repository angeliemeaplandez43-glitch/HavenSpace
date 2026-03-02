<?php
session_start();
include_once "connect.php";


$outgoing_id = $_SESSION['user_id'];
$searchTerm = mysqli_real_escape_string($conn, $_POST['searchTerm']);

$sql = "SELECT * FROM users WHERE NOT Unique_id = {$outgoing_id} AND (fname LIKE '%{$searchTerm}%' OR lname LIKE '%{$searchTerm}%') ";
$output = "";
$query = mysqli_query($conn, $sql);

if(mysqli_num_rows($query) > 0){
    include_once "dtadata.php";
} else {
    $output .= 'No user found related to your search term';
}
echo $output;
?>
