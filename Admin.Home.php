<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) {
    header("location:index.php");
    exit();
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notif_id'])) {
    $notif_id = intval($_POST['delete_notif_id']);
    $delete_sql = "DELETE FROM notifications WHERE notification_id = ? AND UserID = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();

    // Check if it's an AJAX request
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // Return JSON response for AJAX
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit();
    } else {
        // Regular form submission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}



// NOTIFICATION
$notif_sql = "SELECT notification_id, message, created_at FROM notifications WHERE UserID = ? ORDER BY created_at DESC LIMIT 5";

$stmt = $conn->prepare($notif_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);





// PROFILE PIC
$sql2 = "SELECT photo_path, lname, status, fname FROM users WHERE UserID = $user_id";
$resultprofile = mysqli_query($conn, $sql2);

if ($resultprofile && mysqli_num_rows($resultprofile) > 0) {
    $userData = mysqli_fetch_assoc($resultprofile);
} else {
    echo "No user profile found.";
}

// Handle search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchSql = "";

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);

    if (is_numeric($search)) {
        $searchSql = "WHERE posttable.price <= $search";
    } else {
        $searchSql = "WHERE posttable.title LIKE '%$search%' 
                      OR posttable.price LIKE '%$search%' 
                      OR posttable.roomLocation LIKE '%$search%'";
    }
}



$sql1 = "SELECT 
            posttable.post_id, 
            posttable.title,
            posttable.Max_occupants, 
            posttable.description,
            posttable.Near_landmark, 
            posttable.price, 
            posttable.roomLocation, 
            posttable.availability, 
            postimage.image_path,
            users.fname,
            users.lname
         FROM posttable
         LEFT JOIN postimage ON posttable.post_id = postimage.post_id
         LEFT JOIN users ON posttable.post_id = users.UserID
         $searchSql
         ORDER BY posttable.post_id DESC";


$result = mysqli_query($conn, $sql1);
$posts = [];

while ($row = mysqli_fetch_assoc($result)) {
    $post_id = $row['post_id'];

    if (!isset($posts[$post_id])) {
        $posts[$post_id] = [
            'posted_by' => $row['fname'] . ' ' . $row['lname'],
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!--for notif-->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!--bootstrap icon ine-->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" href="Logo/bh logo.png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

    <link rel="stylesheet" href="All.Styles/Home11.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BoardLinker</title>
</head>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    .font-inter {
        font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol';
    }
</style>

<body class="bg-gray-100 pt-14 mt-0 flex-col flex space-evenly items-start justify-center items-center">
    <!-- Navbar -->
    <div class="fixed top-0 left-0 right-0 z-50 flex h-14 w-full items-center justify-between bg-black px-6 py-3 text-white">
        <div class="flex items-center space-x-2">
            <img src="Logo/boardlinkerlogo.png" alt="BoardLinker Logo" class="h-6 w-6" />
            <span class="text-lg font-bold text-white b-0">Boardlinker</span>
        </div>

        <div class="flex items-center space-x-4 hidden md:block flex-1 mx-4">
            <!-- Search Bar -->
            <form method="GET" action="">
                <input
                    type="text"
                    name="search"
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search by Title,price or location..."
                    class="w-full max-w-xs rounded bg-white text-black rounded-2xl px-3 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
            </form>
        </div>

        <!-- Mobile menu button -->
        <button id="mobile-menu-button" class="md:hidden text-white focus:outline-none">
        <i class="fas fa-bars text-xl"></i>
    </button>

        <!-- Navigation Links -->
        <div class="flex items-center space-x-10 hidden md:flex">
            <a href="Admin.Home.php" class="flex items-center text-violet-500 hover:text-violet-400">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Home</span>
            </a>

            <a href="BoardlinkerAdmin.php" class="flex items-center text-violet-500 hover:text-violet-400">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Admin Panel</span>
            </a>


            <!-- Alpine.js Dropdown -->
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="relative flex items-center ">
                    <span class="text-white text-sm font-semibold hover:text-violet-400 duration-300">
                        Notifications
                    </span>
                    <span class="absolute -top-2 -right-3 bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">
                        <?php echo count($notifications); ?>
                    </span>
                </button>

                <!-- Inside your notifications dropdown -->
                <div x-show="open" @click.away="open = false"
                    class="absolute right-0 mt-12 w-72 bg-[#1f1f1f] text-sm text-[#cccccc]rounded drop-shadow-lg z-50 rounded-lg"
                    x-transition>
                    <ul>
                        <?php if (count($notifications) === 0): ?>
                            <li class="px-4 py-2 text-gray-400">No notifications yet</li>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <li class="px-4 py-2 border-b hover:text-violet-400 flex justify-between items-start">
                                    <form method="POST" action="" class="ml-2">
                                        <input type="hidden" name="delete_notif_id" value="<?= $notif['notification_id'] ?>">
                                        <button type="submit"
                                            class="text-red-500 hover:text-red-700 text-xs"
                                            title="Delete notification"
                                            @click.stop
                                            @click.prevent="
                                    fetch('', {
                                        method: 'POST',
                                        body: new FormData($event.target.closest('form')),
                                        headers: {
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    })
                                    .then(response => {
                                        if (response.ok) {
                                            window.location.reload();
                                        }
                                    })
                                    .catch(error => console.error('Error:', error));
                                ">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </form>
                                    <div class="flex-1 ml-4">
                                        <?= htmlspecialchars($notif['message']) ?><br>
                                        <small class="text-xs text-gray-500">
                                            <?= date('M j, Y g:i A', strtotime($notif['created_at'])) ?>
                                        </small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <a href="Upload.Admin.php" class="flex items-center text-violet-500 hover:text-violet-400">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Upload</span>
            </a>
            <a class="flex items-center text-violet-500 hover:text-violet-400 form-open-button">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Messages</span>
            </a>

            <a href="LOGOUT.SESSION.php" class="group flex items-center justify-start w-[30px] h-[30px] rounded-full shadow-md relative overflow-hidden transition-all duration-300 hover:w-[125px] hover:rounded-[40px] active:translate-x-[2px] active:translate-y-[2px] bg-none-500">
                <div class="flex items-center justify-center w-full transition-all duration-300 group-hover:w-[27%] pl-0 group-hover:pl-5">
                    <svg class="w-[17px]" viewBox="0 0 512 512 ">
                        <path fill="white" d="M377.9 105.9L500.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L377.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1-128 0c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM160 96L96 96c-17.7 0-32 14.3-32 32l0 256c0 17.7 14.3 32 32 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-64 0c-53 0-96-43-96-96L0 128C0 75 43 32 96 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32z" />
                    </svg>
                </div>
                <div class="absolute right-0 pl-5 w-0 opacity-0 text-white text-sm font-semibold transition-all   hover:rounded-[40px]  duration-300 group-hover:w-[80%] group-hover:opacity-100 pr-0 group-hover:pr-2 hover:text-violet-400 transition-color duration-300">
                    Logout
                </div>
            </a>

            <?php if (!empty($userData['photo_path'])): ?>
                <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>"
                    alt="User Profile"
                    class="w-10 h-10 rounded-full object-cover">
            <?php endif; ?>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="hidden md:hidden absolute top-14 left-0 w-full bg-black py-3 px-6 z-50 border-t border-gray-800">
            <div class="flex flex-col space-y-4">
                <?php if (!empty($userData['photo_path'])): ?>
                    <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>" alt="User Profile" class="w-10 h-10 rounded-full object-cover">
                <?php endif; ?>

                <div class="flex items-center space-x-4  flex-1 mr-4">
                    <!-- Search Bar -->
                    <form method="GET" action="">
                        <input
                            type="text"
                            name="search"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Search by Title,price or location..."
                            class="w-full max-w-xs rounded bg-white text-black rounded-2xl px-3 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
                    </form>
                </div>

                <a href="Admin.Home.php" class="flex items-center text-white hover:text-violet-400 py-1">
                    <span class="font-medium hover:text-violet-400 transition-color duration-300">Home</span>
                </a>

                <a href="BoardlinkerAdmin.php" class="flex items-center text-violet-500 hover:text-violet-400">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Admin Panel</span>
            </a>
                    
                <!--Mobile notif-->

                 <!-- Alpine.js Dropdown -->
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="relative flex items-center ">
                    <span class="text-white text-sm font-semibold hover:text-violet-400 duration-300">
                        Notifications
                    </span>
                    <span class="absolute -top-2 -right-3 bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">
                        <?php echo count($notifications); ?>
                    </span>
                </button>

                <!-- Inside your notifications dropdown -->
                <div x-show="open" @click.away="open = false"
                    class="absolute right-0 mt-12 w-72 bg-[#1f1f1f] text-sm text-white rounded drop-shadow-lg z-50 rounded-lg"
                    x-transition>
                    <ul>
                        <?php if (count($notifications) === 0): ?>
                            <li class="px-4 py-2 text-gray-400">No notifications yet</li>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <li class="px-4 py-2 border-b hover:text-violet-400 flex justify-between items-start">
                                    <form method="POST" action="" class="ml-2">
                                        <input type="hidden" name="delete_notif_id" value="<?= $notif['notification_id'] ?>">
                                        <button type="submit"
                                            class="text-red-500 hover:text-red-700 text-xs"
                                            title="Delete notification"
                                            @click.stop
                                            @click.prevent="
                                    fetch('', {
                                        method: 'POST',
                                        body: new FormData($event.target.closest('form')),
                                        headers: {
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    })
                                    .then(response => {
                                        if (response.ok) {
                                            window.location.reload();
                                        }
                                    })
                                    .catch(error => console.error('Error:', error));
                                ">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </form>
                                    <div class="flex-1 ml-4">
                                        <?= htmlspecialchars($notif['message']) ?><br>
                                        <small class="text-xs text-gray-500">
                                            <?= date('M j, Y g:i A', strtotime($notif['created_at'])) ?>
                                        </small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>


                <a href="Upload.Admin.php" class="flex items-center text-white hover:text-violet-400 py-1">
                    <span class="font-medium hover:text-violet-400 transition-color duration-300">Upload</span>
                </a>
                <a class="flex items-center text-violet-500 hover:text-violet-400 form-open-button">
                <span class="text-white text-sm font-semibold hover:text-violet-400 transition-color duration-300">Messages</span>
            </a>

                <button class="group flex items-center justify-start w-[30px] h-[30px] rounded-full shadow-md relative overflow-hidden transition-all duration-300 hover:w-[125px] hover:rounded-[40px] active:translate-x-[2px] active:translate-y-[2px] bg-none-500">
                    <div class="flex items-center justify-center w-full transition-all duration-300 group-hover:w-[27%] pl-0 group-hover:pl-5">
                        <svg class="w-[17px]" viewBox="0 0 512 512 ">
                            <path fill="white" d="M377.9 105.9L500.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L377.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1-128 0c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM160 96L96 96c-17.7 0-32 14.3-32 32l0 256c0 17.7 14.3 32 32 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-64 0c-53 0-96-43-96-96L0 128C0 75 43 32 96 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32z" />
                        </svg>
                    </div>

                    <div  class="absolute right-0 w-0 opacity-0 text-white text-sm font-semibold transition-all duration-300 group-hover:w-[80%] group-hover:opacity-100 pr-0 group-hover:pr-2 hover:text-violet-400 transition-color duration-300">
                      <a href="LOGOUT.SESSION.php"> Logout</a>  
                    </div>
                    
                </button>
            </div>
        </div>
    </div>

    <section class="home m-5">
        <div class="formlogin_form">
            <i class="bi bi-x form_close text-white"></i>
            <!-- Add form content here if needed -->

            <div class="wrapper1">
                <div class="details1">
                    <?php if (!empty($userData['photo_path'])): ?>
                        <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>" alt="User Profile"
                            class="w-10 h-10 rounded-full object-cover"> <?php endif; ?>
                    <span class="flname"><?php echo $userData['fname'] . " " . $userData['lname'] ?></span>
                    <span class="status "><?php echo $userData['status'] ?></span>
                </div>
                <div class="hr">
                    <hr><br>
                </div>
                <div class="search">
                    <input class="srch" type="text" placeholder="Enter name to search...">
                    <button class="srchicon"><i class="fas fa-search"></i></button>
                </div>
                <div class="users-list">
                </div>
            </div>
        </div>

        <?php foreach ($posts as $post): ?>
            <div class="w-full max-w-4xl mx-auto bg-white shadow-md rounded-lg overflow-hidden my-6 transition-all hover:shadow-lg border border-gray-200">
                <div class="flex flex-col md:flex-row h-full">
                    <?php if (!empty($post['images'])): ?>
                        <div class="md:w-2/5 w-full h-64 flex-shrink-0">
                            <img src="<?php echo htmlspecialchars($post['images'][0]); ?>"
                                class="w-full h-full object-cover"
                                alt="<?php echo htmlspecialchars($post['title']); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="p-6 flex flex-col flex-1">
                        <div class="mb-2">
                            <h2 class="text-xl font-semibold text-gray-800">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </h2>
                            <div class="flex items-center text-sm text-gray-500 mt-1">
                                <i class="fa-solid fa-location-dot mr-1 text-violet-600"></i>
                                <span><?php echo htmlspecialchars($post['roomLocation']); ?></span>
                            </div>
                        </div>

                        <p class="text-gray-600 text-sm line-clamp-3 mb-3">
                            <?php echo htmlspecialchars(trim(html_entity_decode($post['description']))); ?>
                        </p>

                        <div class="flex flex-wrap gap-2 text-xs mb-3">
                            <span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
                                <i class="fa-solid fa-check mr-1 text-violet-600 text-xs"></i>
                                <?php echo htmlspecialchars($post['availability']); ?>
                            </span>
                            <span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
                                <i class="fa-solid fa-users mr-1 text-violet-600 text-xs"></i>
                                Max Occupants : <?php echo htmlspecialchars($post['Max_occupants']); ?>
                            </span>
                            <span class="bg-gray-100 px-2 py-1 rounded-full flex items-center">
                                <i class="fa-solid fa-map-marker-alt mr-1 text-violet-600 text-xs"></i>
                                <?php echo "Land Mark : " . htmlspecialchars($post['Near_landmark']); ?>
                            </span>
                        </div>

                        <div class="mt-auto pt-3 border-t border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="text-xs text-gray-500">Monthly Rate</span>
                                    <div class="text-lg font-bold text-violet-700">
                                        ₱<?php echo number_format(htmlspecialchars($post['price']), 2); ?>
                                    </div>
                                </div>
                                <a href="Admin.post-details..php?id=<?php echo $post['post_id']; ?>"
                                    class="bg-violet-600 hover:bg-violet-700 text-white px-3 py-1.5 rounded-md text-xs transition">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <script src="javascript/session.header.2.js"></script>

   
</body>

</html>