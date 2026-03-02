<?php
session_start();
date_default_timezone_set('Asia/Manila');


$TOKEN = $_SESSION['token'] ?? '';


?>

<?php include("Header2.html"); ?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Change Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Fonts and Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <link rel="stylesheet" href="All.Styles/Changepass.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@100..900&family=Rubik:ital,wght@0,300..900&display=swap" rel="stylesheet">
</head>

<body>

  <form id="resetForm" class="form" method="POST" action="process-reset-password.php">
    <input type="hidden" name="token" value="<?= htmlspecialchars($TOKEN) ?>">

    <p class="form-title">Change Password</p>

    <!-- Error message -->
    <?php if (isset($_SESSION['error'])): ?>
      <div class="error-message" style="color: red; background:none; padding: 10px; margin: 10px 0;">
        <?= htmlspecialchars($_SESSION['error']);
        unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <!-- Success message -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="success-message" style="color: green; background:none; padding: 10px; margin: 10px 0;">
        <?= htmlspecialchars($_SESSION['success']);
        unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>


    <!-- New Password -->
    <div class="input-container password-wrapper">
      <input type="password" id="password1" placeholder="New Password" name="password" required>
      <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('password1', this)"></i>
      <span id="password1_error" class="error-message" style="color: rgb(220, 0, 0); display: none;"></span>
    </div>
    <br>

    <!-- Confirm Password -->
    <div class="input-container password-wrapper">
      <input type="password" id="password_confirmation" placeholder="Repeat New Password" name="password_confirmation" required>
      <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('password_confirmation', this)"></i>
      <span id="password_error" class="error-message" style="color: rgb(220, 0, 0); display: none;"></span>
    </div>



    <button  type="submit" class="submit" id="sendButton">Change</button>
  </form>

  <script src="register1.js"></script>
  <script>
    function togglePassword(inputId, icon) {
      const input = document.getElementById(inputId);
      const isVisible = input.type === "text";
      input.type = isVisible ? "password" : "text";
      
      icon.classList.toggle('fa-eye');
      icon.classList.toggle('fa-eye-slash');
    }
  </script>

</body>

</html>