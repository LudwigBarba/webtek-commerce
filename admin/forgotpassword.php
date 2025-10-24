<?php
session_start();
require '../vendor/autoload.php';
require_once 'config/dbcon.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Only process if it's a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            throw new Exception('Email is required');
        }
        
        // Check if email exists in database
        $stmt = $conn->prepare("SELECT id FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Email not found');
        }
        
        // Generate random 4-digit code
        $verificationCode = sprintf("%04d", rand(0, 9999));
        
        // Store the code and email in session
        $_SESSION['reset_email'] = $email;
        $_SESSION['verification_code'] = $verificationCode;
        $_SESSION['code_expiry'] = time() + (15 * 60); // Code expires in 15 minutes
        
        // Create PHPMailer instance
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->SMTPDebug = 2; // Enable verbose debug output
        $mail->Debugoutput = function($str, $level) {
            error_log("PHPMailer Debug: $str");
        };
        
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'kyusiesports@gmail.com';
        $mail->Password = 'mzfs qefh mjqb calb';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // Recipients
        $mail->setFrom('kyusiesports@gmail.com', 'Webtek');
        $mail->addAddress($email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Verification Code';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #000;'>Password Reset Verification</h2>
                <p>Your verification code is: <strong style='font-size: 24px; color: #000;'>{$verificationCode}</strong></p>
                <p>This code will expire in 15 minutes.</p>
                <p>If you didn't request this password reset, please ignore this email.</p>
            </div>";
        
        $mail->send();
        echo json_encode(['success' => true, 'message' => 'Verification code sent successfully']);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>KyusiEsports Admin</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Favicon -->
    <link href="../img/K.png" rel="icon">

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
        /* Reset font settings */
        * {
            font-family: inherit !important;
        }

        /* Super specific font weight overrides */
        .sidebar-brand-text,
        .nav-item span,
        .nav-link span {
            font-weight: 900 !important;
            font-family: inherit !important;
        }

        .sidebar-brand-text {
            font-size: 1.2rem !important;
        }

        .sidebar-brand-icon img {
            width: 50px;
            height: 50px;
        }

        input::placeholder {
            color: #8C8C8C;
        }

        .carousel-img {
            width: 100%;;
            height: 1000px;
            object-fit: cover;
            object-position: center;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group-text {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            border: none !important;
            background: none !important;
            color: black;
            font-size: 18px;
            z-index: 10;
            pointer-events: auto;
            cursor: pointer;
            padding: 0;
        }

        .input-group .form-control {
            padding-right: 45px !important;
            position: relative;
            z-index: 1;
            width: 100%;
        }

        .custom-input {
            background-color: black;
            color: black;
            border-radius: 12px;
        }

        #inputPasswordLogin, #inputPasswordRegister {
            border-radius: 12px; 
        }
    </style>
</head>
<body style="background-color: white;">

    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="login.html" style="background-color: black; text-decoration: none; padding: 15px;">
            <div class="sidebar-brand-icon">
                <img src="../IMG2/logokyusiyu.jpg" style="width: 50px; height: 50px;">
            </div>
            <div class="sidebar-brand-text mx-3" style="color: white; font-weight: 900 !important;">Webtek</div>
            <div class="d-md-none" style="position: absolute; right: 1rem;">
                <span id="sidebarToggle" style="color: white; cursor: pointer; font-size: 20px; background: none;"></span>
            </div>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
        </div>
    </nav>

    <div class="main-wrapper forgot-password-page">
        <div class="content forgot-password-content">
            <div class="container mt-5 mb-5">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body p-5">
                                <form id="forgotPasswordForm" onsubmit="return handleForgotPassword(event)">
                                    <div class="mb-4">
                                        <label for="email" class="form-label fw-bold" style="color: black;">Email Address</label>
                                        <input type="email" class="form-control" id="email" required 
                                            style="color: black; border: 2px solid black; padding: 12px;">
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg" 
                                            style="background-color: black; border: none;">
                                            Send Verification
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <!-- Right side content can be added here if needed -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        function handleForgotPassword(event) {
            event.preventDefault();
            
            const email = document.getElementById('email').value;
            
            // Show loading state
            Swal.fire({
                title: 'Sending verification code...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Send AJAX request
            fetch('forgotpassword.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `email=${encodeURIComponent(email)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Store email in session storage for the next steps
                    sessionStorage.setItem('resetEmail', email);
                    
                    Swal.fire({
                        title: 'Verification Code Sent!',
                        text: 'Please check your email for the verification code.',
                        icon: 'success',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'enterpin.php';
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message,
                        icon: 'error',
                        confirmButtonColor: '#d33'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'An error occurred. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#d33'
                });
            });
            
            return false;
        }
    </script>
    <!-- Template Javascript -->
    <script src="../js/main.js"></script>
</body>
</html>