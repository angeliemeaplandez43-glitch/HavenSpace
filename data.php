<?php


while ($row = mysqli_fetch_assoc($query)) {
    $sql2 = "SELECT * FROM messages WHERE 
             (incoming_msg_id = {$row['UserID']} OR outgoing_msg_id = {$row['UserID']}) 
             AND (outgoing_msg_id = {$outgoing_id} OR incoming_msg_id = {$outgoing_id}) 
             ORDER BY msg_id DESC LIMIT 1";
    $query2 = mysqli_query($conn, $sql2);
    $row2 = mysqli_fetch_assoc($query2);

    $result = (mysqli_num_rows($query2) > 0) ? $row2['msg'] : "No message available";
    $msg = (strlen($result) > 28) ? substr($result, 0, 28) . '...' : $result;

    $you = (isset($row2['outgoing_msg_id']) && $outgoing_id == $row2['outgoing_msg_id']) ? "You: " : "";
    $offline = ($row['status'] == "Offline now") ? "offline" : "";
    $hid_me = ($outgoing_id == $row['UserID']) ? "hide" : "";

    // Prepare image tag
    $imgTag = "";
    if (!empty($row['photo_path'])) {
        $imgTag = '<img src="' . htmlspecialchars($row['photo_path']) . '" alt="User Profile" class="w-10 h-10 rounded-full object-cover">';
    }

    $output .= '
    <a href="chat.php?user_id=' . $row['UserID'] . '">
        <div class="content flex items-center gap-4 p-2">
            ' . $imgTag . '
            <div class="details">
                <span class="font-semibold">' . $row['fname'] . ' ' . $row['lname'] . '</span>
                <p class="text-gray-500 text-sm">' . $you . $msg . '</p>
            </div>
        </div>
        <div class="status-dot ' . $offline . '"><i class="fas fa-circle"></i></div>
    </a>';

}
?>
