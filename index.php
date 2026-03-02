<?php
// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
include("connect.php");

// Initialize variables
$error_message = "";
$username_value = "";

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process Login Form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Verify CSRF Token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = "Invalid request. Please try again.";
    } else {
        // Sanitize Inputs
        $username = trim($_POST['username']);
        $password = $_POST['password']; // Don't trim password as it might be intentional
        
        // Retain username value for form repopulation (sanitized for HTML output)
        $username_value = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

        // Validation
        if (!empty($username) && !empty($password)) {
            
            // Prepared Statement (Already secure, kept as is)
            $stmt = $conn->prepare("SELECT UserID, username, password, usertype, property_type FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $user_data = $result->fetch_assoc();

                // Verify Password
                if ($user_data && isset($user_data['password']) && password_verify($password, $user_data['password'])) {
                    
                    // Session Regeneration to prevent fixation
                    session_regenerate_id(true);
                    
                    // Set Session Variables
                    $_SESSION['user_id'] = $user_data['UserID'];
                    $_SESSION['username'] = $user_data['username'];
                    $_SESSION['usertype'] = $user_data['usertype'];
                    $_SESSION['property_type'] = $user_data['property_type'];

                    // Redirection Logic (Preserved exactly as requested)
                    if ($user_data['usertype'] == "user") {
                        if ($user_data["property_type"] == "renter") {
                            header("Location: Home22.php");
                            exit;
                        } else if ($user_data["property_type"] == "PropertyOwner") {
                            header("Location: Home.php");
                            exit;
                        }
                    } else if ($user_data['usertype'] == "ADMIN") {
                        header("Location: BoardlinkerAdmin.php");
                        exit;
                    } else {
                        // Fallback for unexpected user types
                        $error_message = "Account configuration error. Please contact support.";
                    }
                } else {
                    $error_message = "Invalid username or password.";
                }
            } else {
                $error_message = "Invalid username or password.";
            }
        } else {
            $error_message = "Please fill in all fields.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="HavenSpace - Find your affordable boarding house today.">
    
    <!-- Favicon -->
    <link rel="icon" href="Logo/HSlogo.png" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Rubik:wght@400;600;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css" />

    <!-- Animations -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- Stylesheet -->
    <link rel="stylesheet" href="All.Styles/index2.css" />

    <title>HavenSpace | Find Your Space</title>
</head>

<body>

    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-btn" aria-label="Toggle Menu">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Navigation -->
    <header class="Header">
        <nav class="nav-container">
            <div class="logo">
                <!-- <img src="Logo/HSlogo.png" alt="HavenSpace Logo" /> -->
            </div>

            <ul class="Nav_items" id="navMenu">
                <li class="Nav_item"><a href="#home" class="Nav_link">Home</a></li>
                <li class="Nav_item"><a href="#AboutUs" class="Nav_link">About Us</a></li>
                <li class="Nav_item"><a href="#contact" class="Nav_link">Contact</a></li>
            </ul>

            <div class="nav-actions">
                <a href="register1.php" class="btn btn-outline">Register</a>
                <button class="btn btn-primary uiverse" id="FormOpen">
                    <span>Login</span>
                    <div class="wrapper">
                        <div class="circle circle-12"></div>
                        <div class="circle circle-11"></div>
                        <div class="circle circle-10"></div>
                        <div class="circle circle-9"></div>
                        <div class="circle circle-8"></div>
                        <div class="circle circle-7"></div>
                        <div class="circle circle-6"></div>
                        <div class="circle circle-5"></div>
                        <div class="circle circle-4"></div>
                        <div class="circle circle-3"></div>
                        <div class="circle circle-2"></div>
                        <div class="circle circle-1"></div>
                    </div>
                </button>
            </div>
        </nav>
    </header>

    <!-- Login Modal Overlay -->
    <div class="home" id="home">
        <div class="form_container">
            <div class="formlogin_form">
                <form action="index.php" id="loginForm" method="POST">
                    <i class="bi bi-x form_close" id="formClose"></i>

                    <h2>Welcome Back</h2>
                    <p class="form-subtitle">Sign in to continue to HavenSpace</p>
                    
                    <!-- Error Message Display -->
                    <?php if (!empty($error_message)): ?>
                        <div class="error-alert"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="input_box">
                        <input type="text" id="username" name="username" placeholder="Username" value="<?php echo $username_value; ?>" required />
                        <i class="uil uil-user username"></i>
                    </div>

                    <div class="input_box">
                        <input type="password" id="password" name="password" placeholder="Password" required />
                        <i class="uil uil-lock password"></i>
                        <i class="uil uil-eye-slash pw_hide"></i>
                    </div>

                    <div class="option_field">
                        <span class="check_box">
                            <input type="checkbox" id="remember">
                            <label for="remember">Remember me</label>
                        </span>
                        <a href="ForgotPassword3.php" class="forgot_pw">Forgot password?</a>
                    </div>

                    <button type="submit" class="button55">Login Now</button>

                    <div class="login_signup">
                        Don't have an account? <a href="register1.php">Sign Up</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Hero Section -->
        <section class="FrontText" id="home">
            <div class="hero-content">
                <h1 class="D1">Find Your Space,</h1>
                <h1 class="D2">Save Your Cash!</h1>
                <h2 class="brand-name">with <span class="highlight">HavenSpace</span></h2>
                <p>Affordable, comfortable stays designed for students and professionals. Feel at home without breaking the bank.</p>
                <a href="#AboutUs" class="btn btn-hero">Explore Now</a>
            </div>
        </section>
    </div>

    <!-- About Section -->
    <section class="Process" id="AboutUs">
        <div class="Sec2Con">
            <div class="card" data-aos="fade-right" data-aos-offset="300" data-aos-easing="ease-in-sine">
                <div class="card__border"></div>
                <div class="card_title__container">
                    <span class="card_title">Why Choose HavenSpace?</span>
                </div>
                <hr class="line" />
                <ul class="card__list">
                    <li class="card__list_item">
                        <span class="check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="check_svg"><path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd"></path></svg></span>
                        <span class="list_text">Hassle-free search</span>
                    </li>
                    <li class="card__list_item">
                        <span class="check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="check_svg"><path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd"></path></svg></span>
                        <span class="list_text">Safe & Verified</span>
                    </li>
                    <li class="card__list_item">
                        <span class="check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="check_svg"><path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd"></path></svg></span>
                        <span class="list_text">Student Friendly</span>
                    </li>
                    <li class="card__list_item">
                        <span class="check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="check_svg"><path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd"></path></svg></span>
                        <span class="list_text">Easy Booking</span>
                    </li>
                </ul>
            </div>

            <div class="AboutUs" data-aos="flip-up" data-aos-offset="400">
                <div class="abt">
                    <h2>About Us</h2>
                    <h3>Welcome to HavenSpace</h3>
                    <p>We are students from <strong>STI Calbayog</strong>, passionate about solving housing problems. We understand the struggles of finding safe, affordable boarding houses. HavenSpace connects responsible tenants with property owners seamlessly.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <h2>How <span class="shine">HavenSpace</span> Works</h2>
        <div class="steps-container">
            <div class="step" data-aos="flip-left">
                <img src="BC/eye2.png" alt="Search">
                <h3>Search</h3>
                <hr>
                <p>Find boarding houses by location & budget.</p>
            </div>
            <div class="step" data-aos="flip-left" data-aos-delay="100">
                <img src="BC/eye.png" alt="View">
                <h3>View</h3>
                <hr>
                <p>Check photos, amenities & reviews.</p>
            </div>
            <div class="step" data-aos="flip-left" data-aos-delay="200">
                <img src="BC/book2.png" alt="Book">
                <h3>Book</h3>
                <hr>
                <p>Reserve online or contact the owner.</p>
            </div>
            <div class="step" data-aos="flip-left" data-aos-delay="300">
                <img src="BC/secure.png" alt="Stay">
                <h3>Stay</h3>
                <hr>
                <p>Enjoy your verified new home.</p>
            </div>
        </div>
    </section>

    <!-- Who Are We -->
    <section class="WHOWREWE">
        <div class="DISPLAYF">
            <div class="Whoarewe" data-aos="fade-right">
                <div class="wrw">
                    <h2>Who Are We?</h2>
                    <p>We are IT students from <strong>STI Calbayog</strong>. Our mission is to bridge the gap between property owners and tenants through technology, ensuring affordability and convenience.</p>
                </div>
            </div>
            <img class="img2" src="BC/bdlaptop.png" alt="Team working" data-aos="fade-left">
        </div>
    </section>

    <!-- Map Section -->
    <section class="MAP" id="contact">
        <div class="map_conatainer">
            <div class="boxxx" data-aos="fade-right">
                <h1>Our Location</h1>
                <p>Based in <strong>STI Calbayog</strong>, we understand the local student housing market better than anyone. We are dedicated to helping you find a place that feels like home.</p>
                <hr>
            </div>
            <div class="map-wrapper" data-aos="fade-left">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3393.6559716358147!2d124.60221257437937!3d12.064954088173318!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3309d956659c65d9%3A0x19103b3a4d431115!2sSTI%20Education%20Center%20Calbayog!5e1!3m2!1sen!2sph!4v1771044016105!5m2!1sen!2sph" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <?php include("contact.html"); ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true
        });
    </script>
    <script src="javascript/index2.js"></script>
</body>

</html>