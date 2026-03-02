<?php
session_start();
include("connect.php");

// Validate and sanitize the post ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: home.php");
    exit();
}

$post_id = (int)$_GET['id'];


//for comment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['post_id'], $_POST['comment']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $post_id = (int)$_POST['post_id'];
    $comment = trim($_POST['comment']);

    if (!empty($comment)) {
        $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $comment);
        $stmt->execute();
        // Redirect to same page to prevent form resubmission
        header("Location: property.post-details.3.php?id=$post_id");

        exit();
    }
}


// Fetch the post


$sql = "SELECT posttable.*, users.fname, users.lname 
        FROM posttable 
        LEFT JOIN users ON posttable.post_id = users.UserID 
        WHERE posttable.post_id = $post_id";

$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $post = mysqli_fetch_assoc($result);
    $amenities = $post['amenities'];
} else {
    echo "<div class='text-center mt-20 text-red-600 text-lg font-semibold'>Post not found.</div>";
    exit();
}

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
    <title>Post Details</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

  <?php include("Admin.session.msg.php"); ?>

    <div class="mt-28 max-w-6xl mx-auto bg-white shadow-lg rounded-2xl overflow-hidden">
        <div class="p-6 sm:p-10">

            <!-- Title -->
            <h1 class="text-4xl font-bold text-gray-900 mb-4"><?php echo htmlspecialchars($post['title']); ?></h1>

            <!-- Gallery -->
            <?php if ($main_image): ?>
                <div class="aspect-video rounded-xl overflow-hidden mb-6">
                    <img
                        src="<?php echo htmlspecialchars($main_image); ?>"
                        alt="Main Image"
                        class="w-full h-full object-cover cursor-pointer transition hover:scale-105 duration-200"
                        onclick="openModal('<?php echo htmlspecialchars($main_image); ?>')">
                </div>
            <?php endif; ?>

            <!-- Thumbnails -->
            <?php if (!empty($thumbnails)): ?>
                <div class="grid grid-cols-3 sm:grid-cols-5 gap-3 mb-6">
                    <?php foreach ($thumbnails as $index => $thumb): ?>
                        <?php if ($index === 4 && count($thumbnails) > 5): ?>
                            <div class="relative w-full h-28 cursor-pointer rounded-xl overflow-hidden" onclick="openModal('<?php echo htmlspecialchars($thumb); ?>')">
                                <img src="<?php echo htmlspecialchars($thumb); ?>" class="w-full h-full object-cover" />
                                <div class="absolute inset-0 bg-black bg-opacity-60 flex items-center justify-center text-white font-semibold text-sm">
                                    +<?php echo count($thumbnails) - 4; ?> more photos
                                </div>
                            </div>
                            <?php break; ?>
                        <?php else: ?>
                            <img
                                src="<?php echo htmlspecialchars($thumb); ?>"
                                class="w-full h-28 object-cover rounded-xl cursor-pointer hover:opacity-80 transition"
                                onclick="openModal('<?php echo htmlspecialchars($thumb); ?>')">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <br>
            <!-- Divider -->
            <div class="border-t border-gray-200 my-6"></div>

            <h1 class="text-xl font-semibold mb-3"><?php echo htmlspecialchars($post['title']); ?></h1>


            <!-- Description -->
            <p class="text-lg text-gray-700 leading-relaxed mb-4"><?php echo nl2br(htmlspecialchars($post['description'])); ?></p>

            <hr>
            <br>
            <!-- rules -->
            <div class="mt-6">
                <h2 class="text-xl font-semibold mb-3">Boarding House Rules</h2>
                <div class="text-left space-y-3 text-gray-700 leading-relaxed text-base">
                    <?php
                    $rules = explode("\n", $post['rules']);
                    foreach ($rules as $rule) {
                        echo "<p>" . htmlspecialchars(trim($rule)) . "</p>";
                    }
                    ?>
                </div>
            </div>

            <br>
            <hr> <br>


            <p class="flex items-center gap-2">


                <?php if (!empty($amenities)): ?>
            <div>
                <strong>Amenities:</strong>
                <ul class="list-disc list-inside space-y-1 text-sm text-gray-700">
                    <?php
                    $amenitiesList = explode(", ", $amenities);
                    foreach ($amenitiesList as $amenity): ?>
                        <li><?php echo htmlspecialchars($amenity); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        </p>

        <br>
        <hr><br>
        <!-- Info -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-gray-800 text-base">
            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.05 3.636a7 7 0 119.9 9.9L10 18l-4.95-4.464a7 7 0 010-9.9zm4.95 7.364a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                </svg>
                <span><strong>Location:</strong> <?php echo htmlspecialchars($post['roomLocation']); ?></span>
            </p>

            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6 2a1 1 0 00-1 1v1a1 1 0 001 1h1v4.586l-3.707 3.707a1 1 0 001.414 1.414L8 11.414V16a1 1 0 001 1h2a1 1 0 001-1v-4.586l3.293 3.293a1 1 0 001.414-1.414L12 8.586V4h1a1 1 0 001-1V3a1 1 0 00-1-1H6z" />
                </svg>
                <span><strong>Status:</strong> <?php echo htmlspecialchars($post['availability']); ?></span>
            </p>


            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M2.003 5.884a.75.75 0 011.12-.098l3.548 3.032a.75.75 0 01.097 1.12l-1.132 1.132a11.018 11.018 0 005.656 5.657l1.132-1.132a.75.75 0 011.12.097l3.032 3.548a.75.75 0 01-.098 1.12 17.944 17.944 0 01-8.486 2.65C6.477 19.95 2.05 15.523 2.05 10c0-1.38.19-2.72.553-4.003z" clip-rule="evenodd" />
                </svg>
                <span><strong>Contact:</strong> <?php echo htmlspecialchars($post['contact']); ?></span>
            </p>

            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 2a6 6 0 00-6 6c0 4.418 6 10 6 10s6-5.582 6-10a6 6 0 00-6-6zm0 8a2 2 0 110-4 2 2 0 010 4z" clip-rule="evenodd" />
                </svg>
                <span><strong>Near Landmark:</strong> <?php echo htmlspecialchars($post['Near_landmark']); ?></span>
            </p>

            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M13 7h3V4a1 1 0 10-2 0v1.586l-2.293-2.293a1 1 0 10-1.414 1.414L12.586 7H11a5 5 0 100 10 5 5 0 002.979-9.106A4.997 4.997 0 0013 7zm-3 10a3 3 0 110-6 3 3 0 010 6z" />
                </svg>
                <span><strong>Gender Preference:</strong> <?php echo htmlspecialchars($post['Gender_preference']); ?></span>
            </p>

            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M13 7a3 3 0 11-6 0 3 3 0 016 0zm-8 3a2 2 0 00-2 2v3h12v-3a2 2 0 00-2-2H5z" />
                </svg>
                <span><strong>Max Occupants:</strong> <?php echo htmlspecialchars($post['Max_occupants']); ?></span>
            </p>

            <p class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-500" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M5 4a3 3 0 00-3 3v4a3 3 0 003 3v2a1 1 0 102 0v-2h6v2a1 1 0 102 0v-2a3 3 0 003-3V7a3 3 0 00-3-3H5zm12 3v4a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1h12a1 1 0 011 1z" />
                </svg>
                <span><strong>Bathroom Type:</strong> <?php echo htmlspecialchars($post['Bathroom_type']); ?></span>
            </p>



            <br>

            <hr><br>
            <!-- Price & POSTED BY-->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between bg-white p-4 rounded-xl shadow-md border border-gray-200 mb-4">
                <a href="tach.php?user_id=<?= $post['UserID'] ?>" class="text-lg text-violet-700 font-medium mb-2 sm:mb-0 hover:underline">
                        Start a Conversation
                    <span class="text-lg sm:text-xl font-semibold text-black">
                        <?= htmlspecialchars($post['fname'] . ' ' . $post['lname']) ?>
                    </span>
                </a>
                <p class="text-lg sm:text-xl font-semibold text-green-700">
                    Monthly Rate: ₱<?= htmlspecialchars($post['price']) ?>
                </p>
            </div>







        </div>

        <!-- Comments Section -->
        <div class="p-6 border-t mt-6">
            <h2 class="text-2xl font-bold mb-4">Comments</h2>

            <?php
            $comment_sql = "SELECT comments.comment, comments.created_at, users.fname, users.lname 
                    FROM comments 
                    LEFT JOIN users ON comments.user_id = users.UserID 
                    WHERE comments.post_id = $post_id 
                    ORDER BY comments.created_at DESC";
            $comment_result = mysqli_query($conn, $comment_sql);

            if ($comment_result && mysqli_num_rows($comment_result) > 0):
                while ($comment = mysqli_fetch_assoc($comment_result)):
            ?>
                    <div class="mb-4">
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($comment['fname'] . ' ' . $comment['lname']); ?>
                            <span class="text-sm text-gray-500">(<?php echo $comment['created_at']; ?>)</span>
                        </p>
                        <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                    </div>
                <?php endwhile;
            else: ?>
                <p class="text-gray-500">No comments yet.</p>
            <?php endif; ?>
        </div>


        <?php if (isset($_SESSION['user_id'])): ?>
            <form action="" method="POST" class="mt-6">
                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                <textarea name="comment" required placeholder="Write a comment..." class="w-full p-3 border border-gray-300 rounded-lg resize-none"></textarea>
                <button type="submit" class="mt-2 bg-violet-600 text-white px-5 py-2 rounded-lg hover:bg-violet-700">Post Comment</button>
            </form>
        <?php else: ?>
            <p class="text-red-600 font-medium mt-4">You must be logged in to comment.</p>
        <?php endif; ?>


        </div>
    </div>

    <!-- Modal Slider -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-80 hidden items-center justify-center z-50 transition-all duration-300">
        <span class="absolute top-6 right-6 text-white text-4xl cursor-pointer hover:text-red-400" onclick="closeModal()">&times;</span>

        <button id="prevBtn" class="absolute left-5 text-white text-3xl font-bold bg-black bg-opacity-50 rounded-full px-3 py-1 hover:bg-opacity-80">&larr;</button>

        <img id="modalImage" src="" class="max-w-[90vw] max-h-[90vh] rounded-lg shadow-lg object-contain transition duration-300">

        <button id="nextBtn" class="absolute right-5 text-white text-3xl font-bold bg-black bg-opacity-50 rounded-full px-3 py-1 hover:bg-opacity-80">&rarr;</button>
    </div>

    <!-- Scripts -->
    <script>
        const images = <?php echo json_encode($images); ?>;
        let currentIndex = 0;

        function openModal(src) {
            currentIndex = images.indexOf(src);
            updateModalImage();
            const modal = document.getElementById('imageModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }

        function updateModalImage() {
            const modalImage = document.getElementById('modalImage');
            modalImage.src = images[currentIndex];
        }

        document.getElementById('prevBtn').addEventListener('click', () => {
            currentIndex = (currentIndex - 1 + images.length) % images.length;
            updateModalImage();
        });

        document.getElementById('nextBtn').addEventListener('click', () => {
            currentIndex = (currentIndex + 1) % images.length;
            updateModalImage();
        });

        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>

</html>