<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="All.Styles/register1.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Register - HavenSpace</title>
</head>

<body>
    <?php include("Header2.html"); ?>

    <div class="main-content">
        <div class="box">
            <form id="form" class="form" action="register.php" method="POST" enctype="multipart/form-data">
                <p class="title">Register Now</p>
                <p class="message">Signup now and get full access to HavenSpace.</p>
                
                <!-- Error Messages -->
                <?php if (isset($_GET['error'])): ?>
                    <div style="color: red; margin-bottom: 15px; padding: 10px; background: #ffeeee; border-radius: 5px;">
                        <?php 
                        if ($_GET['error'] == 'email_exists') {
                            echo "This email is already registered. Please use a different email or <a href='index.php'>login here</a>.";
                        } elseif ($_GET['error'] == 'photo_required') {
                            echo "Please upload a profile photo.";
                        } elseif ($_GET['error'] == 'file_upload') {
                            echo "Error uploading file. Please try again.";
                        } elseif ($_GET['error'] == 'invalid_file') {
                            echo "Only JPG, JPEG, PNG & GIF files are allowed.";
                        } elseif ($_GET['error'] == 'registration_failed') {
                            echo "Registration failed. Please try again.";
                        }
                        ?>
                    </div>
                <?php endif; ?>

                <div class="flex">
                    <label>
                        <input id="fname" name="fname" placeholder="First name" type="text" class="input" required>
                        <span id="fname_error" style="color: rgb(220, 0, 0); display: none;"></span>
                    </label>

                    <label>
                        <input id="lname" name="lname" placeholder="Last name" type="text" class="input" required>
                        <span id="lname_error" style="color: rgb(220, 0, 0); display: none;"></span>
                    </label>
                </div>

                <label class="inpt">
                    <input id="username" name="username" placeholder="Username" type="text" class="input" required>
                    <span id="username_error" style="color: rgb(220, 0, 0); display: none;"></span>
                </label>

                <label class="inpt">
                    <input id="email" name="email" placeholder="Email" type="email" class="input" required>
                    <span id="email_error" style="color: rgb(220, 0, 0); display: none;"></span>
                </label>

                <!-- Password -->
                <label class="inpt password-wrapper">
                    <input id="password1" placeholder="Password" type="password" class="input" required>
                    <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('password1', this)"></i>
                    <span id="password1_error" style="color: rgb(220, 0, 0); display: none;"></span>
                </label>

                <!-- Confirm Password -->
                <label class="inpt password-wrapper">
                    <input id="password2" name="password" placeholder="Confirm password" type="password" class="input" required>
                    <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('password2', this)"></i>
                    <span id="password_error" style="color: rgb(220, 0, 0); display: none;"></span>
                </label>

                <div class="field image inpt">
                    <label for="user_photo">Upload Profile</label>
                    <input id="user_photo" type="file" name="user_photo" accept="image/x-png,image/gif,image/jpeg,image/jpg" required>
                    <span id="user_photo_error" style="color: rgb(220, 0, 0); display: none;"></span>
                </div>

                <hr style="height: 1px; background-color: rgb(87, 87, 87); border: none;">

                <div class="radio-input">
                    <label>
                        <input type="radio" id="value_1" name="value-radio" value="renter" required />
                        <span>Renter</span>
                    </label>
                    <label>
                        <input type="radio" id="value_2" name="value-radio" value="PropertyOwner" required />
                        <span>Property Owner</span>
                    </label>
                    <div class="selection"></div>
                </div>
                <span id="radio_input_error" style="color: rgb(220, 0, 0); display: none;"></span>

                <button type="submit" class="submit">Submit</button>
                <p class="signin">Already have an account? <a href="index.php">Signin</a></p>
            </form>
        </div>
    </div>

    <script src="javascript/register1.js"></script>
    <script>
        function togglePassword(fieldId, icon) {
            const input = document.getElementById(fieldId);
            const isVisible = input.type === "text";
            input.type = isVisible ? "password" : "text";
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }
    </script>
</body>
</html>