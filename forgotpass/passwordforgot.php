<?php
// Start the session to store and retrieve the reset code
session_start();

// Include PHPMailer library
require 'vendor/autoload.php';
require_once '../admin/config/dbcon.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Set the correct time zone for PHP (Asia/Manila is GMT+8)
date_default_timezone_set('Asia/Manila');

// Initialize variables
$emailSent = false;
$resetCodeSent = false;
$resetCode = "";

// Process the email form (sending the reset code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];
    
    // Check if email exists in the database
    $sql = "SELECT * FROM users WHERE Email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // Generate a unique reset code (this will be sent to the user's email)
        $resetCode = bin2hex(random_bytes(4)); // Generate a shorter code for simplicity

        // Create the reset code email content
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'kyusiesports@gmail.com';
        $mail->Password = 'epzh fbqd kybz kjrv';
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        $mail->setFrom('noreply@kyusiesports.com', 'Kyusi Esports');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Reset Password Request";
        $mail->Body = "Your reset code is: <strong>$resetCode</strong>";

        // Try sending the email
        if ($mail->send()) {
            // If the reset code is sent successfully, store it in the session and update the form states
            $emailSent = true; // This flag tells us the reset code was sent successfully
            $_SESSION['reset_code'] = $resetCode; // Store the generated reset code in the session
        } else {
            echo "Failed to send reset code. Mailer Error: " . $mail->ErrorInfo;
        }
    } else {
        echo "No user found with that email address.";
    }
}

// Process the reset code form (validate the code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_code']) && $emailSent) {
    $enteredCode = $_POST['reset_code'];

    // Validate the reset code entered by the user
    if (isset($_SESSION['reset_code']) && $enteredCode === $_SESSION['reset_code']) {
        // Redirect to reset_password.php if the code is correct
        header("Location: reset_password.php"); // Ensure no output before this
        exit(); // Make sure the script stops executing after the redirect
    } else {
        echo "Invalid reset code.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Email</title>
</head>

<body>

    <div class="forgot-main">
        <div class="card-forgot">

            <form method="post" id="emailForm">
                <img src="img/nav-logo-no-text.png" alt="apartelle logo" class="logo">
                <h1>Reset your Password</h1>

                <p class="regular-txt" id="regularText">
                    Enter your email address to receive a reset code.
                </p>

                <!-- Alert message paragraph -->
                <p id="alertMessage"><?php echo isset($alert_message) ? "<span style='color: green;'>$alert_message</span>" : ''; ?></p>

                <div>
                    <label class="lb">Enter your email</label>
                    <input type="text" name="email" class="forgot-field" id="emailInput" required>
                    
                    <!-- Send Code Button -->
                    <button type="submit" name="send_code" class="forgot-btn" id="sendCodeButton" <?php if (isset($code_sent)) echo 'style="display: none;"'; ?>>Send Code<span class="material-symbols-outlined">send</span></button>
                    
                    <!-- Resend and Verify Buttons -->
                    <!-- <button type="button" class="resend-btn" id="resendButton" style="display:none; background-color:#1A237E; padding:12px;" onclick="resendCode()">Resend</button> -->
                    <button type="button" class="forgot-btn" id="verifyButton" style="display:none;" onclick="verifyCode()">Verify</button>
                
                    <input type="hidden" id="debugCode" value="<?php echo isset($_SESSION['reset_code']) ? $_SESSION['reset_code'] : ''; ?>">
                </div>
            </form>
        </div>
    </div>

    <script>
        // Handle the form submission
        document.getElementById('emailForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            var email = document.getElementById('emailInput').value;
            if (email) {
                var formData = new FormData();
                formData.append('email', email);
                
                // Make an AJAX request to check the email and send the code
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    // Show the success message and buttons
                    document.getElementById('sendCodeButton').style.display = 'none';
                    document.getElementById('verifyButton').style.display = 'block';
                    // document.getElementById('resendButton').style.display = 'block';
                    document.getElementById('alertMessage').innerHTML = data;
                });
            }
        });

        // Function to resend the code
        function resendCode() {
            var email = document.getElementById('emailInput').value;
            var formData = new FormData();
            formData.append('email', email);
            formData.append('action', 'resend_code');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert("Reset code sent again.");
                } else {
                    alert(data.message);
                }
            });
        }

        // Function to verify the code
        function verifyCode() {
            var code = document.getElementById('codeInput').value;
            var debugCode = document.getElementById('debugCode').value;
            
            if (code == debugCode) {
                window.location.href = 'reset_password.php';
            } else {
                alert("Incorrect code.");
            }
        }
    </script>
</body>
</html>
