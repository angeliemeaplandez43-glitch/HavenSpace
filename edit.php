<?php
include 'connect.php';

if (isset($_GET['UserID'])) {
    $UserID = $_GET['UserID'];

    // Fetch user data
    $stmt = $conn->prepare("SELECT * FROM users WHERE UserID = ?");
    $stmt->bind_param("i", $UserID);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
}

if (isset($_POST['update'])) {
    $UserID = $_POST['UserID'] ?? null;
    $username = $_POST['username'] ?? '';
    $fname = $_POST['fname'] ?? '';
    $lname = $_POST['lname'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $usertype = $_POST['usertype'] ?? '';
    $property_type = $_POST['value-radio'] ?? '';

    if (!$UserID) {
        die("Invalid UserID.");
    }

    // Check if a new password is provided
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, fname=?, lname=?, email=?, password=?, usertype=?, property_type=? WHERE UserID=?");
        $stmt->bind_param("sssssssi", $username, $fname, $lname, $email, $hashedPassword, $usertype, $property_type, $UserID);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, fname=?, lname=?, email=?, usertype=?, property_type=? WHERE UserID=?");
        $stmt->bind_param("ssssssi", $username, $fname, $lname, $email, $usertype, $property_type, $UserID);
    }

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header("Location: BoardlinkerAdmin.php");
            exit;
        } else {
            echo "No changes made.";
        }
    } else {
        die("Error updating user: " . $stmt->error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="All.Styles/admin.css">
    <title>Edit User</title>
</head>

<body>
    <div class="User-container">


        <form method="POST" action="edit.php" class="f2">
            <input type="hidden" name="UserID" value="<?php echo htmlspecialchars($user['UserID'] ?? ''); ?>">

            <input type="text" name="username" placeholder="User Name" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
            <input type="text" name="fname" placeholder="First Name" value="<?php echo htmlspecialchars($user['fname'] ?? ''); ?>" required>
            <input type="text" name="lname" placeholder="Last Name" value="<?php echo htmlspecialchars($user['lname'] ?? ''); ?>" required>
            <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
            <input type="password" name="password" placeholder="New Password (leave blank to keep current)">
            <input type="text" name="usertype" placeholder="Account Role" value="<?php echo htmlspecialchars($user['usertype'] ?? ''); ?>" required>

            <hr>
            <div class="radio-input">
                <label>
                    <input type="radio" name="value-radio" value="Renter" <?php if (isset($user['property_type']) && $user['property_type'] == "Renter") echo "checked"; ?>>
                    <span>Renter</span>
                </label>
                <label>
                    <input type="radio" name="value-radio" value="Property Owner" <?php if (isset($user['property_type']) && $user['property_type'] == "Property Owner") echo "checked"; ?>>
                    <span>Property Owner</span>
                </label>
                <div class="selection"></div>
            </div>
            <span id="radio_input_error" style="color: rgb(220, 0, 0); display: none;" class="error-message"></span>

            <button
                type="submit"
                name="update"
                class="px-6 py-3 bg-violet-600 hover:bg-violet-700 text-white font-medium rounded-lg shadow-md hover:shadow-lg transition-all duration-300 ease-in-out transform hover:-translate-y-1 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-opacity-50">
                <span class="flex items-center justify-center space-x-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />
                    </svg>
                    <span>Update User</span>
                </span>
            </button>

        </form>
    </div>
</body>

</html>