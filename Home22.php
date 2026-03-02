<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("connect.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* =========================
   DELETE NOTIFICATION
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notif_id'])) {
    $notif_id = intval($_POST['delete_notif_id']);

    $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ? AND UserID = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* =========================
   GET NOTIFICATIONS
========================= */
$notifications = [];
$stmt = $conn->prepare("SELECT notification_id, message, created_at 
                        FROM notifications 
                        WHERE UserID = ? 
                        ORDER BY created_at DESC 
                        LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* =========================
   GET USER PROFILE
========================= */
$stmt = $conn->prepare("SELECT fname, lname, photo_path, usertype 
                        FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* =========================
   SEARCH + GET POSTS
========================= */
$posts = [];
$search = trim($_GET['search'] ?? '');

if (!empty($search)) {
    if (is_numeric($search)) {
        $stmt = $conn->prepare("SELECT posttable.*, users.fname, users.lname, postimage.image_path
                                FROM posttable
                                LEFT JOIN users ON posttable.UserID = users.UserID
                                LEFT JOIN postimage ON posttable.post_id = postimage.post_id
                                WHERE posttable.price <= ?
                                GROUP BY posttable.post_id
                                ORDER BY posttable.post_id DESC");
        $stmt->bind_param("i", $search);
    } else {
        $term = "%$search%";
        $stmt = $conn->prepare("SELECT posttable.*, users.fname, users.lname, postimage.image_path
                                FROM posttable
                                LEFT JOIN users ON posttable.UserID = users.UserID
                                LEFT JOIN postimage ON posttable.post_id = postimage.post_id
                                WHERE posttable.title LIKE ? 
                                   OR posttable.roomLocation LIKE ?
                                GROUP BY posttable.post_id
                                ORDER BY posttable.post_id DESC");
        $stmt->bind_param("ss", $term, $term);
    }
} else {
    $stmt = $conn->prepare("SELECT posttable.*, users.fname, users.lname, postimage.image_path
                            FROM posttable
                            LEFT JOIN users ON posttable.UserID = users.UserID
                            LEFT JOIN postimage ON posttable.post_id = postimage.post_id
                            GROUP BY posttable.post_id
                            ORDER BY posttable.post_id DESC");
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $post_id = $row['post_id'];

    if (!isset($posts[$post_id])) {
        $posts[$post_id] = [
            'title' => $row['title'],
            'post_id' => $post_id,
            'roomLocation' => $row['roomLocation'],
            'availability' => $row['availability'],
            'price' => $row['price'],
            'Max_occupants' => $row['Max_occupants'],
            'description' => $row['description'],
            'Near_landmark' => $row['Near_landmark'],
            'images' => []
        ];
    }

    if (!empty($row['image_path'])) {
        $posts[$post_id]['images'][] = $row['image_path'];
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home | HavenSpace</title>

<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<style>
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg,#0f0c29 0%,#302b63 50%,#24243e 100%);
    background-attachment: fixed;
    color: #f3f4f6;
}
.property-card {
    background: rgba(20,20,40,.8);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 16px;
    overflow: hidden;
    transition: .3s ease;
}
.property-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px -10px rgba(139,92,246,.3);
}
.property-image {
    height: 220px;
    object-fit: cover;
    width: 100%;
}
.btn-purple {
    background: linear-gradient(135deg,#7c3aed 0%,#6d28d9 100%);
}
</style>
</head>

<body class="pt-16">

<!-- NAVBAR -->
<nav class="fixed top-0 left-0 right-0 bg-[#0f0c29]/90 backdrop-blur-lg border-b border-purple-500/20 z-50">
<div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center">

<div class="flex items-center gap-2">
<img src="Logo/HSlogo.png" class="w-8 h-8">
<span class="text-xl font-bold">HavenSpace</span>
</div>

<div class="hidden md:flex items-center gap-6">

<form method="GET">
<input type="text" name="search"
value="<?= htmlspecialchars($search) ?>"
placeholder="Search properties..."
class="bg-black/40 border border-purple-500/30 px-4 py-2 rounded-xl text-sm">
</form>

<a href="home22.php" class="text-sm hover:text-purple-400">Home</a>

<!-- Notifications -->
<div x-data="{open:false}" class="relative">
<button @click="open=!open" class="relative text-sm hover:text-purple-400">
Notifications
<?php if(count($notifications)>0): ?>
<span class="absolute -top-2 -right-3 bg-red-500 text-xs px-1.5 rounded-full">
<?= count($notifications) ?>
</span>
<?php endif; ?>
</button>

<div x-show="open" @click.away="open=false"
class="absolute right-0 mt-3 w-72 bg-[#1f1f1f] rounded-lg shadow-lg p-3">
<?php if(empty($notifications)): ?>
<p class="text-gray-400 text-sm">No notifications</p>
<?php else: ?>
<?php foreach($notifications as $notif): ?>
<div class="border-b border-gray-700 py-2 text-sm">
<?= htmlspecialchars($notif['message']) ?>
<br>
<small class="text-gray-500">
<?= date('M j, Y g:i A',strtotime($notif['created_at'])) ?>
</small>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
</div>

<a href="LOGOUT.SESSION.php" class="text-sm text-red-400 hover:text-red-300">Logout</a>

<?php if(!empty($userData['photo_path'])): ?>
<img src="<?= htmlspecialchars($userData['photo_path']) ?>"
class="w-10 h-10 rounded-full border-2 border-purple-500">
<?php endif; ?>

</div>
</div>
</nav>

<!-- MAIN CONTENT -->
<main class="max-w-7xl mx-auto px-6 py-10">

<div class="mb-8">
<h1 class="text-2xl font-bold">
Welcome back, <?= htmlspecialchars($userData['fname']) ?>!
</h1>
<p class="text-gray-400">Find your perfect boarding space today.</p>
</div>

<h2 class="text-xl font-semibold mb-6">Available Properties</h2>

<?php if(empty($posts)): ?>
<p class="text-gray-400">No properties found.</p>
<?php else: ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<?php foreach($posts as $post): ?>
<div class="property-card">

<div class="relative">
<?php if(!empty($post['images'])): ?>
<img src="<?= htmlspecialchars($post['images'][0]) ?>"
class="property-image">
<?php endif; ?>

<div class="absolute top-4 right-4 bg-purple-600 px-3 py-1 rounded-lg text-sm font-bold">
₱<?= number_format($post['price'],0) ?>/mo
</div>
</div>

<div class="p-6">
<h3 class="text-lg font-semibold mb-2">
<?= htmlspecialchars($post['title']) ?>
</h3>

<p class="text-gray-400 text-sm mb-4">
<?= htmlspecialchars($post['roomLocation']) ?>
</p>

<div class="flex flex-wrap gap-2 mb-4 text-xs">
<span class="bg-purple-500/20 px-3 py-1 rounded-full">
<?= htmlspecialchars($post['availability']) ?>
</span>
<span class="bg-blue-500/20 px-3 py-1 rounded-full">
Max: <?= htmlspecialchars($post['Max_occupants']) ?>
</span>
</div>

<a href="post-details.2.php?id=<?= $post['post_id'] ?>"
class="btn-purple w-full py-3 rounded-xl text-center font-medium">
View Details
</a>

</div>
</div>
<?php endforeach; ?>
</div>

<?php endif; ?>

</main>

</body>
</html>