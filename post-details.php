<?php
session_start();
include("connect.php");

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['UserID'])) {
    header("location: index.php");
    exit();
}

// Get the user ID from session
if (isset($_SESSION['UserID'])) {
    $logged_in_user_id = $_SESSION['UserID'];
} else {
    $logged_in_user_id = $_SESSION['user_id'];
}

// FIXED: Accept both 'id' and 'post_id' parameters
$post_id = 0;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $post_id = (int)$_GET['id'];
} elseif (isset($_GET['post_id']) && is_numeric($_GET['post_id'])) {
    $post_id = (int)$_GET['post_id'];
}

if ($post_id <= 0) {
    echo "<!DOCTYPE html>";
    echo "<html><head><title>Error</title>";
    echo "<script src='https://cdn.tailwindcss.com'></script>";
    echo "</head><body class='bg-gray-100 min-h-screen flex items-center justify-center'>";
    echo "<div class='bg-white p-8 rounded-lg shadow-lg text-center max-w-md'>";
    echo "<h1 class='text-2xl font-bold text-red-600 mb-4'>Invalid or missing post ID</h1>";
    echo "<p class='text-gray-600 mb-4'>The post you're looking for doesn't exist or the link is broken.</p>";
    echo "<a href='javascript:history.back()' class='inline-block bg-violet-600 text-white px-6 py-2 rounded-lg hover:bg-violet-700'>Go Back</a>";
    echo "</div></body></html>";
    exit();
}

// FIXED: Changed the JOIN condition to use posttable.UserID = users.UserID
$sql = "SELECT posttable.*, users.fname, users.lname, users.email 
        FROM posttable 
        LEFT JOIN users ON posttable.UserID = users.UserID 
        WHERE posttable.post_id = $post_id";

$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "<!DOCTYPE html>";
    echo "<html><head><title>Error</title>";
    echo "<script src='https://cdn.tailwindcss.com'></script>";
    echo "</head><body class='bg-gray-100 min-h-screen flex items-center justify-center'>";
    echo "<div class='bg-white p-8 rounded-lg shadow-lg text-center max-w-md'>";
    echo "<h1 class='text-2xl font-bold text-red-600 mb-4'>Post Not Found</h1>";
    echo "<p class='text-gray-600 mb-4'>The post with ID: $post_id could not be found.</p>";
    echo "<a href='javascript:history.back()' class='inline-block bg-violet-600 text-white px-6 py-2 rounded-lg hover:bg-violet-700'>Go Back</a>";
    echo "</div></body></html>";
    exit();
}

$post = mysqli_fetch_assoc($result);
$amenities = $post['amenities'] ?? '';

// Fetch images
$image_sql = "SELECT image_path FROM postimage WHERE post_id = $post_id";
$image_result = mysqli_query($conn, $image_sql);
$images = [];

if ($image_result && mysqli_num_rows($image_result) > 0) {
    while ($row = mysqli_fetch_assoc($image_result)) {
        $images[] = $row['image_path'];
    }
}

$main_image = $images[0] ?? null;
$thumbnails = array_slice($images, 1);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Post Details - <?php echo htmlspecialchars($post['title']); ?></title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="bg-gray-100 min-h-screen">

    <?php include("session-header.php"); ?>

    <div class="mt-28 max-w-6xl mx-auto bg-white shadow-lg rounded-2xl overflow-hidden mb-10">
        <div class="p-6 sm:p-10">

            <!-- Back Button -->
            <div class="mb-6">
                <a href="javascript:history.back()" class="inline-flex items-center text-violet-600 hover:text-violet-800 transition">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
            </div>

            <!-- Title -->
            <h1 class="text-4xl font-bold text-gray-900 mb-4"><?php echo htmlspecialchars($post['title']); ?></h1>

            <!-- Location -->
            <div class="flex items-center text-gray-600 mb-6">
                <i class="fas fa-map-marker-alt text-violet-600 mr-2"></i>
                <span class="text-lg"><?php echo htmlspecialchars($post['roomLocation']); ?></span>
            </div>

            <!-- Gallery -->
            <?php if ($main_image): ?>
                <div class="aspect-video rounded-xl overflow-hidden mb-4 shadow-lg">
                    <img
                        src="<?php echo htmlspecialchars($main_image); ?>"
                        alt="Main Image"
                        class="w-full h-full object-cover cursor-pointer transition duration-300 hover:scale-105"
                        onclick="openModal('<?php echo htmlspecialchars($main_image); ?>')">
                </div>
            <?php endif; ?>

            <!-- Thumbnails -->
            <?php if (!empty($thumbnails)): ?>
                <div class="grid grid-cols-4 sm:grid-cols-6 gap-3 mb-8">
                    <?php 
                    $display_count = 0;
                    foreach ($thumbnails as $index => $thumb): 
                        if ($display_count >= 5) break;
                        $display_count++;
                    ?>
                        <div class="aspect-square rounded-lg overflow-hidden cursor-pointer border-2 border-transparent hover:border-violet-600 transition">
                            <img
                                src="<?php echo htmlspecialchars($thumb); ?>"
                                alt="Thumbnail <?php echo $index + 1; ?>"
                                class="w-full h-full object-cover"
                                onclick="openModal('<?php echo htmlspecialchars($thumb); ?>')">
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($thumbnails) > 5): ?>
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
            <div class="mb-6">
                <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold 
                    <?php echo $post['availability'] == 'Available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                    <i class="fas fa-circle mr-2 text-xs"></i>
                    <?php echo htmlspecialchars($post['availability']); ?>
                </span>
            </div>

            <!-- Description Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-align-left text-violet-600 mr-2"></i>
                    Description
                </h2>
                <div class="bg-gray-50 p-6 rounded-lg">
                    <p class="text-gray-700 leading-relaxed whitespace-pre-line">
                        <?php echo nl2br(htmlspecialchars($post['description'])); ?>
                    </p>
                </div>
            </div>

            <!-- Rules Section -->
            <?php if (!empty($post['rules'])): ?>
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-gavel text-violet-600 mr-2"></i>
                    House Rules
                </h2>
                <div class="bg-gray-50 p-6 rounded-lg">
                    <ul class="space-y-2">
                        <?php
                        $rules = explode("\n", $post['rules']);
                        foreach ($rules as $rule) {
                            $rule = trim($rule);
                            if (!empty($rule)) {
                                echo '<li class="flex items-start"><i class="fas fa-check-circle text-violet-600 mt-1 mr-3"></i><span>' . htmlspecialchars($rule) . '</span></li>';
                            }
                        }
                        ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>

            <!-- Amenities Section -->
            <?php if (!empty($amenities)): ?>
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-star text-violet-600 mr-2"></i>
                    Amenities
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <?php
                    $amenitiesList = explode(", ", $amenities);
                    foreach ($amenitiesList as $amenity): 
                        $amenity = trim($amenity);
                        if (!empty($amenity)):
                    ?>
                        <div class="flex items-center space-x-2 bg-violet-50 p-3 rounded-lg">
                            <i class="fas fa-check text-violet-600"></i>
                            <span class="text-gray-700"><?php echo htmlspecialchars($amenity); ?></span>
                        </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Key Details Grid -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-info-circle text-violet-600 mr-2"></i>
                    Key Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Near Landmark -->
                    <div class="bg-gray-50 p-4 rounded-lg flex items-start">
                        <i class="fas fa-landmark text-violet-600 text-xl mt-1 mr-3"></i>
                        <div>
                            <div class="text-sm text-gray-500">Near Landmark</div>
                            <div class="font-medium"><?php echo htmlspecialchars($post['Near_landmark']); ?></div>
                        </div>
                    </div>

                    <!-- Gender Preference -->
                    <div class="bg-gray-50 p-4 rounded-lg flex items-start">
                        <i class="fas fa-venus-mars text-violet-600 text-xl mt-1 mr-3"></i>
                        <div>
                            <div class="text-sm text-gray-500">Gender Preference</div>
                            <div class="font-medium"><?php echo htmlspecialchars($post['Gender_preference'] ?? 'Any'); ?></div>
                        </div>
                    </div>

                    <!-- Max Occupants -->
                    <div class="bg-gray-50 p-4 rounded-lg flex items-start">
                        <i class="fas fa-users text-violet-600 text-xl mt-1 mr-3"></i>
                        <div>
                            <div class="text-sm text-gray-500">Maximum Occupants</div>
                            <div class="font-medium"><?php echo htmlspecialchars($post['Max_occupants']); ?> persons</div>
                        </div>
                    </div>

                    <!-- Bathroom Type -->
                    <div class="bg-gray-50 p-4 rounded-lg flex items-start">
                        <i class="fas fa-toilet text-violet-600 text-xl mt-1 mr-3"></i>
                        <div>
                            <div class="text-sm text-gray-500">Bathroom Type</div>
                            <div class="font-medium"><?php echo htmlspecialchars($post['Bathroom_type'] ?? 'Shared'); ?></div>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="bg-gray-50 p-4 rounded-lg flex items-start col-span-2">
                        <i class="fas fa-envelope text-violet-600 text-xl mt-1 mr-3"></i>
                        <div>
                            <div class="text-sm text-gray-500">Contact Email</div>
                            <div class="font-medium"><?php echo htmlspecialchars($post['email'] ?? 'Not provided'); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Price & Posted By -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gradient-to-r from-violet-50 to-white p-5 rounded-xl border border-violet-100">
                    <p class="text-sm text-violet-600 mb-1">Posted By</p>
                    <p class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-user-circle text-violet-600 mr-2"></i>
                        <?php echo htmlspecialchars($post['fname'] . ' ' . $post['lname']); ?>
                    </p>
                </div>
                
                <div class="bg-gradient-to-r from-green-50 to-white p-5 rounded-xl border border-green-100">
                    <p class="text-sm text-green-600 mb-1">Monthly Rate</p>
                    <p class="text-3xl font-bold text-green-700">
                        ₱<?php echo number_format(htmlspecialchars($post['price']), 2); ?>
                    </p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="javascript:history.back()" class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Go Back
                </a>
            </div>
        </div>
    </div>

    <!-- Modal Slider -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-90 hidden items-center justify-center z-50 transition-opacity duration-300">
        <button onclick="closeModal()" class="absolute top-6 right-6 text-white text-5xl hover:text-red-400 transition-colors z-50">
            <i class="fas fa-times"></i>
        </button>

        <button onclick="prevImage()" class="absolute left-5 text-white text-4xl bg-black bg-opacity-50 rounded-full w-12 h-12 flex items-center justify-center hover:bg-opacity-75 transition z-50">
            <i class="fas fa-chevron-left"></i>
        </button>

        <img id="modalImage" src="" alt="Enlarged view" class="max-w-[90vw] max-h-[90vh] object-contain rounded-lg shadow-2xl">

        <button onclick="nextImage()" class="absolute right-5 text-white text-4xl bg-black bg-opacity-50 rounded-full w-12 h-12 flex items-center justify-center hover:bg-opacity-75 transition z-50">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>

    <script>
        const images = <?php echo json_encode($images); ?>;
        let currentIndex = 0;

        function openModal(src) {
            currentIndex = images.indexOf(src);
            if (currentIndex === -1) currentIndex = 0;
            updateModalImage();
            const modal = document.getElementById('imageModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function updateModalImage() {
            const modalImage = document.getElementById('modalImage');
            if (images.length > 0) {
                modalImage.src = images[currentIndex];
            }
        }

        function prevImage() {
            if (images.length > 0) {
                currentIndex = (currentIndex - 1 + images.length) % images.length;
                updateModalImage();
            }
        }

        function nextImage() {
            if (images.length > 0) {
                currentIndex = (currentIndex + 1) % images.length;
                updateModalImage();
            }
        }

        document.getElementById('imageModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('imageModal');
            if (!modal.classList.contains('hidden')) {
                if (e.key === 'ArrowLeft') {
                    prevImage();
                } else if (e.key === 'ArrowRight') {
                    nextImage();
                } else if (e.key === 'Escape') {
                    closeModal();
                }
            }
        });
    </script>
</body>

</html>