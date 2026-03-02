<?php
include 'connect.php';
header("Access-Control-Allow-Origin: *"); // Allow CORS
header("Content-Type: application/json");

// Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("Received POST data: " . print_r($_POST, true));
}

// Create User
if (isset($_POST['create'])) {
    $username = $_POST['username'] ?? '';
    $fname = $_POST['fname'] ?? '';
    $lname = $_POST['lname'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = isset($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : '';
    $property_type = $_POST['value-radio'] ?? '';

    if (!empty($username) && !empty($fname) && !empty($lname) && !empty($email) && !empty($password) && !empty($property_type)) {
        $stmt = $conn->prepare("INSERT INTO users (fname, lname, username, email, password, property_type) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $fname, $lname, $username, $email, $password, $property_type);
        if ($stmt->execute()) {
            
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Error: Missing required fields.";
    }
}

// Read Users
$result = $conn->query("SELECT * FROM users");
$users = $result->fetch_all(MYSQLI_ASSOC);

// Update User
if (isset($_POST['update'])) {
    $UserID = $_POST['UserID'];
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $usertype = $_POST['usertype'];

    $stmt = $conn->prepare("UPDATE users SET fname = ?, lname = ?, email = ?, password = ?, usertype = ? WHERE UserID = ?");
    $stmt->bind_param("sssssi", $fname, $lname, $email, $password, $usertype, $UserID);
    $stmt->execute();
    $stmt->close();
}

// Delete User
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]); // Get the ID

    // Connect to Database
    $conn = new mysqli("localhost", "root", "", "your_database");

    if ($conn->connect_error) {
        die(json_encode(["status" => "error", "message" => "Database connection failed"]));
    }

    // Delete the user from database
    $sql = "DELETE FROM users WHERE UserID = $id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "User deleted successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error deleting user: " . $conn->error]);
    }

    $conn->close();
} 
    

?>


