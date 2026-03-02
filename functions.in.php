<?php

$query = "SELECT * FROM users";
$result = mysqli_query($conn, $query);

$users = [];
if ($result) {
    $users = mysqli_fetch_all($result, MYSQLI_ASSOC);
}


?>