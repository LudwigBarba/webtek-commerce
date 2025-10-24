<?php
session_start();

// Include PHPMailer library
require 'vendor/autoload.php';
require_once 'admin/config/dbcon.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('Asia/Manila'); 

$message = '';
$messageType = '';

// Check if there's a message in session to display
if (isset($_SESSION['message']) && isset($_SESSION['messageType'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['messageType'];
    // Clear the message after displaying
    unset($_SESSION['message']);
    unset($_SESSION['messageType']);
}

// Clear all reset-related sessions if coming from a successful reset
if (isset($_SESSION['password_reset_success'])) {
    unset($_SESSION['reset_link_sent']);
    unset($_SESSION['reset_link_time']);
    unset($_SESSION['override_cooldown']);
    unset($_SESSION['password_reset_success']);
}

// Check if reset link was already sent within the last hour
if (isset($_SESSION['reset_link_sent']) && isset($_SESSION['reset_link_time'])) {
    $timeDiff = time() - $_SESSION['reset_link_time'];
    
    // Only apply cooldown if there's no successful reset
    if ($timeDiff < 3600 && !isset($_SESSION['password_reset_success'])) { 
        if (!isset($_SESSION['override_cooldown'])) {
            $message = "A reset link has already been sent. Please wait " . 
                      ceil((3600 - $timeDiff)/60) . " minutes before requesting another link, or use the code sent to your email.";
            $messageType = "warning";
        }
    } else {
        // Reset all session variables
        unset($_SESSION['reset_link_sent']);
        unset($_SESSION['reset_link_time']);
        unset($_SESSION['override_cooldown']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];
    
    // Clear any existing reset sessions if:
    // 1. User is submitting a different email OR
    // 2. Previous password reset was successful
    if ((isset($_SESSION['reset_link_sent']) && $_SESSION['reset_link_sent'] !== $email) ||
        isset($_SESSION['password_reset_success'])) {
        $_SESSION['override_cooldown'] = true;
        unset($_SESSION['reset_link_sent']);
        unset($_SESSION['reset_link_time']);
        unset($_SESSION['password_reset_success']);
    }
    
    // Check if email exists in the database
    $sql = "SELECT * FROM users WHERE Email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        try {
            // Generate a 4-digit PIN
            $pin = sprintf("%04d", rand(0, 9999));
            $token = bin2hex(random_bytes(50));
            $expiryTime = date("Y-m-d H:i:s", strtotime("+1 hour"));
            
            // Debug output
            error_log("PIN generated: " . $pin);
            error_log("Token generated: " . $token);
            
            // Store both PIN and token in database
            $updateSql = "UPDATE users SET reset_token = ?, reset_pin = ?, reset_timestamp = NOW(), token_expiry = ? WHERE Email = ?";
            $stmt = $conn->prepare($updateSql);
            $stmt->bind_param("ssss", $token, $pin, $expiryTime, $email);
            
            if (!$stmt->execute()) {
                error_log("Database Error: " . $stmt->error);
                throw new Exception("Database error occurred.");
            }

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
            $mail->Password = 'epzh fbqd kybz kjrv';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;

            // Recipients
            $mail->setFrom('kyusiesports@gmail.com', 'Kyusi Esports');
            $mail->addAddress($email);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Verification Code';
            $mail->Body = "
                <html>
                <body>
                    <h2>Password Reset Verification Code</h2>
                    <p>Your verification code is: <strong style='font-size: 24px;'>{$pin}</strong></p>
                    <p>This code will expire in 1 hour.</p>
                    <p>If you didn't request this code, please ignore this email.</p>
                </body>
                </html>
            ";

            if (!$mail->send()) {
                error_log("Email Error: " . $mail->ErrorInfo);
                throw new Exception("Failed to send email: " . $mail->ErrorInfo);
            }

            $_SESSION['reset_link_sent'] = $email;
            $_SESSION['reset_link_time'] = time();
            $_SESSION['message'] = "Please check your email for the verification code.";
            $_SESSION['messageType'] = "success";
            
            // Debug output
            error_log("Email sent successfully to: " . $email);
            
            header("Location: enterpin.php?email=" . urlencode($email));
            exit();

        } catch (Exception $e) {
            error_log("Error in reset process: " . $e->getMessage());
            $_SESSION['message'] = "Error: " . $e->getMessage();
            $_SESSION['messageType'] = "error";
            header("Location: forgotpass.php");
            exit();
        }
    } else {
        $_SESSION['message'] = "No user found with that email address.";
        $_SESSION['messageType'] = "error";
        header("Location: forgotpass.php");
        exit();
    }
}

// Add this to clear session when reset is complete
if (isset($_GET['reset_complete']) && $_GET['reset_complete'] == 'true') {
    unset($_SESSION['reset_link_sent']);
    unset($_SESSION['reset_link_time']);
    header("Location: forgotpass.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity - Forgot Password</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    
    <!-- Favicon -->
    <link href="IMG2/K.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    
    <style>
        /* Your existing styles from forgotpassword.html */
        html, body {
            overflow-x: hidden !important;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background-color: white;
            display: flex;
            flex-direction: column;
        }

        .main-wrapper {
            flex: 1 0 auto;
        }

        .forgot-password-content {
            flex: 1 0 auto;
            padding: 20px 0;
        }

        .forgot-password-footer {
            background-color: #6B0000;
            padding: 2rem 0;
            margin-top: auto;
        }

        .custom-input {
            background-color: black;
            color: white;
            border: 1px solid white;
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="homepage.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="IMG2/esportslogo.png" alt="logo" style="width: 250px; height: 50px;">
            </h1>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
                <a href="HOMEPAGE.php" class="nav-item nav-link">Home</a>
                <a href="about.php" class="nav-item nav-link">ABOUT US</a>
                <a href="CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="TEAMS.php" class="nav-item nav-link">TEAMS</a>
                <a href="activities.php" class="nav-item nav-link">ACTIVTIES</a>
                <a href="SHOP.php" class="nav-item nav-link">SHOP</a>
                <a href="HOMEPAGE.php" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->

    <div class="main-wrapper forgot-password-page">
        <div class="content forgot-password-content" style="margin-bottom: 200px">
            <div class="container mt-5 mb-5">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body p-5">
                                <form method="POST" action="">
                                    <div class="mb-4">
                                        <label for="email" class="form-label fw-bold" style="color: black;">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" required 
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
                </div>
            </div>
        </div>

        <!-- Footer Section -->
        <?php include 'components/footer.php'; ?>
            <!-- Footer content from your HTML -->
            <div class="container-fluid text-light footer wow fadeIn py-5" style="background-color: #6B0000;">
                <!-- Your existing footer content -->
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php if ($message): ?>
    <script>
        // Remove the old SweetAlert code
    </script>
    <?php endif; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        
        form.addEventListener('submit', function(event) {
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

            // Submit the form data using fetch
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form)
            })
            .then(response => response.text())
            .then(data => {
                // Close loading dialog
                Swal.close();
                
                // Show success message
                Swal.fire({
                    title: 'Verification Code Sent!',
                    text: `We have sent the verification code to ${email}`,
                    icon: 'success',
                    confirmButtonColor: '#6B0000'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Redirect to enterpin.php with email parameter
                        window.location.href = `enterpin.php?email=${encodeURIComponent(email)}`;
                    }
                });
            })
            .catch(error => {
                // Show error message if something goes wrong
                Swal.fire({
                    title: 'Error!',
                    text: 'Something went wrong. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#6B0000'
                });
            });
        });
    });
    </script>
</body>
</html>
