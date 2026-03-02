<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) {
    header("location: index.php");
    exit();
}

$userID = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize input
    $title = filter_input(INPUT_POST, "roomName", FILTER_SANITIZE_SPECIAL_CHARS);
    $roomPrice = filter_input(INPUT_POST, "roomPrice", FILTER_SANITIZE_SPECIAL_CHARS);
    $roomLocation = filter_input(INPUT_POST, "roomLocation", FILTER_SANITIZE_SPECIAL_CHARS);
    $number = filter_input(INPUT_POST, "number", FILTER_SANITIZE_SPECIAL_CHARS);
    $availability = filter_input(INPUT_POST, "Availability", FILTER_SANITIZE_SPECIAL_CHARS);
    $roomDescription = filter_input(INPUT_POST, "roomDescription", FILTER_SANITIZE_SPECIAL_CHARS);
    $roomRules = filter_input(INPUT_POST, "rules", FILTER_SANITIZE_SPECIAL_CHARS);
    $landmark = filter_input(INPUT_POST, "Near_landmark", FILTER_SANITIZE_SPECIAL_CHARS);
    $maxOccupants = filter_input(INPUT_POST, "maxOccupants", FILTER_SANITIZE_NUMBER_INT);
    $genderPreference = filter_input(INPUT_POST, "genderPreference", FILTER_SANITIZE_SPECIAL_CHARS);
    $bathroomType = filter_input(INPUT_POST, "bathroomType", FILTER_SANITIZE_SPECIAL_CHARS);
    $amenities = isset($_POST['amenities']) 
        ? implode(", ", array_map('htmlspecialchars', $_POST['amenities'])) 
        : '';

    // Validate ENUM-like fields
    $validGenders = ['Male', 'Female', 'Any'];
    $validBathrooms = ['Private', 'Shared', 'Inside Room'];

    if (!in_array($genderPreference, $validGenders)) {
        die("Invalid gender preference selected.");
    }
    if (!in_array($bathroomType, $validBathrooms)) {
        die("Invalid bathroom type selected.");
    }

    // Insert post
    $stmt = $conn->prepare("INSERT INTO posttable 
        (title, description, rules, price, roomLocation, availability, contact, UserID, Near_landmark, Max_occupants, Gender_preference, Bathroom_type, amenities)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Statement preparation failed: " . $conn->error);
    }

    $stmt->bind_param("sssdsssisisss",
        $title,
        $roomDescription,
        $roomRules,
        $roomPrice,
        $roomLocation,
        $availability,
        $number,
        $userID,
        $landmark,
        $maxOccupants,
        $genderPreference,
        $bathroomType,
        $amenities
    );

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    $post_id = $conn->insert_id;
    $stmt->close();

    // Insert notification
    $notifMsg = "Your boarding house post \"$title\" has been successfully postted!";
    $notifStmt = $conn->prepare("INSERT INTO notifications (UserID, message) VALUES (?, ?)");
    $notifStmt->bind_param("is", $userID, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();

    // Handle images
    if (isset($_FILES['images'])) {
        $uploadDir = "uploads/";
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            $imageFileType = strtolower(pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION));
            $validExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($imageFileType, $validExtensions)) {
                continue;
            }

            $imagename = basename($_FILES['images']['name'][$key]);
            $uniquename = time() . "_" . $imagename;
            $targetpath = $uploadDir . $uniquename;

            if (move_uploaded_file($tmp_name, $targetpath)) {
                $imgstmt = $conn->prepare("INSERT INTO postimage (post_id, image_path) VALUES (?, ?)");
                $imgstmt->bind_param("is", $post_id, $targetpath);
                $imgstmt->execute();
                $imgstmt->close();
            }
        }
    }

    $conn->close();
    header("Location: Home.php");
    exit();
}
?>
