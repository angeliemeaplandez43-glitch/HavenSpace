<?php
session_start();
include("connect.php");

// ============================================
// ACCESS CONTROL
// ============================================
if (!isset($_SESSION['UserID']) && !isset($_SESSION['user_id'])) {
    header("location: index.php");
    exit();
}

$logged_in_user_id = $_SESSION['UserID'] ?? $_SESSION['user_id'];

// Get post_id from URL
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0);
if ($post_id <= 0) {
    header("location: home.php");
    exit();
}

// Fetch post with owner info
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
    header("location: home.php");
    exit();
}

// Fetch images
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
    <title>Property Details - <?php echo htmlspecialchars($post['title']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="bg-gradient-to-br from-gray-900 via-purple-900 to-indigo-900 text-gray-100 font-inter min-h-screen">

<!-- NAVBAR -->
<nav class="fixed top-0 w-full backdrop-blur-md bg-black/60 border-b border-purple-700 z-50">
    <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-3">
        <div class="flex items-center gap-2">
            <img src="Logo/HSlogo.png" class="h-8 w-8" />
            <span class="text-xl font-bold text-purple-400">HavenSpace</span>
        </div>
        <a href="home.php" class="ml-4 px-3 py-2 bg-purple-600 rounded-lg hover:bg-purple-500 transition">Home</a>
    </div>
</nav>

<main class="pt-28 max-w-6xl mx-auto px-6 pb-12">
    <div class="bg-black/60 rounded-2xl p-6 sm:p-10 shadow-lg">

        <!-- Back Button -->
        <div class="mb-6">
            <a href="home.php" class="inline-flex items-center text-purple-400 hover:text-purple-200 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Title & Location -->
        <h1 class="text-4xl font-bold text-purple-400 mb-2"><?php echo htmlspecialchars($post['title']); ?></h1>
        <div class="flex items-center text-gray-300 mb-6">
            <i class="fas fa-map-marker-alt text-purple-400 mr-2"></i>
            <span class="text-lg"><?php echo htmlspecialchars($post['roomLocation']); ?></span>
        </div>

        <!-- Gallery -->
        <?php if ($main_image): ?>
        <div class="aspect-video rounded-xl overflow-hidden mb-4 shadow-lg">
            <img src="<?php echo htmlspecialchars($main_image); ?>" class="w-full h-full object-cover cursor-pointer hover:scale-105 transition"
                 onclick="openModal('<?php echo htmlspecialchars($main_image); ?>')">
        </div>
        <?php endif; ?>

        <!-- Thumbnails -->
        <?php if (!empty($thumbnails)): ?>
        <div class="grid grid-cols-4 sm:grid-cols-6 gap-3 mb-8">
            <?php $display_count=0; foreach($thumbnails as $index => $thumb): 
                if($display_count>=5) break; $display_count++;
            ?>
                <div class="aspect-square rounded-lg overflow-hidden cursor-pointer border-2 border-transparent hover:border-purple-400 transition">
                    <img src="<?php echo htmlspecialchars($thumb); ?>" class="w-full h-full object-cover"
                         onclick="openModal('<?php echo htmlspecialchars($thumb); ?>')">
                </div>
            <?php endforeach; ?>
            <?php if(count($thumbnails) > 5): ?>
            <div class="aspect-square rounded-lg overflow-hidden cursor-pointer relative" onclick="openModal('<?php echo htmlspecialchars($thumbnails[0]); ?>')">
                <img src="<?php echo htmlspecialchars($thumbnails[0]); ?>" class="w-full h-full object-cover blur-sm">
                <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center text-white font-semibold">
                    +<?php echo count($thumbnails) - 5; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Status Badge -->
        <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold 
            <?php echo $post['availability'] == 'Available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> mb-6">
            <i class="fas fa-circle mr-2 text-xs"></i>
            <?php echo htmlspecialchars($post['availability']); ?>
        </span>

        <!-- Description -->
        <div class="mb-8">
            <h2 class="text-xl font-semibold text-purple-400 mb-3 flex items-center"><i class="fas fa-align-left mr-2"></i>Description</h2>
            <div class="bg-gray-800 p-6 rounded-lg">
                <p class="leading-relaxed whitespace-pre-line"><?php echo nl2br(htmlspecialchars($post['description'])); ?></p>
            </div>
        </div>

        <!-- Amenities -->
        <?php if(!empty($post['amenities'])): ?>
        <div class="mb-8">
            <h2 class="text-xl font-semibold text-purple-400 mb-3 flex items-center"><i class="fas fa-star mr-2"></i>Amenities</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <?php foreach(explode(', ', $post['amenities']) as $amenity): ?>
                <div class="flex items-center space-x-2 bg-purple-100 text-gray-900 p-3 rounded-lg">
                    <i class="fas fa-check text-purple-500"></i>
                    <span><?php echo htmlspecialchars($amenity); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Key Details -->
        <div class="mb-8">
            <h2 class="text-xl font-semibold text-purple-400 mb-3 flex items-center"><i class="fas fa-info-circle mr-2"></i>Key Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gray-800 p-4 rounded-lg flex items-start">
                    <i class="fas fa-landmark text-purple-400 text-xl mt-1 mr-3"></i>
                    <div>
                        <div class="text-sm text-gray-400">Near Landmark</div>
                        <div class="font-medium"><?php echo htmlspecialchars($post['Near_landmark']); ?></div>
                    </div>
                </div>
                <div class="bg-gray-800 p-4 rounded-lg flex items-start">
                    <i class="fas fa-users text-purple-400 text-xl mt-1 mr-3"></i>
                    <div>
                        <div class="text-sm text-gray-400">Maximum Occupants</div>
                        <div class="font-medium"><?php echo htmlspecialchars($post['Max_occupants']); ?> persons</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="mb-8">
            <h2 class="text-xl font-semibold text-purple-400 mb-3 flex items-center"><i class="fas fa-address-card mr-2"></i>Contact</h2>
            <div class="bg-gray-800 p-6 rounded-lg flex flex-col md:flex-row md:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <i class="fas fa-user text-purple-400 text-2xl"></i>
                    <div>
                        <div class="text-sm text-gray-400">Posted By</div>
                        <div class="font-medium"><?php echo htmlspecialchars($post['fname'] . ' ' . $post['lname']); ?></div>
                    </div>
                </div>
                <?php if(!empty($post['email'])): ?>
                <div class="flex items-center gap-3">
                    <i class="fas fa-envelope text-purple-400 text-2xl"></i>
                    <div>
                        <div class="text-sm text-gray-400">Email</div>
                        <div class="font-medium"><?php echo htmlspecialchars($post['email']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Price & Edit -->
        <div class="flex flex-col md:flex-row md:justify-between items-center gap-4">
            <div class="text-3xl font-bold text-green-500 mb-2 md:mb-0">₱<?php echo number_format($post['price'], 2); ?>/month</div>
            <?php if($logged_in_user_id == $post['UserID']): ?>
            <a href="edit.php?id=<?php echo $post_id; ?>" class="px-6 py-3 bg-purple-600 rounded-lg hover:bg-purple-700 transition font-medium"><i class="fas fa-edit mr-2"></i>Edit Post</a>
            <?php endif; ?>
        </div>

    </div>
</main>

<!-- Image Modal -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-90 hidden items-center justify-center z-50">
    <button onclick="closeModal()" class="absolute top-6 right-6 text-white text-5xl hover:text-red-400 transition z-50"><i class="fas fa-times"></i></button>
    <button onclick="prevImage()" class="absolute left-5 text-white text-4xl bg-black bg-opacity-50 rounded-full w-12 h-12 flex items-center justify-center hover:bg-opacity-75 transition z-50"><i class="fas fa-chevron-left"></i></button>
    <img id="modalImage" src="" class="max-w-[90vw] max-h-[90vh] object-contain rounded-lg shadow-2xl">
    <button onclick="nextImage()" class="absolute right-5 text-white text-4xl bg-black bg-opacity-50 rounded-full w-12 h-12 flex items-center justify-center hover:bg-opacity-75 transition z-50"><i class="fas fa-chevron-right"></i></button>
</div>

<script>
const images = <?php echo json_encode($images); ?>;
let currentIndex = 0;

function openModal(src){
    currentIndex = images.indexOf(src);
    if(currentIndex === -1) currentIndex=0;
    updateModalImage();
    const modal = document.getElementById('imageModal');
    modal.classList.remove('hidden'); modal.classList.add('flex');
    document.body.style.overflow='hidden';
}

function closeModal(){
    const modal = document.getElementById('imageModal');
    modal.classList.remove('flex'); modal.classList.add('hidden');
    document.body.style.overflow='auto';
}

function updateModalImage(){
    document.getElementById('modalImage').src = images[currentIndex];
}

function prevImage(){
    if(images.length>0){ currentIndex=(currentIndex-1+images.length)%images.length; updateModalImage(); }
}

function nextImage(){
    if(images.length>0){ currentIndex=(currentIndex+1)%images.length; updateModalImage(); }
}

document.addEventListener('keydown', function(e){
    const modal=document.getElementById('imageModal');
    if(!modal.classList.contains('hidden')){
        if(e.key==='ArrowLeft') prevImage();
        else if(e.key==='ArrowRight') nextImage();
        else if(e.key==='Escape') closeModal();
    }
});
</script>
</body>
</html>