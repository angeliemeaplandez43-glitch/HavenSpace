<?php

/*process sa pag connect sa database*/

$_Server = "localhost:3306";  // Change port if needed
$_User = "root";
$_DBpass = "";
$_DBname = "havenspace_db";

try {
    $conn = new mysqli($_Server, $_User, $_DBpass, $_DBname);
    
    
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}

return $conn; 
?>


