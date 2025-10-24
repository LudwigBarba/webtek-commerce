<?php
session_start();
require 'admin/config/dbcon.php';

$message = '';
$messageType = '';

if (isset($_GET['token'])) {
    // Debug: Log the token and check its validity
    $token = $_GET['token'];
    $sql = "SELECT token_expiry FROM users WHERE reset_token = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $tokenData = $result->fetch_assoc();
    
    if ($tokenData) {
        $expiry = new DateTime($tokenData['token_expiry']);
        $now = new DateTime();
        if ($expiry < $now) {
            $message = "Token has expired. Expiry was: " . $tokenData['token_expiry'];
            $messageType = "error";
        }
    } else {
        $message = "Token not found in database";
        $messageType = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'], $_POST['password'], $_POST['confirm_password'])) {
    $token = htmlspecialchars($_POST['token']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if passwords match
    if ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } else {
        $sql = "SELECT * FROM users WHERE reset_token = ? AND token_expiry > NOW()";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if ($user) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $updateSql = "UPDATE users SET Password = ?, reset_token = NULL, token_expiry = NULL WHERE reset_token = ?";
                $stmt = $conn->prepare($updateSql);
                
                if ($stmt) {
                    $stmt->bind_param("ss", $hashed_password, $token);
                    if ($stmt->execute()) {
                        // Clear ALL reset-related session variables
                        unset($_SESSION['reset_link_sent']);
                        unset($_SESSION['reset_link_time']);
                        unset($_SESSION['override_cooldown']);
                        
                        // Set a success flag in session
                        $_SESSION['password_reset_success'] = true;
                        $_SESSION['message'] = "Password reset successful! Please login with your new password.";
                        $_SESSION['messageType'] = "success";
                        
                        // Redirect to homepage
                        header("Location: HOMEPAGE.php");
                        exit;
                    }
                }
                $message = "Error updating password. Please try again.";
                $messageType = "error";
            } else {
                $message = "Invalid or expired token.";
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KyusiEsportsCommunity - Reset Password</title>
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

        .reset-password-content {
            flex: 1 0 auto;
            padding: 20px 0;
        }

        .password-input-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            z-index: 10;
        }

        .position-relative {
            position: relative;
        }
    </style>
</head>
<body>
    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="HOMEPAGE.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="IMG2/esportslogo.png" alt="logo" style="width: 250px; height: 50px;">
            </h1>
        </a>
    </nav>
    <!-- Navbar End -->

    <div class="main-wrapper reset-password-page" style="margin-top: 200px">
        <div class="content reset-password-content">
            <div class="container mt-5 mb-5">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body p-5">
                                <h3 class="text-center mb-4">Reset Your Password</h3>
                                
                                <?php if (isset($_GET['token'])): ?>
    <form method="POST" action="" id="resetPasswordForm">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
        
        <div class="mb-4 password-input-group">
            <label for="password" class="form-label fw-bold">New Password</label>
            <div class="position-relative">
                <input type="password" class="form-control" name="password" id="password" required 
                       style="color: black; border: 2px solid black; padding: 12px;">
                <i class="fas fa-eye-slash toggle-password position-absolute end-0 top-50 translate-middle-y me-3" 
                   data-target="password" onclick="togglePassword(event)" style="cursor: pointer;"></i>
            </div>
        </div>
        
        <div class="mb-4 password-input-group">
            <label for="confirm_password" class="form-label fw-bold">Confirm Password</label>
            <div class="position-relative">
                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required 
                       style="color: black; border: 2px solid black; padding: 12px;">
                <i class="fas fa-eye-slash toggle-password position-absolute end-0 top-50 translate-middle-y me-3" 
                   data-target="confirm_password" onclick="togglePassword(event)" style="cursor: pointer;"></i>
            </div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-lg" 
                                                    style="background-color: black; border: none;">
                                                Reset Password
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="alert alert-danger">
                                        Invalid or expired link. Please try the reset process again.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Section -->
        <?php include 'components/footer.php'; ?>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        function togglePassword(event) {
    const field = document.getElementById(event.currentTarget.dataset.target);  // Get the input field using the target data
    const icon = event.currentTarget;  // Get the clicked icon element

    // Toggle the input field type
    const currentType = field.getAttribute('type');
    field.setAttribute('type', currentType === 'password' ? 'text' : 'password');

    // Toggle the eye icon class
    icon.classList.toggle('fa-eye-slash');
    icon.classList.toggle('fa-eye');
}
        
        // Add form validation
        document.getElementById('resetPasswordForm').addEventListener('submit', function(event) {
            event.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                Swal.fire({
                    title: 'Error!',
                    text: 'Passwords do not match',
                    icon: 'error',
                    confirmButtonColor: '#6B0000'
                });
                return false;
            }
            
            // Show loading state
            Swal.fire({
                title: 'Updating password...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Submit the form
            fetch(this.action, {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.text())
            .then(data => {
                Swal.fire({
                    title: 'Success!',
                    text: 'Your password has been changed successfully',
                    icon: 'success',
                    confirmButtonColor: '#6B0000'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'HOMEPAGE.php';
                    }
                });
            })
            .catch(error => {
                Swal.fire({
                    title: 'Error!',
                    text: 'Something went wrong. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#6B0000'
                });
            });
        });

        <?php if ($message): ?>
        Swal.fire({
            title: '<?php echo $messageType === "success" ? "Success!" : "Error!"; ?>',
            text: '<?php echo $message; ?>',
            icon: '<?php echo $messageType; ?>',
            confirmButtonColor: '#6B0000'
        });
        <?php endif; ?>
    </script>
</body>
</html>
    