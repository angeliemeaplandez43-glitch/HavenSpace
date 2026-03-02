<?php
header("Access-Control-Allow-Origin: *"); // Allow CORS
header("Content-Type: application/json");

// ✅ Check if 'delete' parameter exists
if (!isset($_GET["delete"]) || empty($_GET["delete"])) {
    echo json_encode(["status" => "error", "message" => "No ID provideddddddd"]);
    exit; // Stop script execution
}

$id = intval($_GET["delete"]); // Get the ID and make sure it's an integer

include 'connect.php';

// Delete the user from the database
$sql = "DELETE FROM users WHERE UserID = $id";
if ($conn->query($sql) === TRUE) {
    
} else {
    echo json_encode(["status" => "error", "message" => "Error deleting user: " . $conn->error]);
}

$conn->close();
?>
