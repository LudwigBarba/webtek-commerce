<?php
session_start();

require_once 'admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/about-logout.php"); 
    exit();
}
?>


<!DOCTYPE html>


<html lang="en">

<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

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
    <link href="css/feedback.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        html, body {
            overflow-x: hidden !important;
            width: 100%;
            position: relative;
            margin: 0;
            padding: 0;
            max-width: 100vw;
        }

        .container-fluid {
            width: 100% !important;
            max-width: 100vw !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            overflow-x: hidden !important;
            margin: 0 !important;
        }

        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100% !important;
        }


        * {
            box-sizing: border-box;
        }

        .navbar, .footer {
            width: 100vw !important;
            max-width: 100vw !important;
            left: 0 !important;
            right: 0 !important;
        }


      .feedback-icon {
    font-size: 2.5em;
    cursor: pointer;
    transition: transform 0.3s ease-in-out;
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
        <img src="IMG2/navicon.png" alt="About Us Image" class="img-fluid my-4 wow fadeInUp" style="max-width: 100%; height: auto; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); margin-left:400px;">
    </div>

    <!-- Mission and Vision Section -->
    <div class="container-fluid py-10 my-10" style="background: linear-gradient(rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.8)), url('IMG2/webtek.png') center center; background-size: cover; background-attachment: fixed; height: 200%;">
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
    <!-- About End -->

    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    <?php include 'components/feedback-modal.php'; ?>
    
   
    <!-- Back to Top -->


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Initialize WOW.js
        new WOW().init();
    </script>

</body>

</html>