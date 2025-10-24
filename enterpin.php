<?php
session_start();
require 'admin/config/dbcon.php';

$message = '';
$messageType = '';

if (!isset($_GET['email'])) {
    header("Location: forgotpass.php");
    exit();
}

$email = $_GET['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_pin = $_POST['pin1'] . $_POST['pin2'] . $_POST['pin3'] . $_POST['pin4'];
    
    // Verify PIN
    $sql = "SELECT reset_token FROM users WHERE Email = ? AND reset_pin = ? AND token_expiry > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $entered_pin);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $token = $row['reset_token'];
        
        // Clear the PIN from database but keep the token
        $updateSql = "UPDATE users SET reset_pin = NULL WHERE Email = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        // Return the token in the response
        echo json_encode(['success' => true, 'token' => $token]);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Enter Verification Code - Kyusi Esports</title>
    <meta charset="utf-8">
    <title>Enter Verification Code - Kyusi Esports</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/K.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Rubik&display=swap" rel="stylesheet"> 

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    
    <style>
        /* Fix for modal overflow */
.modal-open {
    overflow: hidden;
    padding-right: 0 !important;
}

.modal {
    padding-right: 0 !important;
}

.modal-dialog {
    margin: 1.75rem auto;
    max-width: 500px;
    width: calc(100% - 2rem);
}

.modal-content {
    max-width: 100%;
    margin: 0 auto;
}

.modal-body {
    padding: 1rem;
    overflow-y: auto;
    max-height: calc(100vh - 210px);
}

/* Ensure icons don't cause horizontal overflow */
.feedback-icon {
    font-size: 2.5em;
}

@media (max-width: 576px) {
    .feedback-icon {
        font-size: 2em;
    }
    .modal-dialog {
        margin: 1rem;
    }
}
        .enter-pin-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
        }

        .enter-pin-content {
            flex: 1 0 auto;
            padding: 20px 0;
        }

        .enter-pin-footer {
            background-color: #6B0000;
            padding: 2rem 0;
            margin-top: auto;
        }

        .enter-pin-footer .row {
            margin: 0;
        }

        .enter-pin-footer h1 {
            color: white;
            margin-bottom: 1rem;
        }

        .social-icons {
            display: flex;
            gap: 10px;
        }

        .social-icons a {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 4px;
        }

        .social-icons i {
            color: #6B0000;
            font-size: 1.5rem;
        }

        .pin-input {
            width: 50px;
            height: 50px;
            text-align: center;
            font-size: 24px;
            margin: 0 5px;
            border: 2px solid black;
            border-radius: 8px;
        }

        .pin-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px 0;
        }

        .resend-text {
            color: #6B0000;
            cursor: pointer;
            text-decoration: underline;
        }
    </style>
</head>
<body class="enter-pin-page">
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s" style="background-color: black;">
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
                <a href="HOMEPAGE.php" class="nav-item nav-link active">Home</a>
                <a href="about.php" class="nav-item nav-link">ABOUT US</a>
                <a href="CONTACT.php" class="nav-item nav-link">CONTACT</a>
                <a href="TEAMS.php" class="nav-item nav-link">TEAMS</a>
                <a href="activities.php" class="nav-item nav-link">ACTIVTIES</a>
                <a href="SHOP.php" class="nav-item nav-link">SHOP</a>
                <!-- LOGIN button with white border -->
                <a href="HOMEPAGE.php" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- [Include the same navbar as enterpin.html] -->
    
    <div class="enter-pin-content">
        <div class="container mt-5 mb-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body p-5">
                            <h4 class="text-center mb-4">Enter Verification Code</h4>
                            <p class="text-center mb-4">We've sent a verification code to <span class="fw-bold"><?php echo htmlspecialchars($email); ?></span></p>
                            
                            <form method="POST" action="">
                                <div class="pin-container">
                                    <input type="text" name="pin1" class="pin-input" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" name="pin2" class="pin-input" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" name="pin3" class="pin-input" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" name="pin4" class="pin-input" maxlength="1" pattern="[0-9]" required>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg" 
                                        style="background-color: black; border: none;">
                                        Verify Code
                                    </button>
                                </div>
                            </form>
                            
                            <div class="text-center mt-4">
                                <p>Didn't receive the code? 
                                    <a href="forgotpass.php" class="resend-text">Resend</a>
                                </p>
                                <p>
                                    <a href="forgotpass.php" class="btn btn-secondary">
                                        Try Different Email
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'components/footer.php'; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Handle pin input functionality
        document.querySelectorAll('.pin-input').forEach((input, index) => {
            input.addEventListener('keyup', (e) => {
                if (e.key >= 0 && e.key <= 9) {
                    if (index < 3) {
                        document.querySelectorAll('.pin-input')[index + 1].focus();
                    }
                } else if (e.key === 'Backspace') {
                    if (index > 0) {
                        document.querySelectorAll('.pin-input')[index - 1].focus();
                    }
                }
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

        // Handle back button
        document.querySelector('.btn-secondary').addEventListener('click', function(e) {
            e.preventDefault();
            // Clear relevant session data
            fetch('clear_session.php').then(() => {
                window.location.href = 'forgotpass.php';
            });
        });
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            
            const pin1 = document.querySelector('input[name="pin1"]').value;
            const pin2 = document.querySelector('input[name="pin2"]').value;
            const pin3 = document.querySelector('input[name="pin3"]').value;
            const pin4 = document.querySelector('input[name="pin4"]').value;
            const email = '<?php echo htmlspecialchars($email); ?>';
            
            // Show loading state
            Swal.fire({
                title: 'Verifying code...',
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
            .then(response => response.json())
            .then(data => {
                // Close loading dialog
                Swal.close();
                
                if (!data.success) {
                    // Show error message
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Invalid or expired verification code.',
                        icon: 'error',
                        confirmButtonColor: '#6B0000'
                    });
                } else {
                    // Show success message and redirect
                    Swal.fire({
                        title: 'Success!',
                        text: 'Verification code confirmed',
                        icon: 'success',
                        confirmButtonColor: '#6B0000',
                        showConfirmButton: false,
                        timer: 1500 // Auto close after 1.5 seconds
                    }).then(() => {
                        if (data.token) {
                            window.location.href = `reset_password.php?token=${data.token}`;
                        } else {
                            // Show error if token is missing
                            Swal.fire({
                                title: 'Error!',
                                text: 'Something went wrong. Please try again.',
                                icon: 'error',
                                confirmButtonColor: '#6B0000'
                            });
                        }
                    });
                }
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

        // Pin input functionality
        document.querySelectorAll('.pin-input').forEach((input, index) => {
            input.addEventListener('keyup', (e) => {
                if (e.key >= 0 && e.key <= 9) {
                    if (index < 3) {
                        document.querySelectorAll('.pin-input')[index + 1].focus();
                    } else if (index === 3) {
                        // Auto-submit when the last digit is entered
                        form.dispatchEvent(new Event('submit'));
                    }
                } else if (e.key === 'Backspace') {
                    if (index > 0) {
                        document.querySelectorAll('.pin-input')[index - 1].focus();
                    }
                }
            });
        });
    });
    </script>
</body>
</html> 