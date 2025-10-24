<!-- Add this style section at the top of the file -->
<style>
/* Auth Modal Styles */
#LOGINMODAL .modal-dialog,
#registerModal .modal-dialog {
    max-width: 500px !important;
}

#registerModal .modal-dialog {
    max-width: 1000px !important;
}

#LOGINMODAL .modal-content,
#registerModal .modal-content {
    background-color: black !important;
    color: #8C8C8C !important;
    border: 1px solid #C6C6C6 !important;
    border-radius: 20px !important;
}

#LOGINMODAL .modal-header,
#registerModal .modal-header {
    border-bottom: none !important;
    padding: 20px 20px 0 20px !important;
}

#LOGINMODAL .modal-body,
#registerModal .modal-body {
    padding: 20px 40px 40px 40px !important;
}

#LOGINMODAL .form-control,
#registerModal .form-control {
    background-color: #2F2F2F !important;
    color: white !important;
    border: 1px solid white !important;
    border-radius: 12px !important;
    padding: 12px 40px 12px 20px !important;
    height: auto !important;
    font-size: 16px !important;
}

.form-label {
    color: #C6C6C6 !important;
    font-weight: bold !important;
    margin-bottom: 8px !important;
}

.password-container {
    position: relative !important;
}

.password-toggle {
    position: absolute !important;
    right: 15px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    cursor: pointer !important;
    z-index: 10 !important;
    color: white !important;
    padding: 5px !important;
}

.password-toggle i {
    font-size: 18px !important;
}

#LOGINMODAL input::placeholder,
#registerModal input::placeholder {
    color: #8C8C8C !important;
    opacity: 1 !important;
}

.modal-title {
    color: white !important;
    font-size: 24px !important;
    font-weight: bold !important;
    width: 100% !important;
    text-align: center !important;
}

.btn-modal {
    background-color: #C6C6C6 !important;
    color: black !important;
    border: 1px solid white !important;
    border-radius: 12px !important;
    padding: 12px !important;
    font-weight: bold !important;
    width: 100% !important;
    margin-top: 20px !important;
}

.modal-footer-links {
    text-align: center !important;
    margin-top: 20px !important;
}

.modal-footer-links a {
    color: white !important;
    text-decoration: none !important;
}

.modal-footer-links a:hover {
    text-decoration: underline !important;
}

/* Register Modal Specific Styles */
#registerModal .modal-body {
    display: flex !important;
    flex-direction: row !important;
    max-height: 80vh !important;
    overflow-y: auto !important;
}

#registerModal .left-side {
    flex: 1 !important;
    padding-right: 40px !important;
    color: #FFFFFF !important;
    text-align: center !important;
}

#registerModal .right-side {
    flex: 1 !important;
    padding-left: 40px !important;
}

#registerModal .vertical-separator {
    border-left: 2px solid #C6C6C6 !important;
    margin: 0 20px !important;
}

/* Fix for modal backdrop */
.modal-backdrop {
    background-color: rgba(0, 0, 0, 0.8) !important;
}

.btn-close {
    filter: invert(1) !important;
    opacity: 1 !important;
}

@media (max-width: 991.98px) {
    #registerModal .modal-dialog {
        max-width: 90% !important;
    }

    #registerModal .modal-body {
        flex-direction: column !important;
    }

    #registerModal .left-side,
    #registerModal .right-side {
        padding: 20px !important;
    }

    #registerModal .vertical-separator {
        display: none !important;
    }
}

/* Countdown Timer Styles */
.countdown-timer {
    color: #ff4444;
    font-size: 14px;
    margin-top: 10px;
    text-align: center;
    display: none;
}
</style>

<!-- Login Modal -->
<div class="modal fade" id="LOGINMODAL" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true" data-bs-backdrop="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h1 class="modal-title mb-4">LOG INTO WEBTEK</h1>
                <form id="form1" method="post">
                    <input type="hidden" name="login" value="1">
                    <div class="mb-3">
                        <label for="loginUsername" class="form-label">Username</label>
                        <input type="text" class="form-control" id="loginUsername" name="email" required placeholder="Your username">
                    </div>
                    <div class="mb-4">
                        <label for="loginPassword" class="form-label">Password</label>
                        <div class="password-container">
                            <input type="password" class="form-control" id="loginPassword" name="password" required placeholder="Your password">
                            <div class="password-toggle" onclick="togglePassword('loginPassword', 'loginEye')">
                                <span class="material-icons" id="loginEye">visibility_off</span>
                            </div>
                        </div>
                    </div>
                    <div class="countdown-timer" id="countdownTimer"></div>
                    <button type="submit" class="btn btn-modal" id="loginButton">Continue</button>
                    <div class="modal-footer-links">
                        <a href="/KyusiEsports3/forgotpass.php">Forgot Password?</a><br>
                        <a href="#registerModal" data-bs-dismiss="modal" data-bs-toggle="modal">Create Account?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Register Modal -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true" data-bs-backdrop="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="left-side">
                    <h2 class="mb-4">Welcome to WEBTEK!</h2>
                    <p class="mb-4">Your hub for all things WEBTEK!</p>
                    <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
                </div>
                <div class="vertical-separator"></div>
                <div class="right-side">
                    <h1 class="modal-title mb-4">JOIN THE COMMUNITY</h1>
                    <form id="form2" method="post">
                        <input type="hidden" name="register" value="1">
                        <div class="mb-3">
                            <label for="registerEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="registerEmail" name="email" required placeholder="Your email">
                        </div>
                        <div class="mb-3">
                            <label for="registerDisplayName" class="form-label">Display Name</label>
                            <input type="text" class="form-control" id="registerDisplayName" name="displayName" required placeholder="Your display name">
                        </div>
                        <div class="mb-3">
                            <label for="registerUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="registerUsername" name="username" required placeholder="Your username">
                        </div>
                        <div class="mb-4">
                            <label for="registerPassword" class="form-label">Password</label>
                            <div class="password-container">
                                <input type="password" class="form-control" id="registerPassword" name="password" required placeholder="Create a password">
                                <div class="password-toggle" onclick="togglePassword('registerPassword', 'registerEye')">
                                    <span class="material-icons" id="registerEye">visibility_off</span>
                                </div>
                            </div>
                            <small class="text-muted">Minimum length of 12 characters.</small>
                        </div>
                        <div class="mb-4">
                            <label class="d-flex align-items-start gap-2">
                                <input type="checkbox" required class="mt-1">
                                <span class="small">By signing up you agree to our Website Terms & Conditions. Our <a href="#" style="color: white; text-decoration: underline;">Privacy Policy</a> explains how we protect your data.</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-modal">Create Account</button>
                        <div class="modal-footer-links">
                            <span>Already have an account? </span>
                            <a href="#LOGINMODAL" data-bs-dismiss="modal" data-bs-toggle="modal">Log in</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Google Material Icons -->
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

<script>
    // Toggle password visibility function
    function togglePassword(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const eyeIcon = document.getElementById(iconId);
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.textContent = 'visibility';
        } else {
            passwordInput.type = 'password';
            eyeIcon.textContent = 'visibility_off';
        }
    }

    // Login attempt tracking
    let loginAttempts = 0;
    let lockoutEndTime = 0;
    let countdownInterval;

    function startCountdown(duration) {
        const countdownTimer = document.getElementById('countdownTimer');
        const loginButton = document.getElementById('loginButton');
        const loginForm = document.getElementById('form1');
        const inputs = loginForm.querySelectorAll('input');
        
        lockoutEndTime = Date.now() + (duration * 1000);
        
        // Disable form
        loginButton.disabled = true;
        inputs.forEach(input => input.disabled = true);
        countdownTimer.style.display = 'block';
        
        // Clear any existing interval
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        
        // Update countdown every second
        countdownInterval = setInterval(() => {
            const remainingTime = Math.ceil((lockoutEndTime - Date.now()) / 1000);
            
            if (remainingTime <= 0) {
                // Re-enable form
                clearInterval(countdownInterval);
                loginButton.disabled = false;
                inputs.forEach(input => input.disabled = false);
                countdownTimer.style.display = 'none';
                loginAttempts = 0;
            } else {
                const minutes = Math.floor(remainingTime / 60);
                const seconds = remainingTime % 60;
                countdownTimer.textContent = `Please wait ${minutes}:${seconds.toString().padStart(2, '0')} before trying again`;
            }
        }, 1000);
    }

    // Form submission handler using vanilla JavaScript
    document.getElementById('form1').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Check if we're in a lockout period
        if (Date.now() < lockoutEndTime) {
            return;
        }
        
        const formData = new FormData(this);
        
        fetch(window.location.pathname, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(function(response) {
            if (response.success) {
                // Reset attempts on successful login
                loginAttempts = 0;
                
                // Close the login modal first
                const loginModal = bootstrap.Modal.getInstance(document.getElementById('LOGINMODAL'));
                if (loginModal) {
                    loginModal.hide();
                }
                
                // Show success message and wait for it to complete before redirecting
                Swal.fire({
                    title: 'Welcome Back!',
                    text: 'Login successful.',
                    icon: 'success',
                    timer: 1500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    willClose: () => {
                        // Only redirect after the alert is closed
                        window.location.href = response.redirect || "/KyusiEsports3/index.php";
                    }
                });
            } else {
                loginAttempts++;
                
                // Determine lockout duration based on attempts
                let lockoutDuration = 0;
                if (loginAttempts >= 3 && loginAttempts < 5) {
                    lockoutDuration = 60; // 1 minute
                } else if (loginAttempts >= 5) {
                    lockoutDuration = 300; // 5 minutes
                }
                
                if (lockoutDuration > 0) {
                    startCountdown(lockoutDuration);
                    Swal.fire({
                        title: 'Too Many Attempts',
                        text: `You've made too many failed login attempts. Please wait ${lockoutDuration/60} minute(s) before trying again.`,
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                } else {
                    // Show regular error message
                    Swal.fire({
                        title: 'Error',
                        text: response.message || 'Invalid username or password.',
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            }
        })
        .catch(function() {
            Swal.fire({
                title: 'Error',
                text: 'An error occurred. Please try again.',
                icon: 'error',
                confirmButtonColor: '#6B0000',
                background: '#ffffff',
                color: '#000000'
            });
        });
    });

    // Reset attempts when modal is closed
    document.getElementById('LOGINMODAL').addEventListener('hidden.bs.modal', function () {
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        if (loginAttempts < 3) {
            loginAttempts = 0;
        }
        document.getElementById('countdownTimer').style.display = 'none';
        document.getElementById('loginButton').disabled = false;
        document.getElementById('form1').querySelectorAll('input').forEach(input => input.disabled = false);
    });

    // Registration form (form2) submission using fetch
    const regForm = document.getElementById('form2');
    if (regForm) {
        regForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(regForm);
            fetch(window.location.pathname, { method: 'POST', body: formData })
                .then(r => r.json())
                .then(resp => {
                    if (resp.success) {
                        Swal.fire({
                            title: 'Welcome to WEBTEK!',
                            text: resp.message || 'Your account has been created successfully! Please log in.',
                            icon: 'success',
                            timer: 1800,
                            showConfirmButton: false,
                            allowOutsideClick: false
                        }).then(() => {
                            // Close register, open login
                            const rModal = bootstrap.Modal.getInstance(document.getElementById('registerModal'));
                            if (rModal) rModal.hide();
                            const lModal = new bootstrap.Modal(document.getElementById('LOGINMODAL'));
                            lModal.show();
                            try { regForm.reset(); } catch(_) {}
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: resp.message || 'Registration failed.',
                            icon: 'error',
                            confirmButtonColor: '#6B0000',
                            background: '#ffffff',
                            color: '#000000'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        title: 'Error',
                        text: 'An error occurred. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                });
        });
    }
</script>