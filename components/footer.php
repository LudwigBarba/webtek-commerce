<?php
// Get the current script path
$currentPath = $_SERVER['SCRIPT_NAME'];
$isInSubfolder = strpos($currentPath, '/logouts/') !== false;

// Set the base path for assets and links
$basePath = $isInSubfolder ? '../' : '';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);

// Include database connection
include_once(__DIR__ . '/../admin/config/dbcon.php');
?>

<!-- Footer Start -->
<div class="container-fluid text-light footer wow fadeIn py-5" data-wow-delay="0.1s" style="background-color: #6B0000;">
    <div class="row g-5 mx-lg-5 mx-2 align-items-center">
        <!-- Left: Tagline -->
        <div class="col-md-3 footer-tagline d-flex justify-content-md-start justify-content-center">
        </div>

        <!-- Center: Community Text and Social Icons -->
        <div class="col-md-6 footer-community text-center mx-auto">
            <h1 style="color: white;">WEBTEK PHILS INC.</h1>
            <h1 class="text-wrap">COMMUNITY</h1>
            <p style="color: white;">Get in touch.</p>
            <div class="d-flex align-items-center justify-content-center mb-3">
                <i class="fas fa-envelope me-2" style="color: white;"></i>
                <p style="color: white; margin-bottom: 0;">clientsupport@webtekincph.com</p>
            </div>
            <div class="d-flex align-items-center justify-content-center mb-3">
                <i class="fas fa-phone-alt me-2" style="color: white;"></i>
                <p style="color: white; margin-bottom: 0;">0917-165-1503</p>
            </div>
            <div class="d-flex align-items-center justify-content-center">
                <i class="fas fa-map-marker-alt me-2" style="color: white;"></i>
                <p style="color: white; margin-bottom: 0;">Unit 208 Pacific Corporate Center West Avenue, Quezon City</p>
            </div>
            <div class="d-flex justify-content-center mt-3">
                <a class="btn bg-white text-dark m-1" href="https://www.facebook.com/webtekincadvancetechnologyandsolution" target="_blank">
                    <i class="fab fa-facebook-f" style="color: #6B0000; font-size: 1.5rem;"></i>
                </a>
                <a class="btn bg-white text-dark m-1" href="https://www.instagram.com/webtek.inc.ph/" target="_blank">
                    <i class="fab fa-instagram" style="color: #6B0000; font-size: 1.5rem;"></i>
                </a>
            </div>
        </div>

        <!-- Right: Logos + Feedback -->
        <div class="col-md-3 footer-right">
            <div class="row align-items-center">
                <div class="col-12 col-md-7 d-flex justify-content-center justify-content-md-start footer-logos mb-3 mb-md-0">
                    <div class="d-flex align-items-center flex-wrap">
                        <?php
                        $query = "SELECT * FROM partnerships ORDER BY created_at DESC";
                        $result = mysqli_query($con, $query);
                        while ($partner = mysqli_fetch_assoc($result)) {
                            // Skip specific partner(s) sitewide
                            $partnerName = isset($partner['name']) ? strtolower(trim($partner['name'])) : '';
                            if ($partnerName === 'infinix1') {
                                continue;
                            }
                            echo '<img src="' . $basePath . $partner['image_path'] . '" 
                                      alt="' . htmlspecialchars($partner['name']) . '" 
                                      style="height: 100px; width: auto;" 
                                      class="mx-2 my-1">';
                        }
                        ?>
                    </div>
                </div>
                <div class="col-12 col-md-5 d-flex justify-content-center justify-content-md-end footer-chatbot">
                    <div class="d-flex align-items-center">
                        <div class="feedback-wrapper position-relative">
                            <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
                            <span class="material-icons-round feedback-button"
                                  style="font-size: 48px; color: white; cursor: pointer; transition: all 0.3s ease;"
                                  <?php if ($isLoggedIn): ?>
                                      data-bs-toggle="modal" 
                                      data-bs-target="#feedbackModal"
                                  <?php else: ?>
                                      onclick="showLoginPrompt()"
                                  <?php endif; ?>>
                                rate_review
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <style>
                .feedback-button {
                    padding: 15px;
                    border-radius: 50%;
                    background-color: rgba(255, 255, 255, 0.1);
                }
                .feedback-button:hover {
                    transform: scale(1.1);
                    background-color: rgba(255, 255, 255, 0.2);
                }
            </style>
        </div>
    </div>
</div>
<!-- Footer End -->

<!-- Include necessary components -->
<?php include_once(__DIR__ . '/feedback-modal.php'); ?>
<?php include_once($basePath . 'components/auth-modals.php'); ?>

<!-- Include necessary styles and scripts -->
<link rel="stylesheet" href="<?php echo $basePath; ?>css/feedback.css">
<script src="<?php echo $basePath; ?>js/feedback.js"></script>

<script>
function showLoginPrompt() {
    Swal.fire({
        title: 'Login Required',
        text: 'Please login or create an account to submit feedback',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Login',
        cancelButtonText: 'Register',
        confirmButtonColor: '#6B0000',
        cancelButtonColor: '#333333',
        background: '#ffffff',
        color: '#000000'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#LOGINMODAL').modal('show');
        } else if (result.dismiss === Swal.DismissReason.cancel) {
            $('#registerModal').modal('show');
        }
    });
}
</script>