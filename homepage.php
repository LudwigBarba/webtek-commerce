<?php
require_once 'admin/config/dbcon.php';
session_start();

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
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
            throw new Exception('This email is already registered.');
        }

        // Check if username already exists
        $checkUsername = $conn->prepare("SELECT Username FROM users WHERE Username = ?");
        $checkUsername->bind_param("s", $username);
        $checkUsername->execute();
        if ($checkUsername->get_result()->num_rows > 0) {
            throw new Exception('This username is already taken.');
        }

        // Password strength validation
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters long.');
        }

        // Hash password and insert user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (DisplayName, Username, Password, Email) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $displayName, $username, $hashedPassword, $email);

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
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE Username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify password (banned_users check removed)
        if (password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user['Id'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['display_name'] = $user['DisplayName'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful!',
                'redirect' => 'index.php'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid username or password'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password'
        ]);
    }
    exit();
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
    <link href="img/favicon.ico" rel="icon">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"/>
    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
 <link rel="shortcut icon" href="IMG2/navicon-logo.png" type="image/x-icon">
    
    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    <style>
        input::placeholder {
    color: #8C8C8C; 
}

.carousel-img {
    width: 100%;
    height: auto;
    object-fit: cover;
    object-position: center;
    padding: 20px;
    max-width: 800px;
    margin: 0 auto;
    display: block;
}

@media (max-width: 768px) {
    .carousel-img {
        width: 100%;
        padding: 10px;
        margin: 0;
    }
    .product-categories {
        position: relative !important;
        width: 100% !important;
        transform: none !important;
        margin-top: 20px;
        right: auto !important;
        top: auto !important;
    }
}

.input-group {
    position: relative;
}

.input-group-text {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: white; 
    font-size: 18px;
    cursor: pointer;
}

.input-group .form-control {
    padding-right: 40px; 
}

.custom-input {
    background-color: #2F2F2F;
    color: white;
    border: 1px solid white;
    border-radius: 12px;
}

#inputPassword1, #inputPassword2 {
    border-radius: 12px; 
}

.password-container {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    z-index: 10;
    color: white;
    padding: 5px;
}

.password-toggle i {
    font-size: 18px;
}

.form-control {
    padding-right: 40px !important;
}

input::placeholder {
    color: #8C8C8C;
}
html, body {
            background-color: White;
            overflow-x: hidden;
            /* width: 100%; */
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

        input::placeholder {
    color: #8C8C8C;
}



#inputPasswordLogin, #inputPasswordRegister {
    border-radius: 12px; 
}

    /* Category Preview Styles */
    .category-link {
        position: relative;
        transition: all 0.3s ease;
    }

    .category-preview {
        position: absolute;
        left: 100%;
        top: 50%;
        transform: translateY(-50%);
        background: white;
        padding: 10px;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
        display: none;
        z-index: 1000;
        margin-left: 10px;
    }

    .preview-image {
        width: 200px;
        height: 150px;
        object-fit: cover;
        border-radius: 6px;
    }

    .category-link:hover {
        background-color: #f8f9fa;
    }

    .category-link:hover .category-preview {
        display: block;
    }

    @media (max-width: 768px) {
        .category-preview {
            display: none !important;
        }
    }
    </style>
</head>
<body> 
  

    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="homepage.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="IMG2/WEBTEKlogo.jpg" alt="logo" style="width: 250px; height: 50px;">
            </h1>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
                <a href="index.php" class="nav-item nav-link active">Home</a>
              <a href="SHOP.php" class="nav-item nav-link">SHOP</a>
                <a href="TEAMS.php" class="nav-item nav-link">SERVICES</a>
                <a href="NEWS.php" class="nav-item nav-link">GALLERY</a>
                 <a href="CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="about.php" class="nav-item nav-link">ABOUT US</a>
               
      
             
                <!-- LOGIN button with white border -->
                <a href="#" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;" data-bs-toggle="modal" data-bs-target="#LOGINMODAL">LOGIN</a>
            </div>
        </div>
    </nav>
    
    
    <?php include 'components/auth-modals.php'; ?>
  



<!-- Carousel Start -->
<!-- Static Image Start -->
<div class="d-flex position-relative flex-column flex-md-row">
    <div class="container-fluid p-0 wow fadeInLeft" data-wow-delay="0.1s" style="flex: 1;">
        <img class="carousel-img" src="IMG2/a-4.webp" alt="Image">
    </div>
    
    <!-- Product Categories -->
    <div class="product-categories position-md-relative" style="right: 20px; top: 50%;  width: 300px; background-color: white; border-radius: 10px; padding: 20px; box-shadow: 0 0 20px rgba(0,0,0,0.1);">
        <h2 class="text-danger mb-4 text-uppercase" style="font-size: 1.5rem; font-weight: bold;">PRODUCT CATEGORIES</h2>
        <div class="categories-list">
            <a href="SHOP.php#sale-items" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-tag-fill text-danger me-2"></i>
                <span>On Sale Items!</span>
                <div class="category-preview">
                    <img src="IMG2/rotating-kiosk.jpg" alt="Sale Items" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#popular-items" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <span class="material-symbols-outlined text-danger me-2">whatshot</span>
                <span>Popular Items</span>
                <div class="category-preview">
                    <img src="IMG2/hikvision.jpg" alt="Popular Items" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#cctv-cameras" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-camera-fill text-danger me-2"></i>
                <span>CCTV Cameras</span>
                <div class="category-preview">
                    <img src="IMG2/dahua.jpg" alt="CCTV Cameras" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#led-displays" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-display text-danger me-2"></i>
                <span>LED Display Panels</span>
                <div class="category-preview">
                    <img src="IMG2/rotating-kiosk.jpg" alt="LED Displays" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#access-locks" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-door-closed-fill text-danger me-2"></i>
                <span>Access Door Locks</span>
                <div class="category-preview">
                    <img src="IMG2/access-control.jpg" alt="Access Door Locks" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#fire-alarm" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <span class="material-symbols-outlined text-danger me-2">emergency_heat</span>
                <span>Fire Detection Alarm System</span>
                <div class="category-preview">
                    <img src="IMG2/fire-alarm.jpg" alt="Fire Alarm Systems" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#solar-lights" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-lamp-fill text-danger me-2"></i>
                <span>Solar Street Lights</span>
                <div class="category-preview">
                    <img src="IMG2/solar-light.jpg" alt="Solar Street Lights" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#solar-panels" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-sun-fill text-danger me-2"></i>
                <span>Solar Panels</span>
                <div class="category-preview">
                    <img src="IMG2/solar-panel.jpg" alt="Solar Panels" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#pa-systems" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <i class="bi bi-megaphone-fill text-danger me-2"></i>
                <span>Public Address Systems</span>
                <div class="category-preview">
                    <img src="IMG2/pa-system.jpg" alt="PA Systems" class="preview-image">
                </div>
            </a>
            <a href="SHOP.php#biometrics" class="d-flex align-items-center mb-3 text-decoration-none text-dark category-link">
                <span class="material-symbols-outlined text-danger me-2">fingerprint</span>
                <span>Biometrics Access Control</span>
                <div class="category-preview">
                    <img src="IMG2/biometric.jpg" alt="Biometric Access" class="preview-image">
                </div>
            </a>
        </div>
    </div>
</div>

<!-- LED Display Section Start -->
<div class="container-fluid py-5" style="background-color: white;">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="led-display wow fadeInUp" data-wow-delay="0.1s">
                    <img src="IMG2/cctv1.png" alt="LED Display 1" class="img-fluid" style="border-radius: 10px; transform: perspective(1000px) rotateY(-15deg);">
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="led-display wow fadeInUp" data-wow-delay="0.2s">
                    <img src="IMG2/cctv2.png" alt="LED Display 2" class="img-fluid" style="border-radius: 10px; transform: perspective(1000px) rotateY(-5deg);">
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="led-display wow fadeInUp" data-wow-delay="0.3s">
                    <img src="IMG2/cctv3.png" alt="LED Display 3" class="img-fluid" style="border-radius: 10px; transform: perspective(1000px) rotateY(5deg);">
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="led-display wow fadeInUp" data-wow-delay="0.4s">
                    <img src="IMG2/cctv4.png" alt="LED Display 4" class="img-fluid" style="border-radius: 10px; transform: perspective(1000px) rotateY(15deg);">
                </div>
            </div>
        </div>
        <div class="text-end mt-4">
            <h2 class="text-danger display-4 wow fadeInUp" data-wow-delay="0.5s" style="font-weight: bold;">SECURITY AND DISPLAY</h2>
            <p class="text-danger wow fadeInUp" data-wow-delay="0.6s" style="font-size: 1.5rem;">AVAIL NOW!</p>
        </div>
    </div>
</div>
<!-- LED Display Section End -->
<!-- Product categories -->
<div style="" >





</div>
























<!-- Static Image End -->

<!-- Carousel End -->



<!--NEWS-->

<!-- PROJECTS CAROUSEL START -->
<div class="container-fluid my-5">
    <div class="row justify-content-center ">
        <div class="col-lg-5 col-md-8 col-sm-10 border-bottom border-primary text-center py-4 animated slideInDown" style="background-color: rgba(138, 14, 14, 1);  border-radius: 10px; overflow: hidden;">
            <h1 class="display-4 text-uppercase text-white animated slideInDown">PROJECTS</h1>
        </div>
    </div>
</div>
<div class="container my-5">
    <?php
    // Fetch both news and tournament announcements
    $sql = "SELECT * FROM announcements WHERE type IN ('news', 'tournament') ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    ?>
    <div id="projectsCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach ($announcements as $idx => $announcement): ?>
                <button type="button" data-bs-target="#projectsCarousel" data-bs-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>" aria-current="<?= $idx === 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $idx+1 ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($announcements as $idx => $announcement): ?>
            <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                <div class="row justify-content-center align-items-center" style="background: #181717ff; border-radius: 20px; min-height: 350px;">
                    <div class="col-lg-6 d-flex justify-content-center align-items-center">
                        <?php if (!empty($announcement['url'])): ?>
                        <a href="<?= htmlspecialchars($announcement['url']) ?>" target="_blank">
                        <?php endif; ?>
                        <img src="<?= $announcement['image_path'] ?>" class="d-block" alt="..." style="max-height: 300px; max-width: 100%; object-fit: contain; border-radius: 10px; background: #fff; padding: 10px;">
                        <?php if (!empty($announcement['url'])): ?>
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-6 text-white text-center text-lg-start p-4">
                        <h2 class="fw-bold text-uppercase" style="font-size: 2.5rem; letter-spacing: 2px;"> <?= htmlspecialchars($announcement['title']) ?> </h2>
                        <p style="font-size: 1.2rem;"> <?= htmlspecialchars($announcement['content']) ?> </p>
                        <?php if (!empty($announcement['url'])): ?>
                    
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#projectsCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#projectsCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
    <div class="d-flex justify-content-center mt-4">
        <a href="logouts/news-logout.php" class="btn btn-dark text-white border border-white mb-5 px-5" style="color: black;">See More</a>
    </div>
</div>
<!-- PROJECTS CAROUSEL END -->

<!--NEWS END-->




<div>
<div style="width: 100%; height: 1px; background-color: red; margin: 10px 0; border: none;"></div>
<!-- ABOUT SECTION -->
<section style="background: linear-gradient(to right, rgba(0,0,0,0.9), rgba(0,0,0,0.7)), url('IMG2/bg-office.jpg') center/cover no-repeat; padding: 80px 0; color: white;">
  <div style="max-width: 1200px; margin: auto; display: flex; align-items: center; justify-content: space-between; gap: 50px; flex-wrap: wrap;">
    
    <!-- TEXT CONTENT -->
    <div style="flex: 1; min-width: 300px;">
      <h5 style="color: #ccc; font-weight: 600;">About Us</h5>
      <h1 style="color: #e60000; font-size: 40px; font-weight: 800; margin: 10px 0;">Who We Are</h1>
      <p style="line-height: 1.7; font-size: 18px; color: #f5f5f5; max-width: 600px;">
        W.J Sanguyo Inc was founded in 2016, and we have accomplished so much over the years. 
        To create a customer satisfaction in every aspect, such as reliability, attention to detail, 
        and customer-focused attitudes has always been our goal.
        <br><br>
        We encourage our community to achieve excellence in the timely completion of value-added projects 
        and to become the clients’ first choice. To offer the best possible products and services.
      </p>
     <a href="about.php">
  <button style="background-color: #e60000; color: white; border: none; 
                 padding: 12px 25px; border-radius: 6px; margin-top: 20px; 
                 cursor: pointer; font-weight: bold;">
    Read More
  </button>
</a>

    </div>

    <!-- IMAGE -->
    <div style="flex: 1; min-width: 300px; text-align: center;">
      <img src="IMG2/we.are.png" alt="Office Image" 
           style="width: 100%; max-width: 550px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.4);">
    </div>
  </div>
</section>

<!-- Popular Products Section -->
<section class="py-5" style="background-color: white;">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="display-5 text-dark mb-0 wow fadeInUp" data-wow-delay="0.1s">Popular Products</h1>
            <div class="d-flex align-items-center">
                <p class="mb-0 me-3 text-dark">Curated Collection for Your Ultimate Shopping Experience!</p>
                <a href="SHOP.php" class="btn btn-danger px-4">View all</a>
            </div>
        </div>
        <div class="row g-4">
            <!-- Product 1 -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.1s">
                <div class="card border-0 shadow h-100">
                    <img src="IMG2/rotating-kiosk.jpg" class="card-img-top" alt="Digital Signage Rotating Kiosk">
                    <div class="card-body">
                        <h5 class="card-title">Rotating Kiosk</h5>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>43 Inch Screen</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Touch screen</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>1080P/1920 Resolution</li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- Product 2 -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.2s">
                <div class="card border-0 shadow h-100">
                    <img src="IMG2/dahua.jpg" class="card-img-top" alt="DAHUA 5 CCTV Camera Package">
                    <div class="card-body">
                        <h5 class="card-title">DAHUA 5 CCTV Camera Package</h5>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>5 CCTV Cameras</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Complete Package</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Professional Installation</li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- Product 3 -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.3s">
                <div class="card border-0 shadow h-100">
                    <img src="IMG2/hikvision.jpg" class="card-img-top" alt="HIKVision 5 CCTV Camera Packages">
                    <div class="card-body">
                        <h5 class="card-title">HIKVision 5 CCTV Camera Packages</h5>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>5 CCTV Cameras</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>HIKVision Quality</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Full Installation</li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- Product 4 -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.4s">
                <div class="card border-0 shadow h-100">
                    <img src="IMG2/fire-alarm.jpg" class="card-img-top" alt="WEBTEK CONVENTIONAL FIRE ALARM SYSTEM">
                    <div class="card-body">
                        <h5 class="card-title">WEBTEK CONVENTIONAL FIRE ALARM SYSTEM</h5>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Complete System</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>Professional Setup</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2"></i>24/7 Support</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!--ABOUT END-->
<!-- WHY CHOOSE US START -->
<section class="text-center py-5" style="background-color: #fcfcfcff; color: black;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 text-center mb-5">
                <h1 class="display-4 text-danger mb-4 wow fadeInUp" data-wow-delay="0.1s">Why Choose Us</h1>
                <p class="lead mb-4 wow fadeInUp" data-wow-delay="0.2s" style="font-size: 1.2rem; color: #333;">
                    W.J Sanguyo Incorporated is the leading provider and installer of security and electronic products nationwide. 
                    We have proven expertise in system application and installation for private and government sector nationwide.
                </p>
                <div style="width: 60px; height: 3px; background-color: #e60000; margin: 0 auto 50px;"></div>
            </div>
        </div>
        <div class="row g-4">
            <!-- Nationwide -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.1s">
                <div class="text-center mb-4">
                    <i class="bi bi-truck text-danger display-4 mb-3"></i>
                    <h4 class="mb-3">Nationwide</h4>
                    <p class="mb-0">Products and services are available nationwide.</p>
                </div>
            </div>
            <!-- Affordable Prices -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.3s">
                <div class="text-center mb-4">
                    <i class="bi bi-tags text-danger display-4 mb-3"></i>
                    <h4 class="mb-3">Affordable Prices</h4>
                    <p class="mb-0">We provide high quality at affordable prices, ensuring excellent value without any compromise.</p>
                </div>
            </div>
            <!-- High Quality -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.5s">
                <div class="text-center mb-4">
                    <i class="bi bi-star text-danger display-4 mb-3"></i>
                    <h4 class="mb-3">High Quality</h4>
                    <p class="mb-0">Premium products known for their superior quality and reliability.</p>
                </div>
            </div>
            <!-- Money Back Guarantee -->
            <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="0.7s">
                <div class="text-center mb-4">
                    <i class="bi bi-shield-check text-danger display-4 mb-3"></i>
                    <h4 class="mb-3">Money Back Guarantee</h4>
                    <p class="mb-0">Shop confidently with our money-back guarantee for your satisfaction assured.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- WHY CHOOSE US END -->








<?php include 'components/footer.php'; ?>
<?php include 'components/chatbot.php'; ?>
<?php include 'components/feedback-modal.php'; ?>








    
    <?php include __DIR__ . '/components/contact-modal.php'; ?>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>



    <script>
        // Login Modal: Password toggle
        const passwordFieldLogin = document.getElementById('inputPassword1');
        const eyeSlashIconLogin = document.getElementById('eye-slash-login');
        const eyeOpenIconLogin = document.getElementById('eye-open-login');

        // Register Modal: Password toggle
        const passwordFieldRegister = document.getElementById('inputPassword2');
        const eyeSlashIconRegister = document.getElementById('eye-slash-register');
        const eyeOpenIconRegister = document.getElementById('eye-open-register');

        // Function to toggle password visibility in Login Modal
        document.querySelector('#eye-slash-login').parentElement.addEventListener('click', function() {
            if (passwordFieldLogin.type === "password") {
                passwordFieldLogin.type = "text";
                eyeSlashIconLogin.classList.add('d-none');
                eyeOpenIconLogin.classList.remove('d-none');
            } else {
                passwordFieldLogin.type = "password";
                eyeOpenIconLogin.classList.add('d-none');
                eyeSlashIconLogin.classList.remove('d-none');
            }
        });

        // Function to toggle password visibility in Register Modal
        document.querySelector('#eye-slash-register').parentElement.addEventListener('click', function() {
            if (passwordFieldRegister.type === "password") {
                passwordFieldRegister.type = "text";
                eyeSlashIconRegister.classList.add('d-none');
                eyeOpenIconRegister.classList.remove('d-none');
            } else {
                passwordFieldRegister.type = "password";
                eyeOpenIconRegister.classList.add('d-none');
                eyeSlashIconRegister.classList.remove('d-none');
            }
        });

        // Add this to your existing JavaScript
        $('#LOGINMODAL').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false);
});


$('#registerModal').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false); 
});
    </script>





    <!-- Template Javascript -->
    <script src="js/main.js"></script>

    <!-- Add SweetAlert2 CSS and JS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    // Login form submission
    $('#form1').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            type: 'POST',
            url: 'homepage.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Show success message
                    Swal.fire({
                        title: 'Welcome Back!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        background: '#ffffff',
                        color: '#000000'
                    }).then(() => {
                        window.location.href = 'index.php';
                    });
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error',
                        text: response.message,
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            }
        });
    });

    // Registration form submission
    $('#form2').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            type: 'POST',
            url: 'homepage.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Welcome to WEBTEK!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        background: '#ffffff',
                        color: '#000000'
                    }).then(() => {
                        // Close registration modal and open login modal
                        $('#registerModal').modal('hide');
                        $('#LOGINMODAL').modal('show');
                        // Clear the form
                        $('#form2')[0].reset();
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: response.message,
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000'
                });
            }
        });
    });
    </script>
    <script src="js/feedback.js"></script>
</body>

</html>