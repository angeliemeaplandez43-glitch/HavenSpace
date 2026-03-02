<?php
// ============================================
// SECURE SESSION START
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("connect.php");

// ============================================
// ACCESS CONTROL
// ============================================
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// BACKEND IMPROVEMENTS
// ============================================

// 1. Handle Delete Notification (AJAX + Form support)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notif_id'])) {
    $notif_id = intval($_POST['delete_notif_id']);
    
    $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ? AND UserID = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // Check if AJAX request
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit();
    } else {
        // Regular form submission - prevent resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// 2. Get Notifications
$notifications = [];
$notif_sql = "SELECT notification_id, message, created_at FROM notifications WHERE UserID = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->prepare($notif_sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $notifResult = $stmt->get_result();
    $notifications = $notifResult->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// 3. Get User Profile
$sql2 = "SELECT photo_path, lname, status, fname, usertype FROM users WHERE UserID = ?";
$stmt = $conn->prepare($sql2);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $resultprofile = $stmt->get_result();

    if ($resultprofile && $resultprofile->num_rows > 0) {
        $userData = $resultprofile->fetch_assoc();
    } else {
        $userData = ['fname' => 'User', 'lname' => '', 'photo_path' => '', 'usertype' => 'user'];
    }
    $stmt->close();
} else {
    $userData = ['fname' => 'User', 'lname' => '', 'photo_path' => '', 'usertype' => 'user'];
}

// 4. Handle Search
$posts = [];

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $searchRaw = trim($_GET['search']);
    
    if (is_numeric($searchRaw)) {
        $sql = "SELECT posttable.*, users.fname, users.lname, postimage.image_path 
                FROM posttable
                LEFT JOIN users ON posttable.UserID = users.UserID
                LEFT JOIN postimage ON posttable.post_id = postimage.post_id
                WHERE posttable.price <= ?
                GROUP BY posttable.post_id
                ORDER BY posttable.post_id DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $searchTerm = "%" . $searchRaw . "%";
        $sql = "SELECT posttable.*, users.fname, users.lname, postimage.image_path 
                FROM posttable
                LEFT JOIN users ON posttable.UserID = users.UserID
                LEFT JOIN postimage ON posttable.post_id = postimage.post_id
                WHERE posttable.title LIKE ? OR posttable.roomLocation LIKE ?
                GROUP BY posttable.post_id
                ORDER BY posttable.post_id DESC";
        $stmt = $conn->prepare($sql);
    }
} else {
    $sql = "SELECT posttable.*, users.fname, users.lname, postimage.image_path 
            FROM posttable
            LEFT JOIN users ON posttable.UserID = users.UserID
            LEFT JOIN postimage ON posttable.post_id = postimage.post_id
            GROUP BY posttable.post_id
            ORDER BY posttable.post_id DESC";
    $stmt = $conn->prepare($sql);
}

// Check if prepare succeeded
if ($stmt === false) {
    die("SQL Error: " . $conn->error);
}

if (isset($searchTerm) && !empty($searchTerm)) {
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
}

$stmt->execute();
$result = $stmt->get_result();

// Group images by post_id
while ($row = $result->fetch_assoc()) {
    $post_id = $row['post_id'];
    if (!isset($posts[$post_id])) {
        $posts[$post_id] = [
            'posted_by' => htmlspecialchars(($row['fname'] ?? 'Unknown') . ' ' . ($row['lname'] ?? '')),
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
    
    <!-- Alpine.js for dropdowns -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Favicon -->
    <link rel="icon" href="Logo/HSlogo.png" />
    
    <style>
        /* HavenSpace Theme - Purple/Black Modern */
        :root {
            --primary-purple: #8b5cf6;
            --primary-purple-hover: #7c3aed;
            --dark-bg: #0f0c29;
            --dark-bg-gradient: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark-bg-gradient);
            background-attachment: fixed;
            color: var(--text-main);
            min-height: 100vh;
        }

        /* Navbar Styling */
        .navbar {
            background: rgba(15, 12, 41, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(139, 92, 246, 0.2);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }

        /* Glassmorphism Cards */
        .glass-panel {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }

        .glass-card {
            background: rgba(30, 30, 30, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 35px -5px rgba(139, 92, 246, 0.25);
            border-color: rgba(139, 92, 246, 0.3);
        }

        /* Buttons */
        .btn-purple {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px -3px rgba(109, 40, 217, 0.4);
        }

        .btn-purple:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(109, 40, 217, 0.5);
            filter: brightness(1.1);
        }

        /* Inputs */
        input[type="text"], input[type="search"] {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(139, 92, 246, 0.3);
            color: white;
            border-radius: 12px;
            padding: 12px 16px;
            outline: none;
            transition: all 0.3s;
        }

        input[type="text"]:focus, input[type="search"]:focus {
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2);
        }

        /* Property Card */
        .property-card {
            background: rgba(20, 20, 40, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .property-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -10px rgba(139, 92, 246, 0.3);
            border-color: rgba(139, 92, 246, 0.3);
        }

        .property-image {
            height: 220px;
            object-fit: cover;
            width: 100%;
            transition: transform 0.3s ease;
        }

        .property-card:hover .property-image {
            transform: scale(1.05);
        }

        /* Nav Link Hover */
        .nav-link {
            color: var(--text-muted);
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--primary-purple);
        }

        .nav-link.active {
            color: var(--primary-purple);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }

        .animate-delay-1 { animation-delay: 0.1s; }
        .animate-delay-2 { animation-delay: 0.2s; }
        .animate-delay-3 { animation-delay: 0.3s; }

        /* Logout Button Animation */
        .logout-btn {
            display: flex;
            align-items: center;
            justify-start;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            background: transparent;
        }

        .logout-btn:hover {
            width: 125px;
            border-radius: 40px;
        }

        .logout-btn .icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            transition: all 0.3s ease;
        }

        .logout-btn:hover .icon {
            width: 27%;
            padding-left: 5px;
        }

        .logout-btn .text {
            position: absolute;
            right: 0;
            width: 0;
            opacity: 0;
            color: white;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .logout-btn:hover .text {
            width: 80%;
            opacity: 1;
            padding-right: 10px;
        }

        /* Notification Badge */
        .notif-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            font-size: 0.7rem;
            font-weight: bold;
            padding: 2px 6px;
            border-radius: 9999px;
        }

        /* Messages Modal */
        .messages-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 200;
            justify-content: center;
            align-items: center;
        }

        .messages-modal.active {
            display: flex;
        }

        .modal-content {
            background: #1a1a2e;
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 16px;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            overflow-y: auto;
        }
    </style>
</head>

<body class="pt-16">
    
    <!-- NAVBAR -->
    <nav class="navbar px-6 py-3">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <!-- Logo -->
            <div class="flex items-center space-x-2">
                <img src="Logo/HSlogo.png" alt="HavenSpace Logo" class="h-8 w-8" />
                <span class="text-xl font-bold text-white">HavenSpace</span>
            </div>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center space-x-8">
                <!-- Search Bar -->
                <form method="GET" action="" class="w-64">
                    <div class="relative">
                        <input type="text" 
                               name="search" 
                               value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                               placeholder="Search properties..."
                               class="w-full pl-10 pr-4 py-2 text-sm">
                        <i class='bx bx-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400'></i>
                    </div>
                </form>

                <!-- Home Link -->
                <a href="home.php" class="nav-link flex items-center gap-1">
                    <i class='bx bx-home-alt text-lg'></i>
                    <span class="text-sm font-medium">Home</span>
                </a>

                <!-- Notifications Dropdown -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="nav-link flex items-center gap-1 relative">
                        <i class='bx bx-bell text-lg'></i>
                        <span class="text-sm font-medium">Notifications</span>
                        <?php if (count($notifications) > 0): ?>
                            <span class="notif-badge"><?php echo count($notifications); ?></span>
                        <?php endif; ?>
                    </button>

                    <div x-show="open" @click.away="open = false"
                         class="absolute right-0 mt-2 w-80 bg-[#1f1f1f] border border-gray-700 rounded-lg shadow-xl z-50 overflow-hidden"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 transform scale-95"
                         x-transition:enter-end="opacity-100 transform scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 transform scale-100"
                         x-transition:leave-end="opacity-0 transform scale-95">
                        <div class="p-3 border-b border-gray-700">
                            <h4 class="text-sm font-semibold text-white">Notifications</h4>
                        </div>
                        <ul class="max-h-64 overflow-y-auto">
                            <?php if (count($notifications) === 0): ?>
                                <li class="px-4 py-3 text-gray-400 text-sm text-center">No notifications yet</li>
                            <?php else: ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <li class="px-4 py-3 border-b border-gray-800 hover:bg-gray-800/50 flex justify-between items-start group">
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-300"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <small class="text-xs text-gray-500">
                                                <?php echo date('M j, Y g:i A', strtotime($notif['created_at'])); ?>
                                            </small>
                                        </div>
                                        <form method="POST" action="" class="ml-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <input type="hidden" name="delete_notif_id" value="<?php echo $notif['notification_id']; ?>">
                                            <button type="submit" 
                                                    class="text-red-400 hover:text-red-300 p-1"
                                                    title="Delete"
                                                    @click.prevent="
                                                        fetch('', {
                                                            method: 'POST',
                                                            body: new FormData($event.target.closest('form')),
                                                            headers: {'X-Requested-With': 'XMLHttpRequest'}
                                                        }).then(() => window.location.reload());
                                                    ">
                                                <i class='bx bx-x text-lg'></i>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Upload Link -->
                <a href="Upload.php" class="nav-link flex items-center gap-1">
                    <i class='bx bx-upload text-lg'></i>
                    <span class="text-sm font-medium">Upload</span>
                </a>

                <!-- Messages Link -->
                <button class="nav-link flex items-center gap-1 form-open-button cursor-pointer">
                    <i class='bx bx-message-dots text-lg'></i>
                    <span class="text-sm font-medium">Messages</span>
                </button>

                <!-- Logout Button -->
                <a href="LOGOUT.SESSION.php" class="logout-btn group">
                    <div class="icon">
                        <svg class="w-[17px]" viewBox="0 0 512 512">
                            <path fill="white" d="M377.9 105.9L500.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L377.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1-128 0c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM160 96L96 96c-17.7 0-32 14.3-32 32l0 256c0 17.7 14.3 32 32 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-64 0c-53 0-96-43-96-96L0 128C0 75 43 32 96 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32z" />
                        </svg>
                    </div>
                    <span class="text">Logout</span>
                </a>

                <!-- Profile Picture -->
                <?php if (!empty($userData['photo_path'])): ?>
                    <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>" 
                         alt="User Profile" 
                         class="w-10 h-10 rounded-full object-cover border-2 border-purple-500">
                <?php else: ?>
                    <div class="w-10 h-10 rounded-full bg-purple-600 flex items-center justify-center text-white font-bold border-2 border-purple-500">
                        <?php echo strtoupper(substr($userData['fname'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button -->
            <button id="mobile-menu-button" class="md:hidden text-white focus:outline-none">
                <i class='bx bx-menu text-2xl'></i>
            </button>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden absolute top-full left-0 w-full bg-[#0f0c29] border-t border-gray-800 py-4 px-6">
            <div class="flex flex-col space-y-4">
                <!-- Mobile Search -->
                <form method="GET" action="">
                    <input type="text" 
                           name="search" 
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                           placeholder="Search properties..."
                           class="w-full">
                </form>

                <a href="home.php" class="nav-link flex items-center gap-2">
                    <i class='bx bx-home-alt text-lg'></i>
                    <span class="text-sm font-medium">Home</span>
                </a>

                <!-- Mobile Notifications -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="nav-link flex items-center gap-2 w-full">
                        <i class='bx bx-bell text-lg'></i>
                        <span class="text-sm font-medium">Notifications</span>
                        <?php if (count($notifications) > 0): ?>
                            <span class="notif-badge"><?php echo count($notifications); ?></span>
                        <?php endif; ?>
                    </button>
                    <div x-show="open" @click.away="open = false" class="mt-2 bg-[#1f1f1f] rounded-lg p-3">
                        <?php if (count($notifications) === 0): ?>
                            <p class="text-gray-400 text-sm">No notifications</p>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <div class="py-2 border-b border-gray-700 last:border-0">
                                    <p class="text-sm text-gray-300"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <small class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($notif['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="Upload.php" class="nav-link flex items-center gap-2">
                    <i class='bx bx-upload text-lg'></i>
                    <span class="text-sm font-medium">Upload</span>
                </a>

                <button class="nav-link flex items-center gap-2 text-left">
                    <i class='bx bx-message-dots text-lg'></i>
                    <span class="text-sm font-medium">Messages</span>
                </button>

                <a href="LOGOUT.SESSION.php" class="nav-link flex items-center gap-2 text-red-400">
                    <i class='bx bx-log-out text-lg'></i>
                    <span class="text-sm font-medium">Logout</span>
                </a>

                <!-- Mobile Profile -->
                <div class="flex items-center gap-3 pt-2 border-t border-gray-800">
                    <?php if (!empty($userData['photo_path'])): ?>
                        <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>" 
                             alt="User Profile" 
                             class="w-10 h-10 rounded-full object-cover">
                    <?php else: ?>
                        <div class="w-10 h-10 rounded-full bg-purple-600 flex items-center justify-center text-white font-bold">
                            <?php echo strtoupper(substr($userData['fname'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($userData['fname'] . ' ' . $userData['lname']); ?></p>
                        <p class="text-xs text-gray-400"><?php echo htmlspecialchars(ucfirst($userData['usertype'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- MESSAGES MODAL -->
    <div class="messages-modal" id="messages-modal">
        <div class="modal-content p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-white">Messages</h3>
                <button class="form_close text-gray-400 hover:text-white">
                    <i class='bx bx-x text-2xl'></i>
                </button>
            </div>
            
            <div class="wrapper1">
                <div class="details1 flex items-center gap-3 mb-4">
                    <?php if (!empty($userData['photo_path'])): ?>
                        <img src="<?php echo htmlspecialchars($userData['photo_path']); ?>" 
                             alt="User Profile" 
                             class="w-10 h-10 rounded-full object-cover">
                    <?php else: ?>
                        <div class="w-10 h-10 rounded-full bg-purple-600 flex items-center justify-center text-white font-bold">
                            <?php echo strtoupper(substr($userData['fname'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <span class="text-white font-medium"><?php echo htmlspecialchars($userData['fname'] . " " . $userData['lname']); ?></span>
                </div>
                
                <hr class="border-gray-700 mb-4">
                
                <div class="search mb-4">
                    <input class="srch w-full" type="text" placeholder="Enter name to search...">
                    <button class="srchicon px-3 py-2 bg-purple-600 rounded-lg text-white">
                        <i class='bx bx-search'></i>
                    </button>
                </div>
                
                <div class="users-list text-gray-400 text-sm">
                    <p class="text-center">No messages yet</p>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <main class="max-w-7xl mx-auto px-6 py-8">
        
        <!-- Welcome Section -->
        <div class="glass-panel p-6 rounded-2xl mb-8 animate-fade-in">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white mb-1">Welcome back, <?php echo htmlspecialchars($userData['fname']); ?>!</h1>
                    <p class="text-gray-400">Find your perfect boarding space today.</p>
                </div>
                <a href="Upload.php" class="btn-purple px-6 py-3 rounded-xl font-medium flex items-center gap-2">
                    <i class='bx bx-plus'></i>
                    List Your Property
                </a>
            </div>
        </div>

        <!-- Section Title -->
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-purple-500/20 flex items-center justify-center">
                <i class='bx bxs-home-alt-2 text-purple-400 text-xl'></i>
            </div>
            <h2 class="text-xl font-semibold text-white">Available Properties</h2>
        </div>

        <!-- Property Grid -->
        <?php if (empty($posts)): ?>
            <div class="glass-panel p-12 rounded-2xl text-center animate-fade-in">
                <i class='bx bx-home-alt-2 text-5xl text-gray-500 mb-4'></i>
                <h3 class="text-xl font-semibold text-white mb-2">No Properties Found</h3>
                <p class="text-gray-400 mb-4">Be the first to list a property or try a different search.</p>
                <a href="Upload.php" class="btn-purple px-6 py-3 rounded-xl inline-flex items-center gap-2">
                    <i class='bx bx-plus'></i>
                    Add Property
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($posts as $index => $post): ?>
                    <div class="property-card glass-panel animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s">
                        <div class="relative overflow-hidden">
                            <?php if (!empty($post['images'])): ?>
                                <img src="<?php echo htmlspecialchars($post['images'][0]); ?>" 
                                     class="property-image" 
                                     alt="<?php echo htmlspecialchars($post['title']); ?>">
                            <?php else: ?>
                                <div class="property-image bg-gray-800 flex items-center justify-center">
                                    <i class='bx bxs-image-alt text-4xl text-gray-600'></i>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Price Badge -->
                            <div class="absolute top-4 right-4 bg-purple-600 text-white px-3 py-1 rounded-lg text-sm font-bold shadow-lg">
                                ₱<?php echo number_format(htmlspecialchars($post['price']), 0); ?>/mo
                            </div>
                        </div>

                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-white mb-2">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </h3>
                            
                            <div class="flex items-center text-gray-400 text-sm mb-3">
                                <i class='bx bx-location-plus text-purple-400 mr-1'></i>
                                <span><?php echo htmlspecialchars($post['roomLocation']); ?></span>
                            </div>

                            <p class="text-gray-400 text-sm line-clamp-2 mb-4">
                                <?php echo htmlspecialchars(trim(html_entity_decode($post['description']))); ?>
                            </p>

                            <!-- Tags -->
                            <div class="flex flex-wrap gap-2 mb-4">
                                <span class="px-3 py-1 rounded-full bg-purple-500/20 text-purple-300 text-xs border border-purple-500/30">
                                    <i class='bx bx-check-circle mr-1'></i>
                                    <?php echo htmlspecialchars($post['availability']); ?>
                                </span>
                                <span class="px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 text-xs border border-blue-500/30">
                                    <i class='bx bx-group mr-1'></i>
                                    Max: <?php echo htmlspecialchars($post['Max_occupants']); ?>
                                </span>
                                <span class="px-3 py-1 rounded-full bg-pink-500/20 text-pink-300 text-xs border border-pink-500/30">
                                    <i class='bx bx-map mr-1'></i>
                                    <?php echo htmlspecialchars($post['Near_landmark']); ?>
                                </span>
                            </div>

                            <!-- Action Button -->
                            <a href="property.post-details.3.php?id=<?php echo $post['post_id']; ?>" 
                               class="btn-purple w-full py-3 rounded-xl font-medium flex items-center justify-center gap-2">
                                <i class='bx bx-show'></i>
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <!-- Scripts -->
    <script src="javascript/home.session.js"></script>
    
    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });

        // Messages Modal
        const modal = document.getElementById('messages-modal');
        const openBtns = document.querySelectorAll('.form-open-button');
        const closeBtn = document.querySelector('.form_close');

        openBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                modal.classList.add('active');
            });
        });

        closeBtn.addEventListener('click', () => {
            modal.classList.remove('active');
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
            }
        });
    </script>
</body>
</html>