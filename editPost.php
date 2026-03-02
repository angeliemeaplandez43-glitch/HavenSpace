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
// GET POST ID
// =============================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid post ID.");
}

$post_id = intval($_GET['id']);

// =============================
// FETCH POST DATA
// =============================
$stmt = $conn->prepare("SELECT * FROM posttable WHERE post_id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    die("Post not found.");
}

// =============================
// PROCESS FORM SUBMISSION
// =============================
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    // Sanitize inputs
    $title = trim($_POST['title']);
    $location = trim($_POST['roomLocation']);
    $price = floatval($_POST['price']);

    if (empty($title) || empty($location) || $price <= 0) {
        $error_msg = "All fields are required and price must be positive.";
    } else {
        $stmt = $conn->prepare("UPDATE posttable SET title=?, roomLocation=?, price=? WHERE post_id=?");
        $stmt->bind_param("ssdi", $title, $location, $price, $post_id);
        if ($stmt->execute()) {
            $success_msg = "Post updated successfully!";
            // Refresh post data
            $post['title'] = $title;
            $post['roomLocation'] = $location;
            $post['price'] = $price;
        } else {
            $error_msg = "Failed to update post: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Post</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

<div class="max-w-2xl mx-auto bg-white p-6 shadow rounded">
<h2 class="text-2xl font-bold mb-4">Edit Boarding House Post</h2>

<?php if ($success_msg): ?>
<div class="bg-green-100 text-green-800 p-2 mb-4 rounded"><?= $success_msg ?></div>
<?php endif; ?>

<?php if ($error_msg): ?>
<div class="bg-red-100 text-red-800 p-2 mb-4 rounded"><?= $error_msg ?></div>
<?php endif; ?>

<form method="POST" class="space-y-4">

<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<div>
<label class="block font-semibold">Title</label>
<input type="text" name="title" class="w-full border p-2 rounded" value="<?= htmlspecialchars($post['title']) ?>" required>
</div>

<div>
<label class="block font-semibold">Location</label>
<input type="text" name="roomLocation" class="w-full border p-2 rounded" value="<?= htmlspecialchars($post['roomLocation']) ?>" required>
</div>

<div>
<label class="block font-semibold">Price</label>
<input type="number" step="0.01" name="price" class="w-full border p-2 rounded" value="<?= htmlspecialchars($post['price']) ?>" required>
</div>

<div class="flex justify-between">
<a href="BoardlinkerAdmin.php" class="bg-gray-500 text-white px-4 py-2 rounded">Back</a>
<button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Update Post</button>
</div>

</form>
</div>
</body>
</html>