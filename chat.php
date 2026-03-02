<?php 
  session_start();
  include_once "connect.php";

  // Ensure the user is logged in
  

  // Get user_id from the query string and validate it
  $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;


  // If user_id is invalid (<= 0), redirect to users page
 

  // Fetch the user data for the given user_id
  $sql = mysqli_query($conn, "SELECT * FROM users WHERE UserID = {$user_id}");
  if (mysqli_num_rows($sql) > 0) {
    $row = mysqli_fetch_assoc($sql);
  } else {
    // If user not found, redirect to users page
    header("location: users.php");
    exit();
  }

  // If user found, proceed with the chat page
?>


<link rel="stylesheet" href="php/chat.style.css">
<?php include_once "session-header.php"; ?>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<body>
  <div class="wrapper">
    <section class="chat-area">
      <header>
        <?php 
          $user_id = mysqli_real_escape_string($conn, $_GET['user_id']);
          $sql = mysqli_query($conn, "SELECT * FROM users WHERE UserID = {$user_id}");
          if(mysqli_num_rows($sql) > 0){
            $row = mysqli_fetch_assoc($sql);
          }else{
            header("location: users.php");
          }
        ?>
        <a href="users.php" class="back-icon"><i class="fas fa-arrow-left"></i></a>
      

        <img src="<?php echo $row['photo_path']; ?>" alt="">


        <div class="details">
          <span><?php echo $row['fname']. " " . $row['lname'] ?></span>
          <p><?php echo $row['status']; ?></p>
        </div>
      </header>
      <div class="chat-box">

      </div>
      <form action="#" class="typing-area">
        <input type="text" class="incoming_id" name="incoming_id" value="<?php echo $user_id; ?>" hidden>
        <input type="text" name="message" class="input-field" placeholder="Type a message here..." autocomplete="off">
        <button><i class="fab fa-telegram-plane"></i></button>
      </form>
    </section>
  </div>

  <script src="javascript/chat.js"></script>

</body>

</html>
