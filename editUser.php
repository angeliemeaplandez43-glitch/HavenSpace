<?php
session_start();
include("connect.php");

// =============================
// SECURITY CHECK
// =============================
if (!isset($_SESSION['user_id']) || $_SESSION['usertype'] !== 'ADMIN') {
    header("Location: index.php");
    exit();
}

// =============================
// CSRF TOKEN
// =============================
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =============================
// GET USER ID
// =============================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid user ID.");
}

$user_id = intval($_GET['id']);

// =============================
// FETCH USER DATA
// =============================
$stmt = $conn->prepare("SELECT * FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found.");
}

// =============================
// PROCESS FORM
// =============================
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    $fname = trim($_POST['fname']);
    $username = trim($_POST['username']);
    $usertype = $_POST['usertype'];

    if (empty($fname) || empty($username) || empty($usertype)) {
        $error_msg = "All fields are required.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET fname=?, username=?, usertype=? WHERE UserID=?");
        $stmt->bind_param("sssi", $fname, $username, $usertype, $user_id);
        if ($stmt->execute()) {
            $success_msg = "User updated successfully!";
            $user['fname'] = $fname;
            $user['username'] = $username;
            $user['usertype'] = $usertype;
        } else {
            $error_msg = "Failed to update user: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit User</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

<div class="max-w-2xl mx-auto bg-white p-6 shadow rounded">
<h2 class="text-2xl font-bold mb-4">Edit User</h2>

<?php if ($success_msg): ?>
<div class="bg-green-100 text-green-800 p-2 mb-4 rounded"><?= $success_msg ?></div>
<?php endif; ?>

<?php if ($error_msg): ?>
<div class="bg-red-100 text-red-800 p-2 mb-4 rounded"><?= $error_msg ?></div>
<?php endif; ?>

<form method="POST" class="space-y-4">

<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<div>
<label class="block font-semibold">Full Name</label>
<input type="text" name="fname" class="w-full border p-2 rounded" value="<?= htmlspecialchars($user['fname']) ?>" required>
</div>

<div>
<label class="block font-semibold">Username</label>
<input type="text" name="username" class="w-full border p-2 rounded" value="<?= htmlspecialchars($user['username']) ?>" required>
</div>

<div>
<label class="block font-semibold">User Type</label>
<select name="usertype" class="w-full border p-2 rounded" required>
    <option value="ADMIN" <?= $user['usertype'] === 'ADMIN' ? 'selected' : '' ?>>Admin</option>
    <option value="OWNER" <?= $user['usertype'] === 'OWNER' ? 'selected' : '' ?>>Owner</option>
    <option value="RENTER" <?= $user['usertype'] === 'RENTER' ? 'selected' : '' ?>>Renter</option>
</select>
</div>

<div class="flex justify-between">
<a href="BoardlinkerAdmin.php" class="bg-gray-500 text-white px-4 py-2 rounded">Back</a>
<button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Update User</button>
</div>

</form>
</div>
</body>
</html>