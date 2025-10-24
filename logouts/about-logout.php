<?php
session_start();
require_once '../admin/config/dbcon.php';

// Define base path for includes
$basePath = '../';

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

// Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $displayName = trim($_POST['displayName']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        // Basic validation
        if (empty($email) || empty($displayName) || empty($username) || empty($password)) {
            throw new Exception('Please fill in all required fields.');
        }

        // Email format validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }

        // Check if email already exists
        $checkEmail = $conn->prepare("SELECT Email FROM users WHERE Email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        if ($checkEmail->get_result()->num_rows > 0) {
            throw new Exception('Email already exists.');
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $sql = "INSERT INTO users (Email, DisplayName, Username, Password) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $email, $displayName, $username, $hashedPassword);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Your account has been created successfully! Please log in.'
            ]);
        } else {
            throw new Exception('Error creating account: ' . $stmt->error);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['email'];
    $password = $_POST['password'];

    // Retrieve the user data
    $sql = "SELECT * FROM users WHERE Username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verify password
    if ($user && password_verify($password, $user['Password'])) {
        $_SESSION['user_id'] = $user['Id'];
        $_SESSION['username'] = $user['Username'];
        $_SESSION['displayName'] = $user['DisplayName'];
        $_SESSION['photo'] = $user['Photo']; 
        
        // Return success response for AJAX with about.php redirect
        echo json_encode([
            'success' => true,
            'message' => 'Login successful.',
            'redirect' => '../about.php'  // Add redirect path
        ]);
        exit();
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password.'
        ]);
        exit();
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>WEBTEK</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
        <link rel="shortcut icon" href="../IMG2/navicon-logo.png" type="image/x-icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="../lib/animate/animate.min.css" rel="stylesheet">
    <link href="../lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">

    <style>
        html, body {
            background-color: white;
            overflow-x: hidden;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
        }

        .container-fluid {
            width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            overflow-x: hidden !important;
        }

        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }

        .service-item:hover .hover-text {
            opacity: 1;
        }

        .feedback-wrapper {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }

        .feedback-wrapper::after {
            content: 'Provide a Feedback';
            position: absolute;
            top: -30px;
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 14px;
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
            white-space: nowrap;
        }

        .feedback-wrapper:hover::after {
            opacity: 1;
        }

        .feedback-img {
            transition: transform 0.3s ease;
        }

        .feedback-wrapper:hover .feedback-img {
            transform: scale(1.1);
        }
    </style>
</head>

<body>



    <!-- Spinner Start -->
    <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="../index.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="../IMG2/WEBTEKlogo.jpg" alt="logo"  style="width: 250px; height: 50px;">
            </h1>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
                <a href="../index.php" class="nav-item nav-link">Home</a>
                <a href="../SHOP.php" class="nav-item nav-link">SHOP</a>
                <a href="../TEAMS.php" class="nav-item nav-link">SERVICES</a>
                <a href="../NEWS.php" class="nav-item nav-link">GALLERY</a>
                <a href="../CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="../about.php" class="nav-item nav-link active">ABOUT US</a>
              

              
                <!-- LOGIN button with white border -->
                <a href="#" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;" data-bs-toggle="modal" data-bs-target="#LOGINMODAL">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->

    <div class="container">
        <div class="d-flex mt-4">
            <h1 style="color: black;" class="border-bottom border-primary wow fadeInUp">ABOUT US</h1>
        </div>
        <p style="color: black; font-size: 22px;" class="wow fadeInUp">
          W.J Sanguyo Inc was founded in 2016, and we have accomplished so much over the years. To create a customer satisfaction in every aspect, such as reliability, attention to detail, and customer-focused attitudes has always been our goal.

Our Founder and CEO Mr. Wendel J. Sanguyo was inspired to start this company by marketing the products and services of WJS.

At W.J. Sanguyo Inc., we encourage our community to achieve excellence in the timely completion of value-added projects and to become the clients’ first choice. To offer the best possible products and services.
        </p>
        <img src="../IMG2/navicon.png" alt="About Us Image" class="img-fluid my-4 wow fadeInUp" style="max-width: 100%; height: auto; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); margin-left:400px;">
    </div>

    <!-- Mission and Vision Section -->
    <div class="container-fluid py-10 my-10" style="background: linear-gradient(rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.8)), url('../IMG2/webtek.png') center center; background-size: cover; background-attachment: fixed; height: 200%;">
        <div class="container">
            <div class="row">
                <!-- Mission Column -->
                <div class="col-lg-6 mb-5 mb-lg-0 wow fadeInLeft">
                    <div class="text-center text-lg-start">
                        <h2 class="display-4 text-white mb-4" style="font-style: italic;">Our Mission</h2>
                        <p class="text-white" style="font-size: 1.2rem; line-height: 1.8; text-align: justify;">
                            Our mission is to be a leading distributor of innovative and high quality security system, digital signage, wireless solution and solar technology that compliments and enhance the functionality of high performance equipment and to give exceptional service to our customers through hard work, creativity and dedication of the entire organization.
                        </p>
                    </div>
                </div>

                <!-- Vision Column -->
                <div class="col-lg-6 wow fadeInRight">
                    <div class="text-center text-lg-start">
                        <h2 class="display-4 text-white mb-4" style="font-style: italic;">Our Vision</h2>
                        <p class="text-white" style="font-size: 1.2rem; line-height: 1.8; text-align: justify;">
                            We intend to build effective and long-lasting relationship that brings benefit to all. We will continue to grow and improve in order to consistently exceed our customer's expectations not only in size and scope but in quality and profitability. Your concern is our top priority.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
 <?php include __DIR__ . '/../components/contact-modal.php'; ?>
    <style>
        .container-fluid {
            position: relative;
        }
        
        .container-fluid::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 0, 0, 0.1);
            pointer-events: none;
        }
    </style>


    

    <!-- Add styles for team members -->
    <style>
        .team-member {
            transition: transform 0.3s ease;
            margin-bottom: 30px;
        }
        
        .team-member:hover {
            transform: translateY(-10px);
        }

        .team-member img {
            transition: transform 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .team-member:hover img {
            transform: scale(1.05);
        }

        .team-member h5 {
            font-size: 1.2rem;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .team-member p {
            font-size: 1rem;
            margin-bottom: 0;
        }
    </style>

    <!-- About End -->

    <!-- Back to Top -->
    <?php include '../components/footer.php'; ?><!-- Back to Top End -->

    <!-- Include auth modals -->
    <?php include '../components/auth-modals.php'; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Other Libraries -->
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>

    <script>
    window.addEventListener('load', function() {
        if (typeof WOW !== 'undefined') {
            new WOW().init();
        }
    });
    </script>
</body>
</html>