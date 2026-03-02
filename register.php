<?php
session_start();
include("connect.php");

if ($_SERVER["REQUEST_METHOD"] == 'POST') {
    // Sanitize inputs
    $fname = filter_input(INPUT_POST, 'fname', FILTER_SANITIZE_SPECIAL_CHARS);
    $lname = filter_input(INPUT_POST, 'lname', FILTER_SANITIZE_SPECIAL_CHARS);
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $property_type = filter_input(INPUT_POST, 'value-radio', FILTER_SANITIZE_SPECIAL_CHARS);
    $ran_id = rand(time(), 100000000);
    $status = "Active now";

    // Validate required fields
    if (empty($fname) || empty($lname) || empty($username) || empty($email) || empty($property_type) || empty($_POST['password'])) {
        header("Location: register1.php?error=missing_fields");
        exit();
    }

    $password = $_POST['password'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // CHECK IF EMAIL ALREADY EXISTS
    $check_email = $conn->prepare("SELECT UserID FROM users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $check_email->store_result();
    
    if ($check_email->num_rows > 0) {
        // Email already exists - redirect with error
        header("Location: register1.php?error=email_exists");
        exit();
    }
    $check_email->close();

    // Handle file upload
    $target_dir = "profile/"; // Make sure this folder exists and is writable
    
    // Check if file was uploaded
    if (!isset($_FILES["user_photo"]) || $_FILES["user_photo"]["error"] != 0) {
        header("Location: register1.php?error=photo_required");
        exit();
    }
    
    $image_name = basename($_FILES["user_photo"]["name"]);
    $target_file = $target_dir . time() . "_" . $image_name; // Unique filename

    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed = array("jpg", "jpeg", "png", "gif");

    if (!in_array($imageFileType, $allowed)) {
        header("Location: register1.php?error=invalid_file");
        exit();
    }

    // Check file size (limit to 5MB)
    if ($_FILES["user_photo"]["size"] > 5 * 1024 * 1024) {
        header("Location: register1.php?error=file_too_large");
        exit();
    }

    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (move_uploaded_file($_FILES["user_photo"]["tmp_name"], $target_file)) {
        // Insert with image path
        $stmt = $conn->prepare("INSERT INTO users (fname, status, unique_id, lname, username, email, password, property_type, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissssss", $fname, $status, $ran_id, $lname, $username, $email, $hashed_password, $property_type, $target_file);
        
        if ($stmt->execute()) {
            // Registration successful
            header("Location: index.php?success=registered");
            exit();
        } else {
            // Registration failed
            header("Location: register1.php?error=registration_failed");
            exit();
        }
        $stmt->close();
    } else {
        header("Location: register1.php?error=file_upload");
        exit();
    }
} else {
    // Not a POST request
    header("Location: register1.php");
    exit();
}
?>