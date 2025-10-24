<?php
session_start();

require_once 'admin/config/dbcon.php'; // Database connection (if needed)

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/contact-logout.php"); 
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Webtek Philippines Incorporated</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Favicon -->
    <link href="img2/navicon-logo.png" rel="icon">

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
    <link href="css/feedback.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/comm-logout.css" rel="stylesheet">
    <link rel="stylesheet" href="css/post.css">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .mb-4{
            color: black;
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
        .reply-form {
            width: 100%;
            margin-top: 10px;
        }

        .input-group {
            width: 100%;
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

    </style>
    <link href="path/to/your/global.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/feedback.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .mb-4{
            color: black;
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
        .reply-form {
            width: 100%;
            margin-top: 10px;
        }

        .input-group {
            width: 100%;
        }

        @media (max-width: 770px) {
    .footer-tagline h1 {
        font-size: 1.5rem;
        text-align: center;
        margin-bottom: 1rem;
    }
}

        .contact-form-container {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .form-control {
            border: 1px solid #ddd;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .form-control:focus {
            border-color: #6B0000;
            box-shadow: 0 0 0 0.2rem rgba(107, 0, 0, 0.25);
        }

        .btn-submit {
            background-color: #6B0000;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn-submit:hover {
            background-color: #8B0000;
        }

        .contact-info-box {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        .contact-info-box i {
            color: #6B0000;
            font-size: 24px;
            margin-right: 10px;
        }

        .map-container {
            height: 400px;
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
    </style>
    

      <?php include 'components/chatbot.php'; ?>

<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <?php 
        // Ensure notification bell stays consistent
        $parent_page = 'COMMUNITY';
        include 'components/header.php'; 
    ?>

    <!-- Contact Section Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mb-5 wow fadeInUp">
                <h1 class="display-4 text-dark mb-3">Contact Us</h1>
            </div>
            
            <div class="row">
                <!-- Office Location Section -->
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div class="contact-info-box mb-4">
                        <h2 class="text-dark mb-4">Office Location</h2>
                        <!-- Google Map -->
                        <div class="map-container">
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2044.7847445376012!2d121.02907324656277!3d14.653695633284782!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397b7508b941e5b%3A0x416cfcb984b5251!2sJPS%20Construction%20Supplies%20Trading!5e0!3m2!1sen!2sph!4v1759733902342!5m2!1sen!2sph"
                                width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                    </div>
                </div>

                <!-- Contact Form Section -->
                <div class="col-lg-6">
                    <div class="contact-form-container">
                        <h2 class="text-dark mb-4">Get in touch with us.</h2>
                        <p class="text-muted mb-4">We're here to help with your questions or concerns.</p>
                        
                        <form id="contactForm" action="process_contact.php" method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="firstName" placeholder="First Name" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="lastName" placeholder="Last Name" required>
                                </div>
                            </div>
                            <input type="email" class="form-control" name="email" placeholder="Email" required>
                            <textarea class="form-control" name="message" rows="5" placeholder="Your Message" required></textarea>
                            <button type="submit" class="btn btn-submit">Submit</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Contact Section End -->

    <!-- Footer -->
    <?php include 'components/footer.php'; ?>
    <?php include 'components/feedback-modal.php'; ?>

    <!-- Back to Top -->


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>

    <script>
        // Initialize WOW.js
        new WOW().init();

        // Contact Form Submission
        $('#contactForm').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                type: 'POST',
                url: $(this).attr('action'),
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Your message has been sent successfully.',
                            icon: 'success',
                            confirmButtonColor: '#6B0000'
                        }).then(() => {
                            $('#contactForm')[0].reset();
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message || 'Something went wrong. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#6B0000'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Something went wrong. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#6B0000'
                    });
                }
            });
        });
    </script>

</body>
</html>
