<style>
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
</style>

<!-- Login Modal -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background-color: black; color: #8C8C8C; border: 1px solid #C6C6C6; border-radius: 20px;">
            <div class="modal-header" style="border-bottom: none;">
                <h1 class="modal-title text-center w-100 mt-5" style="font-size: 30px;">
                    LOG INTO WEBTEK
                    
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
            </div>
            <div class="modal-body">
                <form id="loginForm" class="form-group flex-wrap p-3" method="post">
                    <input type="hidden" name="login" value="1">
                    <!-- Sign In Form -->
                    <div class="form-input col-lg-12 my-0">
                        <label for="loginUsername" class="form-label fs-6 fw-bold" style="color: #C6C6C6;">Username</label>
                        <input type="text" id="loginUsername" required="" name="email" placeholder="Your username" class="form-control ps-3" style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                    </div>
                    <div class="form-input col-lg-12 my-4">
                        <label for="loginPassword" class="form-label fs-6 fw-bold" style="color: #C6C6C6;">Password</label>
                        <div class="input-group password-container">
                            <input type="password" id="loginPassword" name="password" required 
                                   placeholder="Your password" 
                                   class="form-control ps-3" 
                                   style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                            <div class="password-toggle">
                                <i class="bi bi-eye-slash" id="eye-slash-login"></i>
                                <i class="bi bi-eye d-none" id="eye-open-login"></i>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid my-3">
                        <button type="submit" class="btn btn-lg text-uppercase btn-rounded-none fs-6" style="background-color: #C6C6C6; color: black; border: 1px solid white;">Continue</button>
                    </div>
                    <div id="passwordHelpBlock" class="form-text text-center">
                        <a href="<?php echo $basePath; ?>forgotpass.php" class="password" style="color: white;">Forgot Password?</a><br>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal" data-bs-dismiss="modal" style="text-decoration: underline; color: white;">Create Account?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Register Modal -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 1000px;">
        <div class="modal-content" style="background-color: black; color: #8C8C8C; border: 2px solid #C6C6C6; border-radius: 15px;">
            <div class="modal-header" style="border-bottom: none;">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
            </div>
            <div class="modal-body d-flex flex-column flex-lg-row" style="max-height: 80vh; overflow-y: auto;">
                <!-- Left Side Text Section -->
                <div class="col-lg-6 pe-3 text-center mb-4 mb-lg-0" style="color: #FFFFFF;">
                    <h2 class="mb-3">Welcome to  WEBTEK!</h2>
                    <p class="mt-5 mb-5">Your hub for all things Kyusi!</p>
                    <p class="mt-5 mb-3">
                        Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. 
                        Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.
                    </p>
                </div>
                <!-- Horizontal Line for Small Screens -->
                <hr class="d-block d-lg-none" style="border: 1px solid #C6C6C6; margin: 20px 0;">
                <!-- Vertical Separator -->
                <div class="d-none d-lg-block" style="border-left: 2px solid #C6C6C6; margin: 0 20px;"></div>
                <!-- Right Side Registration Form -->
                <div class="col-lg-5">
                    <h1 class="modal-title text-center" style="font-size: 30px; margin-bottom: 15px;">JOIN THE COMMUNITY</h1>
                    <form id="registerForm" class="form-group flex-wrap p-3" method="post">
                        <input type="hidden" name="register" value="1">
                        <!-- Create Account Form -->
                        <div class="form-input col-lg-12 my-4"> 
                            <label for="registerEmail" class="form-label fs-6 fw-bold">Email</label>
                            <input type="text" id="registerEmail" required name="email" placeholder="Your email" class="form-control ps-3" style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                        </div>
                        <div class="form-input col-lg-12 my-4"> 
                            <label for="registerDisplayName" class="form-label fs-6 fw-bold">Display Name</label>
                            <input type="text" id="registerDisplayName" required name="displayName" placeholder="Your Display name" class="form-control ps-3" style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                        </div>
                        <div class="form-input col-lg-12 my-4">
                            <label for="registerUsername" class="form-label fs-6 fw-bold">Username</label>
                            <input type="text" id="registerUsername" required name="username" placeholder="Your username" class="form-control ps-3" style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                        </div>
                        <div class="form-input col-lg-12 my-4">
                            <label for="registerPassword" class="form-label fs-6 fw-bold">Password</label>
                            <div class="input-group password-container">
                                <input type="password" id="registerPassword" name="password" required 
                                       placeholder="Create a password" 
                                       class="form-control ps-3" 
                                       style="background-color: #2F2F2F; color: white; border: 1px solid white; border-radius: 12px;">
                                <div class="password-toggle">
                                    <i class="bi bi-eye-slash" id="eye-slash-register"></i>
                                    <i class="bi bi-eye d-none" id="eye-open-register"></i>
                                </div>
                            </div>
                            <label for="registerPassword" class="form-label mt-2" style="font-size: 15px;">
                                Minimum length of 12 characters.
                            </label>
                        </div>
                        <label class="py-3">
                            <input type="checkbox" required class="d-inline">
                            <span class="label-body">By signing up you agree to our Website Terms & Conditions. Our <a href="#" style="text-decoration: underline; color: white;">Privacy Policy</a> explains how we protect your data.</span>
                        </label>
                        <div class="d-grid my-3">
                            <button type="submit" class="btn btn-lg text-uppercase btn-rounded-none fs-6" style="background-color: #C6C6C6; color: black; border: 1px solid white; border-radius: 12px;">Create Account</button>
                        </div>
                        <div class="text-center mt-3">
                            <span>Already have an account? </span>
                            <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal" data-bs-dismiss="modal" style="text-decoration: underline; color: white;">Log in</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet"> 