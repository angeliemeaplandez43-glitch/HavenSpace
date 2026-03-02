<?php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once "connect.php";

// Validate user session
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validate and sanitize user_id
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if (!$user_id || $user_id <= 0) {
    header("Location: users.php");
    exit();
}

// Fetch user profile data
$stmt = $conn->prepare("SELECT UserID, fname, lname, status, photo_path FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: users.php");
    exit();
}

$user_data = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?= htmlspecialchars($user_data['fname'] . ' ' . $user_data['lname']); ?></title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .chat-box::-webkit-scrollbar { width: 6px; }
        .chat-box::-webkit-scrollbar-thumb { background-color: #7c3aed; border-radius: 3px; }
        .message { margin-bottom: 12px; max-width: 70%; padding: 8px 12px; border-radius: 12px; word-wrap: break-word; }
        .message.outgoing { background-color: #7c3aed; color: white; margin-left: auto; }
        .message.incoming { background-color: #1f2937; color: white; display: flex; align-items: flex-start; gap: 8px; }
        .profile-pic { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-purple-900 to-indigo-900 text-gray-100 font-sans min-h-screen">

<!-- Navbar -->
<nav class="fixed top-0 w-full backdrop-blur-md bg-black/60 border-b border-purple-700 z-50">
    <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-3">
        <div class="flex items-center gap-2">
            <img src="Logo/HSlogo.png" class="h-8 w-8" />
            <span class="text-xl font-bold text-purple-400">HavenSpace</span>
        </div>
        <div class="flex gap-4 items-center">
            <button onclick="window.history.back()" class="px-4 py-2 bg-purple-600 rounded-lg hover:bg-purple-500 transition text-white font-medium">
                <i class="fas fa-arrow-left mr-2"></i>Go Back
            </button>
            <a href="LOGOUT.SESSION.php" class="px-4 py-2 bg-red-600 rounded-lg hover:bg-red-500 transition text-white font-medium">Logout</a>
        </div>
    </div>
</nav>

<main class="pt-28 max-w-4xl mx-auto px-4 pb-12">

    <div class="bg-black/60 rounded-2xl p-6 sm:p-10 shadow-lg flex flex-col">
        <!-- Chat Header -->
        <div class="flex items-center gap-4 mb-6">
            <img src="<?= htmlspecialchars($user_data['photo_path']); ?>" class="h-16 w-16 rounded-full object-cover border-2 border-purple-400">
            <div>
                <h2 class="text-2xl font-bold text-purple-400"><?= htmlspecialchars($user_data['fname'] . ' ' . $user_data['lname']); ?></h2>
                <p class="text-gray-300"><?= htmlspecialchars($user_data['status']); ?></p>
            </div>
        </div>

        <!-- Chat Box -->
        <div id="chat-box" class="chat-box bg-gray-800 p-4 rounded-xl h-96 overflow-y-auto mb-4">
            <!-- Messages dynamically loaded -->
        </div>

        <!-- Typing Area -->
        <form id="message-form" class="flex gap-2">
            <input type="hidden" name="incoming_id" value="<?= $user_id; ?>">
            <input type="text" name="message" class="flex-1 bg-gray-700 text-white p-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-400"
                   placeholder="Type a message..." autocomplete="off" required>
            <button type="submit" class="bg-purple-600 px-4 py-3 rounded-xl hover:bg-purple-500 transition text-white">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('message-form');
    const chatBox = document.getElementById('chat-box');
    const messageInput = form.querySelector('input[name="message"]');
    const incomingId = form.querySelector('input[name="incoming_id"]').value;

    let isFetching = false;

    const fetchMessages = () => {
        if (isFetching) return;
        isFetching = true;

        fetch('show.msg.msg.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `incoming_id=${encodeURIComponent(incomingId)}`
        })
        .then(res => res.text())
        .then(html => {
            chatBox.innerHTML = html;
            chatBox.scrollTop = chatBox.scrollHeight;
            isFetching = false;
        })
        .catch(err => { console.error(err); isFetching = false; });
    };

    form.addEventListener('submit', e => {
        e.preventDefault();
        const message = messageInput.value.trim();
        if (!message) return;

        fetch('sendmsg.msg.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `incoming_id=${encodeURIComponent(incomingId)}&message=${encodeURIComponent(message)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                messageInput.value = '';
                fetchMessages();
            } else {
                console.error(data.error || 'Message sending failed');
            }
        })
        .catch(err => console.error(err));
    });

    // Poll for new messages every second
    setInterval(fetchMessages, 1000);
    fetchMessages();
});
</script>

</body>
</html>