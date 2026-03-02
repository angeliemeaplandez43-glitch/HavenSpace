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
// DELETE POST
// =============================
if (isset($_POST['delete_post'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("Invalid CSRF token");
    $post_id = intval($_POST['post_id']);
    $stmt = $conn->prepare("DELETE FROM posttable WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $stmt->close();
    header("Location: BoardlinkerAdmin.php");
    exit();
}

// =============================
// DELETE USER
// =============================
if (isset($_POST['delete_user'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("Invalid CSRF token");
    $user_id = intval($_POST['user_id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE UserID = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: BoardlinkerAdmin.php");
    exit();
}

// =============================
// SEARCH
// =============================
$post_search = $_GET['post_search'] ?? "";
$user_search = $_GET['user_search'] ?? "";
$usertype_filter = $_GET['usertype'] ?? "ALL"; // ALL / OWNER / RENTER

// =============================
// SORTING
// =============================
$valid_post_sort = ['title','roomLocation','price','fname'];
$post_sort = in_array($_GET['post_sort'] ?? '', $valid_post_sort) ? $_GET['post_sort'] : 'post_id';
$post_order = ($_GET['post_order'] ?? '') === 'desc' ? 'DESC' : 'ASC';

$valid_user_sort = ['fname','username','usertype'];
$user_sort = in_array($_GET['user_sort'] ?? '', $valid_user_sort) ? $_GET['user_sort'] : 'UserID';
$user_order = ($_GET['user_order'] ?? '') === 'desc' ? 'DESC' : 'ASC';

// =============================
// STATS
// =============================
$stats = [];
$result = $conn->query("SELECT COUNT(*) as total FROM posttable");
$stats['posts'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM users");
$stats['users'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE usertype='OWNER'");
$stats['owners'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE usertype='RENTER'");
$stats['renters'] = $result->fetch_assoc()['total'];

// =============================
// FETCH POSTS WITH PAGINATION
// =============================
$post_limit = 5;
$post_page = intval($_GET['post_page'] ?? 1);
$post_offset = ($post_page - 1) * $post_limit;

$stmt = $conn->prepare("
    SELECT p.post_id, p.title, p.roomLocation, p.price, u.fname
    FROM posttable p
    JOIN users u ON p.UserID = u.UserID
    WHERE p.title LIKE ?
    ORDER BY $post_sort $post_order
    LIMIT ? OFFSET ?
");
$search_param = "%$post_search%";
$stmt->bind_param("sii", $search_param, $post_limit, $post_offset);
$stmt->execute();
$posts = $stmt->get_result();
$stmt->close();

// POST total pages
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM posttable WHERE title LIKE ?");
$stmt->bind_param("s", $search_param);
$stmt->execute();
$result = $stmt->get_result();
$total_post_pages = ceil($result->fetch_assoc()['total'] / $post_limit);
$stmt->close();

// =============================
// FETCH USERS WITH PAGINATION
// =============================
$user_limit = 5;
$user_page = intval($_GET['user_page'] ?? 1);
$user_offset = ($user_page - 1) * $user_limit;

$user_query = "SELECT UserID, fname, username, usertype FROM users WHERE fname LIKE ?";
$params = ["%$user_search%"];
$types = "s";

if ($usertype_filter !== "ALL") {
    $user_query .= " AND usertype = ?";
    $params[] = $usertype_filter;
    $types .= "s";
}

$user_query .= " ORDER BY $user_sort $user_order LIMIT ? OFFSET ?";
$params[] = $user_limit;
$params[] = $user_offset;
$types .= "ii";

$stmt = $conn->prepare($user_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();

// USER total pages
$count_query = "SELECT COUNT(*) as total FROM users WHERE fname LIKE ?";
$params_count = ["%$user_search%"];
$types_count = "s";
if ($usertype_filter !== "ALL") {
    $count_query .= " AND usertype = ?";
    $params_count[] = $usertype_filter;
    $types_count .= "s";
}
$stmt = $conn->prepare($count_query);
$stmt->bind_param($types_count, ...$params_count);
$stmt->execute();
$result = $stmt->get_result();
$total_user_pages = ceil($result->fetch_assoc()['total'] / $user_limit);
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<title>Boardlinker Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">

<!-- SIDEBAR -->
<div class="w-64 bg-gray-900 text-white p-6">
<h2 class="text-2xl font-bold mb-6">HavenSpace Admin</h2>
<ul class="space-y-4">
<li><a href="#dashboard" class="block hover:text-yellow-400">Dashboard</a></li>
<li><a href="#posts" class="block hover:text-yellow-400">Manage Posts</a></li>
<li><a href="#users" class="block hover:text-yellow-400">Manage Users</a></li>
<li><a href="logout.php" class="block text-red-400">Logout</a></li>
</ul>
</div>

<!-- MAIN CONTENT -->
<div class="flex-1 p-8">

<h1 class="text-3xl font-bold mb-6" id="dashboard">Admin Dashboard</h1>

<!-- STATS -->
<div class="grid grid-cols-4 gap-4 mb-6">
<?php foreach ($stats as $key => $value): ?>
<div class="bg-white p-4 shadow rounded">
<h3 class="text-gray-500"><?= ucfirst($key) ?></h3>
<p class="text-2xl font-bold"><?= $value ?></p>
</div>
<?php endforeach; ?>
</div>

<!-- POSTS SECTION -->
<section id="posts" class="mb-10">
<h2 class="text-2xl font-bold mb-4">Manage Posts</h2>

<form method="GET" class="mb-4 flex space-x-2">
<input type="text" name="post_search" value="<?= htmlspecialchars($post_search) ?>" placeholder="Search posts..." class="border p-2 rounded flex-1">
<button class="bg-blue-500 text-white px-4 py-2 rounded">Search</button>
</form>

<div class="bg-white shadow rounded overflow-x-auto">
<table class="w-full">
<tr class="bg-gray-200">
<th class="p-3">
<a href="?post_search=<?= $post_search ?>&post_sort=title&post_order=<?= ($post_sort=='title' && $post_order=='ASC')?'desc':'asc' ?>">Title</a>
</th>
<th class="p-3">
<a href="?post_search=<?= $post_search ?>&post_sort=roomLocation&post_order=<?= ($post_sort=='roomLocation' && $post_order=='ASC')?'desc':'asc' ?>">Location</a>
</th>
<th class="p-3">
<a href="?post_search=<?= $post_search ?>&post_sort=price&post_order=<?= ($post_sort=='price' && $post_order=='ASC')?'desc':'asc' ?>">Price</a>
</th>
<th class="p-3">
<a href="?post_search=<?= $post_search ?>&post_sort=fname&post_order=<?= ($post_sort=='fname' && $post_order=='ASC')?'desc':'asc' ?>">Owner</a>
</th>
<th class="p-3">Action</th>
</tr>

<?php while ($row = $posts->fetch_assoc()): ?>
<tr class="border-b">
<td class="p-3"><?= htmlspecialchars($row['title']) ?></td>
<td class="p-3"><?= htmlspecialchars($row['roomLocation']) ?></td>
<td class="p-3">₱<?= htmlspecialchars($row['price']) ?></td>
<td class="p-3"><?= htmlspecialchars($row['fname']) ?></td>
<td class="p-3 flex space-x-2">
<a href="editPost.php?id=<?= $row['post_id'] ?>" class="bg-yellow-500 text-white px-3 py-1 rounded">Edit</a>
<form method="POST">
<input type="hidden" name="post_id" value="<?= $row['post_id'] ?>">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<button name="delete_post" class="bg-red-500 text-white px-3 py-1 rounded">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>

<!-- POST PAGINATION -->
<div class="mt-4 space-x-2">
<?php for ($i=1;$i<=$total_post_pages;$i++): ?>
<a href="?post_search=<?= $post_search ?>&post_sort=<?= $post_sort ?>&post_order=<?= $post_order ?>&post_page=<?= $i ?>" class="px-3 py-1 border rounded <?= ($i==$post_page)?'bg-gray-300':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</section>

<!-- USERS SECTION -->
<section id="users">
<h2 class="text-2xl font-bold mb-4">Manage Users</h2>

<div class="mb-4 flex space-x-2">
<form method="GET" class="flex space-x-2 flex-1">
<input type="text" name="user_search" value="<?= htmlspecialchars($user_search) ?>" placeholder="Search users..." class="border p-2 rounded flex-1">
<input type="hidden" name="usertype" value="<?= $usertype_filter ?>">
<button class="bg-blue-500 text-white px-4 py-2 rounded">Search</button>
</form>

<div class="flex space-x-2">
<a href="?usertype=ALL" class="px-3 py-1 border rounded <?= $usertype_filter==='ALL'?'bg-gray-300':'' ?>">All</a>
<a href="?usertype=OWNER" class="px-3 py-1 border rounded <?= $usertype_filter==='OWNER'?'bg-gray-300':'' ?>">Owners</a>
<a href="?usertype=RENTER" class="px-3 py-1 border rounded <?= $usertype_filter==='RENTER'?'bg-gray-300':'' ?>">Renters</a>
</div>
</div>

<div class="bg-white shadow rounded overflow-x-auto">
<table class="w-full">
<tr class="bg-gray-200">
<th class="p-3">
<a href="?usertype=<?= $usertype_filter ?>&user_sort=fname&user_order=<?= ($user_sort=='fname' && $user_order=='ASC')?'desc':'asc' ?>">Name</a>
</th>
<th class="p-3">
<a href="?usertype=<?= $usertype_filter ?>&user_sort=username&user_order=<?= ($user_sort=='username' && $user_order=='ASC')?'desc':'asc' ?>">Username</a>
</th>
<th class="p-3">
<a href="?usertype=<?= $usertype_filter ?>&user_sort=usertype&user_order=<?= ($user_sort=='usertype' && $user_order=='ASC')?'desc':'asc' ?>">User Type</a>
</th>
<th class="p-3">Action</th>
</tr>

<?php while ($row = $users->fetch_assoc()): ?>
<tr class="border-b">
<td class="p-3"><?= htmlspecialchars($row['fname']) ?></td>
<td class="p-3"><?= htmlspecialchars($row['username']) ?></td>
<td class="p-3"><?= $row['usertype'] ?></td>
<td class="p-3 flex space-x-2">
<a href="editUser.php?id=<?= $row['UserID'] ?>" class="bg-yellow-500 text-white px-3 py-1 rounded">Edit</a>
<form method="POST">
<input type="hidden" name="user_id" value="<?= $row['UserID'] ?>">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<button name="delete_user" class="bg-red-500 text-white px-3 py-1 rounded">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>

<!-- USER PAGINATION -->
<div class="mt-4 space-x-2">
<?php for ($i=1;$i<=$total_user_pages;$i++): ?>
<a href="?user_search=<?= $user_search ?>&usertype=<?= $usertype_filter ?>&user_sort=<?= $user_sort ?>&user_order=<?= $user_order ?>&user_page=<?= $i ?>" class="px-3 py-1 border rounded <?= ($i==$user_page)?'bg-gray-300':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</section>

</div>
</div>
</body>
</html>