<?php
require_once 'admin/config/dbcon.php';
session_start();

// Check if user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: homepage.php");
    exit();
}

// Fetch the DisplayName from the database based on user_id
$user_id = $_SESSION['user_id'];
$sql = "SELECT DisplayName FROM users WHERE Id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if a result was returned
// if ($result->num_rows > 0) {
//     $row = $result->fetch_assoc();
//     $_SESSION['DisplayName'] = $row['DisplayName'];
//     echo "Welcome, " . $_SESSION['DisplayName'] . "!";
// } else {
//     echo "User not found.";
// }

// Don't close the connection here as we'll need it later
$stmt->close();
?>





<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Webtek Philippines Inc</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">


    <!-- Favicon -->
    <link href="IMG2/navicon.png" rel="icon">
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

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="path/to/your/global.css" rel="stylesheet">

    <!-- Add these new stylesheet links -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        /* Fix for modal overflow */
        .swal2-icon.swal2-warning {
            border-color: #6B0000 !important;
            color: #6B0000 !important;
        }

        /* Fix SweetAlert2 overflow */
        .swal2-container {
            padding-right: 0 !important;
        }

        .swal2-popup {
            width: auto !important;
            max-width: 90% !important;
            margin: 0 1rem !important;
        }

        body.swal2-shown {
            padding-right: 0 !important;
            overflow-y: hidden !important;
        }

        .swal2-container.swal2-backdrop-show {
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }
body.modal-open {
    overflow: hidden !important;
    padding-right: 0 !important;
    width: 100% !important;
    position: fixed !important;
}

.modal {
    padding: 0 !important;
    margin: 0 !important;
}

.modal-open .modal {
    overflow-x: hidden !important;
    overflow-y: auto !important;
}

.modal-dialog {
    margin: 1.75rem auto !important;
    max-width: 500px !important;
    width: calc(100% - 2rem) !important;
}

.modal-content {
    max-width: 100% !important;
    margin: 0 auto !important;
    border-radius: 20px !important;
    overflow: hidden !important;
    box-shadow: none !important;
}

.modal-backdrop {
    width: 100vw !important;
    height: 100vh !important;
}

/* Ensure icons don't cause horizontal overflow */
.feedback-icon {
    font-size: 2.5em;
}
@keyframes pulse {
            0% { transform: scale(1.1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1.1); }
        }
        
        .feedback-icon {
            filter: drop-shadow(0 0 2px rgba(0,0,0,0.1));
        }
        
        .feedback-icon:hover {
            filter: drop-shadow(0 0 4px rgba(0,0,0,0.2));
        }
        
        .feedback-icon.selected {
            opacity: 1 !important;
            transform: scale(1.1);
            filter: drop-shadow(0 0 8px rgba(255,215,0,0.5));
        }
        
        .feedback-wrapper {
            display: inline-block;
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
@media (max-width: 576px) {
    .feedback-icon {
        font-size: 2em;
    }
    .modal-dialog {
        margin: 1rem !important;
    }
}
html, body {
            overflow-x: hidden !important;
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

.dropdown-item-admin {
    white-space: nowrap !important;  /* Prevent word break on larger screens */
    color: black !important;  /* Force black text color */
}

@media (max-width: 767.98px) {
    .dropdown-item-admin {
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
    }
}

@media (max-width: 770px) {
    .footer-tagline h1 {
        font-size: 1.5rem;
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .footer-community {
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .footer-community h1 {
        font-size: 1.5rem;
    }
    
    .footer-logos {
        margin: 1rem 0;
    }
    
    .footer-logos img {
        height: 60px !important;
        margin: 0.5rem;
    }
    
    .footer-chatbot {
        justify-content: center !important;
    }
    
    .footer-chatbot img {
        height: 60px !important;
    }
    
    .footer-chatbot img:last-child {
        max-height: 120px !important;
    }
}




@media (min-width: 769px) and (max-width: 1405px) {
    .footer-tagline, .footer-community, .footer-logos, .footer-chatbot {
        flex-basis: 48%; /* Adjust the basis to ensure they fit within the row */
        max-width: 48%;
    }

    .footer-chatbot {
        justify-content: center !important;
    }

    .footer-logos img, .footer-chatbot img {
        height: 80px !important;
    }

    .footer-chatbot img:last-child {
        max-height: 160px !important;
    }
}


.footer-chatbot img:first-child {
    position: relative !important;
    cursor: pointer !important;
}

.footer-chatbot img:first-child::after {
    content: "Provide a Feedback" !important;
    position: absolute !important;
    bottom: 110% !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    background-color: rgba(0, 0, 0, 0.7) !important;
    color: white !important;
    padding: 5px 10px !important;
    border-radius: 5px !important;
    white-space: nowrap !important;
    font-size: 0.8rem !important;
    font-weight: bold !important;
    opacity: 0 !important;
    visibility: hidden !important;
    transition: opacity 0.3s, visibility 0.3s !important;
    z-index: 1000 !important;
    outline: 2px solid white !important; /* Use outline instead of border */
    outline-offset: -2px !important; /* Adjust offset to make outline visible */
}

.footer-chatbot img:first-child:hover::after {
    opacity: 1;
    visibility: visible;
}

body{
    background-color: white !important;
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
    <?php include 'components/header.php'; ?>
    <?php include 'components/feedback-modal.php'; ?>
    
    
    <!-- Navbar End -->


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
<!-- Static Image End -->

<!-- Carousel End -->





<!--NEWS-->
<div class="container-fluid my-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8 col-sm-10 border-bottom border-primary text-center py-4 animated slideInDown" style="background-color: rgba(138, 14, 14, 1);  border-radius: 10px; overflow: hidden;">
            <h1 class="display-4 text-uppercase text-white animated slideInDown">PROJECTS</h1>
        </div>
    </div>
</div>
<div class="container my-5">
    <div class="row row-cols-1 row-cols-md-1 row-cols-lg-3 g-4">
        <?php
        // Optimized query with specific fields and no type checking (since we have an index)
        $sql = "SELECT title, content, url, image_path FROM announcements ORDER BY created_at DESC LIMIT 3";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($announcement = $result->fetch_assoc()) { ?>
                <div class="col">
                    <div class="card h-100 bg-dark text-white wow fadeInUp" data-wow-delay="0.1s">
                        <?php if (!empty($announcement['url'])): ?>
                        <a href="<?= htmlspecialchars($announcement['url']) ?>" target="_blank">
                        <?php endif; ?>
                            <img src="<?= htmlspecialchars($announcement['image_path']) ?>" class="card-img-top" alt="News Image" loading="lazy" style="height: 200px; object-fit: cover;">
                        <?php if (!empty($announcement['url'])): ?>
                        </a>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($announcement['title']) ?></h5>
                            <p class="card-text"><?= htmlspecialchars($announcement['content']) ?></p>
                            <?php if (!empty($announcement['url'])): ?>
                            <a href="<?= htmlspecialchars($announcement['url']) ?>" class="btn" style="background-color: #7F7F7F; color: white;" target="_blank">Read More</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php }
        } else { ?>
            <div class="col-12 text-center text-white">
                <p>No announcements available at the moment.</p>
            </div>
        <?php } ?>
    </div>
</div>

<div class="d-flex justify-content-center mt-4">
    <a href="NEWS.php" class="btn btn-dark text-white border border-white mb-5 px-5" style="color: black;">See More</a>
</div>

</div>


<!--NEWS END-->

<div style="width: 100%; height: 1px; background-color: red; margin: 10px 0; border: none;"></div>

<!--ABOUT-->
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
        and to become the clients' first choice. To offer the best possible products and services.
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
<!--ABOUT END-->





        <!-- Modal feedback -->
      
        <?php include 'components/footer.php'; ?>
        <?php include 'components/chatbot.php'; ?>
          <!--Modal end-->



    <!-- Back to Top -->
  <?php include 'components/contact-modal.php'; ?>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
  

    <!-- Add Feedback Modal -->
    <div class="modal fade" id="feedbackModal" tabindex="-1" aria-labelledby="feedbackModalLabel" aria-hidden="true">
        // ... (copy the feedback modal content) ...
    </div>

    <!-- Add these script tags before the closing body tag -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
       


    document.getElementById('logoutBtn').addEventListener('click', function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Are you sure you want to logout?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#6B0000',
            cancelButtonColor: '#7F7F7F',
            confirmButtonText: 'Yes, logout',
            background: '#ffffff',
            color: '#000000',
            iconColor: '#6B0000'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'logout.php';
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        let selectedRating = 0;
        const feedbackIcons = document.querySelectorAll('.feedback-icon');
        const submitButton = document.getElementById('submitFeedback');
        
        // Initialize Bootstrap tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Handle rating selection
        feedbackIcons.forEach(icon => {
            icon.addEventListener('click', function() {
                const rating = parseInt(this.dataset.rating);
                
                // Reset all icons to dim state and remove effects
                feedbackIcons.forEach(i => {
                    i.style.opacity = '0.7';
                    i.style.animation = '';
                    i.classList.remove('selected');
                    i.style.transform = 'scale(1)';
                    i.style.filter = 'drop-shadow(0 0 2px rgba(0,0,0,0.1))';
                });
                
                // If clicking the same rating again, deselect it
                if (selectedRating === rating) {
                    selectedRating = 0;
                    return;
                }
                
                // Update selected rating and highlight the clicked icon
                selectedRating = rating;
                this.classList.add('selected');
                
                // Add glow effect based on the icon's color
                let glowColor;
                switch(rating) {
                    case 1: glowColor = 'rgba(255,0,0,0.5)'; break;
                    case 2: glowColor = 'rgba(255,140,0,0.5)'; break;
                    case 3: glowColor = 'rgba(255,215,0,0.5)'; break;
                    case 4: glowColor = 'rgba(50,205,50,0.5)'; break;
                    case 5: glowColor = 'rgba(255,20,147,0.5)'; break;
                }
                this.style.filter = `drop-shadow(0 0 8px ${glowColor})`;
                
                // Add pulse animation
                this.style.animation = 'pulse 2s ease-in-out infinite';
            });
        });
        
        // Handle submit button click
        submitButton.addEventListener('click', function() {
            if (selectedRating === 0) {
                Swal.fire({
                    title: 'Please Select a Rating',
                    text: 'Click on one of the emoji faces to rate your experience.',
                    icon: 'warning',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000',
                    iconColor: '#6B0000'
                });
                return;
            }
            
            // Show success message
            Swal.fire({
                title: 'Thank You!',
                text: 'Your feedback has been submitted successfully.',
                icon: 'success',
                confirmButtonColor: '#6B0000',
                background: '#ffffff',
                color: '#000000',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false
            }).then(() => {
                // Close the modal
                const feedbackModal = bootstrap.Modal.getInstance(document.getElementById('feedbackModal'));
                feedbackModal.hide();
                
                // Reset the rating after modal closes
                setTimeout(() => {
                    selectedRating = 0;
                    feedbackIcons.forEach(i => {
                        i.style.opacity = '0.7';
                        i.classList.remove('selected');
                        i.style.transform = 'scale(1)';
                        i.style.filter = 'drop-shadow(0 0 2px rgba(0,0,0,0.1))';
                        i.style.animation = '';
                    });
                }, 200);
            });
        });
    });

    // // Bad words filter
    // const badWords = [
    //     'fuck', 'shit', 'ass', 'bitch', 'dick', 'pussy', 'cock', 'bastard',
    //     'damn', 'cunt', 'puta', 'putangina', 'gago', 'tangina', 'bobo', 'tanga',
    //     'ulol', 'inutil', 'pakyu', 'lintik', 'kupal', 'pakshet', 'leche', 'tarantado'
    // ];

    // function containsBadWords(text) {
    //     const lowerText = text.toLowerCase();
    //     return badWords.some(word => {
    //         const regex = new RegExp(`\\b${word}\\b|${word}`, 'i');
    //         return regex.test(lowerText);
    //     });
    // }

    // // Post submission handling
    // function submitPost() {
    //     // ... (copy the submitPost function from main.js) ...
    // }

    // // Report submission handling
    // function submitReport() {
    //     // ... (copy the submitReport function from main.js) ...
    // }
</script>

 
    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <!-- Template Javascript -->
  

    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>
</body>



</html>