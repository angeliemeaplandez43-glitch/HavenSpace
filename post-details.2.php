<?php
session_start();
include("connect.php");

if (!isset($_SESSION['UserID']) && !isset($_SESSION['user_id'])) {
    header("location: index.php");
    exit();
}

$logged_in_user_id = $_SESSION['UserID'] ?? $_SESSION['user_id'];

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($post_id <= 0) {
    header("location: home22.php");
    exit();
}

$sql = "SELECT posttable.*, users.fname, users.lname, users.email 
        FROM posttable 
        LEFT JOIN users ON posttable.UserID = users.UserID 
        WHERE posttable.post_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();
$post = $result->fetch_assoc();
$stmt->close();

if (!$post) {
    header("location: home22.php");
    exit();
}

$image_sql = "SELECT image_path FROM postimage WHERE post_id = ?";
$stmt = $conn->prepare($image_sql);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$image_result = $stmt->get_result();
$images = [];
while ($row = $image_result->fetch_assoc()) {
    $images[] = $row['image_path'];
}
$stmt->close();

$main_image = $images[0] ?? null;
$thumbnails = array_slice($images, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($post['title']); ?> | HavenSpace</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="bg-gradient-to-br from-gray-900 via-purple-900 to-indigo-900 text-gray-100 min-h-screen">

<!-- NAVBAR -->
<nav class="fixed top-0 w-full backdrop-blur-md bg-black/60 border-b border-purple-700 z-50">
    <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-3">
        <div class="flex items-center gap-2">
            <img src="Logo/HSlogo.png" class="h-8 w-8" />
            <span class="text-xl font-bold text-purple-400">HavenSpace</span>
        </div>
        <a href="home22.php" class="px-4 py-2 bg-purple-600 rounded-lg hover:bg-purple-500 transition">Home</a>
    </div>
</nav>

<main class="pt-28 max-w-6xl mx-auto px-6 pb-16">

<div class="bg-black/60 rounded-2xl p-6 sm:p-10 shadow-xl">

    <!-- Back -->
    <a href="home22.php" class="text-purple-400 hover:text-purple-200 transition inline-flex items-center mb-6">
        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
    </a>

    <!-- Title -->
    <h1 class="text-4xl font-bold text-purple-400 mb-2">
        <?php echo htmlspecialchars($post['title']); ?>
    </h1>

    <p class="text-gray-300 mb-6 flex items-center">
        <i class="fas fa-map-marker-alt text-purple-400 mr-2"></i>
        <?php echo htmlspecialchars($post['roomLocation']); ?>
    </p>

    <!-- Image -->
    <?php if ($main_image): ?>
    <div class="aspect-video rounded-xl overflow-hidden mb-6 shadow-lg">
        <img src="<?php echo htmlspecialchars($main_image); ?>"
             class="w-full h-full object-cover cursor-pointer hover:scale-105 transition duration-300"
             onclick="openModal('<?php echo htmlspecialchars($main_image); ?>')">
    </div>
    <?php endif; ?>

    <!-- Status -->
    <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold mb-6
        <?php echo $post['availability']=='Available'?'bg-green-100 text-green-800':'bg-red-100 text-red-800'; ?>">
        <i class="fas fa-circle mr-2 text-xs"></i>
        <?php echo htmlspecialchars($post['availability']); ?>
    </span>

    <!-- Description -->
    <div class="mb-8">
        <h2 class="text-xl font-semibold text-purple-400 mb-3">
            <i class="fas fa-align-left mr-2"></i>Description
        </h2>
        <div class="bg-gray-800 p-6 rounded-lg">
            <?php echo nl2br(htmlspecialchars($post['description'])); ?>
        </div>
    </div>

    <!-- Amenities -->
    <?php if(!empty($post['amenities'])): ?>
    <div class="mb-8">
        <h2 class="text-xl font-semibold text-purple-400 mb-3">
            <i class="fas fa-star mr-2"></i>Amenities
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            <?php foreach(explode(', ', $post['amenities']) as $amenity): ?>
            <div class="bg-purple-100 text-gray-900 p-3 rounded-lg flex items-center">
                <i class="fas fa-check text-purple-500 mr-2"></i>
                <?php echo htmlspecialchars($amenity); ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Contact -->
    <div class="mb-8">
        <h2 class="text-xl font-semibold text-purple-400 mb-3">
            <i class="fas fa-address-card mr-2"></i>Contact
        </h2>
        <div class="bg-gray-800 p-6 rounded-lg flex flex-col md:flex-row justify-between gap-4">
            <div>
                <div class="text-sm text-gray-400">Posted By</div>
                <div class="font-medium"><?php echo htmlspecialchars($post['fname'].' '.$post['lname']); ?></div>
            </div>
            <?php if(!empty($post['email'])): ?>
            <div>
                <div class="text-sm text-gray-400">Email</div>
                <div class="font-medium"><?php echo htmlspecialchars($post['email']); ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

        <?php if($logged_in_user_id == $post['UserID']): ?>
        <a href="edit.php?id=<?php echo $post_id; ?>"
           class="px-6 py-3 bg-purple-600 rounded-lg hover:bg-purple-700 transition">
           <i class="fas fa-edit mr-2"></i>Edit Post
        </a>
        <?php endif; ?>
    </div>
<!-- Direct Message / Contact Owner -->
<div class="flex flex-col md:flex-row md:items-center md:justify-between bg-black/60 p-4 rounded-2xl shadow-lg border border-purple-700 mb-6">
    
    <!-- Start Conversation -->
    <a href="tach.php?user_id=<?= $post['UserID'] ?>"
       class="text-lg text-purple-400 font-medium mb-2 md:mb-0 hover:text-purple-200 transition flex items-center gap-2">
        <i class="fas fa-comment-dots"></i>
        Start a Conversation
        <span class="ml-2 font-semibold text-gray-100">
            <?= htmlspecialchars($post['fname'] . ' ' . $post['lname']) ?>
        </span>
    </a>

    <!-- Monthly Rate -->
    <p class="text-lg font-bold text-green-500">
        ₱<?= number_format($post['price'], 2) ?>/month
    </p>
</div>
</div>
</main>

<!-- IMAGE MODAL -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-90 hidden items-center justify-center z-50">
    <button onclick="closeModal()" class="absolute top-6 right-6 text-white text-5xl hover:text-red-400">
        <i class="fas fa-times"></i>
    </button>
    <img id="modalImage" class="max-w-[90vw] max-h-[90vh] object-contain rounded-lg shadow-2xl">
</div>

<script>
const images = <?php echo json_encode($images); ?>;
function openModal(src){
    document.getElementById('modalImage').src = src;
    document.getElementById('imageModal').classList.remove('hidden');
    document.getElementById('imageModal').classList.add('flex');
}
function closeModal(){
    document.getElementById('imageModal').classList.add('hidden');
}
</script>

</body>
</html>