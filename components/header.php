<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure DB connection is available (most pages include it already)
if (!isset($con) && !isset($conn)) {
    $dbPath = __DIR__ . '/../admin/config/dbcon.php';
    if (file_exists($dbPath)) {
        include_once $dbPath;
    }
}

// Get the current script path
$currentPath = $_SERVER['SCRIPT_NAME'];
$isInSubfolder = strpos($currentPath, '/logouts/') !== false;

// Set the base path for assets and links
$basePath = $isInSubfolder ? '../' : '';

// Get current page name and clean it up
$current_page = basename($_SERVER['PHP_SELF']);
$current_page = strtolower(str_replace('.php', '', $current_page));

// Add this after the current_page definition
$parent_page = isset($parent_page) ? $parent_page : '';

// Define team pages
$team_pages = ['CODTEAM.php', 'FARLIGHTTEAM.php', 'LOLTEAM.php', 'MLTEAM.php', 'VALORANTTEAM.php'];

// Define activities pages
$activities_pages = ['news', 'tournaments'];

// Check if current page is TEAMS.php or any team page
$isTeamsActive = ($current_page === 'teams' || 
            in_array($current_page . '.php', $team_pages) || 
            (isset($parent_page) && $parent_page === 'TEAMS.php')) ? 'active' : '';

// Check if current page is in activities pages
$isActivitiesActive = in_array($current_page, $activities_pages) ? 'active' : '';
?>

<!-- Navbar Start -->
<nav class="navbar navbar-expand-lg bg-dark navbar-dark py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
    <a href="<?= $basePath ?>index.php" class="navbar-brand ms-4 ms-lg-0">
        <h1 class="mb-0 text-primary text-uppercase">
            <img src="<?= $basePath ?>IMG2/WEBTEKlogo.jpg" alt="logo" style="width: 250px; height: 50px;">
        </h1>
    </a>
    <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarCollapse">
        <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
            <a href="<?= $basePath ?>index.php" 
               class="nav-item nav-link <?= ($current_page == 'index') ? 'active' : '' ?>">HOME</a>

                
                <a href="<?= $basePath ?>SHOP.php" 
                       class="nav-item nav-link <?= ($current_page == 'shop') ? 'active' : '' ?>">SHOP</a>

                 <a href="<?= $basePath ?>TEAMS.php" 
               class="nav-item nav-link <?= $isTeamsActive ?>">SERVICES</a>

                           <a href="<?= $basePath ?>NEWS.php" 
               class="nav-item nav-link <?= $isActivitiesActive ?>">GALLERY</a>


                <a href="<?= $basePath ?>CONTACT.php" 
            class="nav-item nav-link <?= ($current_page == 'contact') ? 'active' : '' ?>">CONTACT</a>
            
            <a href="<?= $basePath ?>ABOUT.php" 
               class="nav-item nav-link <?= ($current_page == 'about') ? 'active' : '' ?>">ABOUT US</a>
            
       
            
   

           
        </div>

    <!-- Container for Icons -->
    <div class="navbar-nav ms-3 align-items-center">
            <?php
            // Try to load user photo from DB into session if not already present
            if (!isset($_SESSION['photo']) && isset($_SESSION['user_id'])) {
                try {
                    $db = isset($conn) ? $conn : (isset($con) ? $con : null);
                    if ($db) {
                        $uid = (int)$_SESSION['user_id'];
                        $q = mysqli_query($db, "SELECT Photo FROM users WHERE Id = $uid LIMIT 1");
                        if ($q && mysqli_num_rows($q) > 0) {
                            $row = mysqli_fetch_assoc($q);
                            if (!empty($row['Photo'])) {
                                $_SESSION['photo'] = $row['Photo'];
                            }
                        }
                    }
                } catch (Throwable $e) {
                    // Silently ignore; fallback icon will be used
                }
            }
            ?>

            <!-- Profile Dropdown -->
            <div class="nav-item dropdown">
                <a href="#" class="nav-link d-flex align-items-center" id="profileDropdown" role="button" data-bs-toggle="dropdown" data-bs-offset="0,-4" data-bs-auto-close="outside" aria-expanded="false">
                    <?php if(isset($_SESSION['photo']) && $_SESSION['photo']): ?>
                        <img src="data:image/jpeg;base64,<?= base64_encode($_SESSION['photo']) ?>" 
                             alt="Profile" class="rounded-circle" 
                             style="width: 28px; height: 28px; object-fit: cover;">
                    <?php else: ?>
                        <span class="material-symbols-outlined" style="font-size: 28px; color: white;">account_circle</span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end action-dropdown" aria-labelledby="profileDropdown">
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $basePath ?>profile.php">
                            <span class="material-symbols-outlined" style="font-size:18px;">account_circle</span>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $basePath ?>wishlist.php">
                            <span class="material-symbols-outlined" style="font-size:18px;">person</span>
                            <span>Wishlist</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $basePath ?>orders.php">
                            <span class="material-symbols-outlined" style="font-size:18px;">receipt_long</span>
                            <span>Orders</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="#" id="logoutLink">
                            <span class="material-symbols-outlined" style="font-size:18px;">logout</span>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Shopping Cart Dropdown -->
            <div class="nav-item dropdown" id="cartDropdown">
                <a href="javascript:void(0)" class="nav-link" id="cartToggle" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-boundary="viewport" data-bs-offset="-24,8" aria-expanded="false">
                    <div class="position-relative d-inline-block">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: white;">shopping_cart</span>
                        <span class="cart-badge" id="cartBadge" style="display: none;"></span>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-end minicart-menu p-0 shadow" aria-labelledby="cartToggle">
                    <div class="minicart-header px-3 py-2 fw-bold border-bottom bg-light">Your Cart</div>
                    <div class="minicart-items" id="minicartItems">
                        <div class="p-3 text-muted small">Loading…</div>
                    </div>
                    <div class="minicart-footer border-top">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2">
                            <span class="small text-muted">Subtotal</span>
                            <span class="fw-bold" id="minicartTotal">₱0.00</span>
                        </div>
                        <div class="px-3 pb-2 d-grid gap-2">
                            <a href="<?= $basePath ?>cart.php" class="btn btn-outline-secondary btn-sm">View Cart</a>
                            <a href="<?= $basePath ?>payment.php" class="btn btn-primary btn-sm">Checkout</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
<!-- Ensure jQuery is available before scripts that depend on it -->
<script>
    // Expose base path for JS so AJAX works from subfolders too
    window.__BASE_PATH__ = '<?= $basePath ?>';
    // Optional: prevent double-initialization
    window.__WEBTEK__ = window.__WEBTEK__ || {};
    window.__WEBTEK__.basePath = window.__BASE_PATH__;
    // Back-compat alias
    window.BASE_PATH = window.__BASE_PATH__;
    </script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="js/notifications.js"></script>
<script>
    // Debug flag (set to true to enable console logs from cart.js)
    window.__WEBTEK__ = window.__WEBTEK__ || {};
    window.__WEBTEK__.debugCart = window.__WEBTEK__.debugCart ?? false;
</script>
<?php $cartJsPath = __DIR__ . '/../js/cart.js'; $cartJsV = file_exists($cartJsPath) ? filemtime($cartJsPath) : time(); ?>
<script src="<?= $basePath ?>js/cart.js?v=<?= $cartJsV ?>"></script>
<!-- Navbar End -->

<!-- Add these in your header if not already present -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Logout confirmation for dropdown item -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const logoutBtn = document.getElementById('logoutLink');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Are you sure you want to logout?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#6B0000',
                cancelButtonColor: '#7F7F7F',
                confirmButtonText: 'Yes, logout',
                background: '#ffffff',
                color: '#000000',
                iconColor: '#6B0000'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '<?= $basePath ?>logout.php';
                }
            });
        });
    }
});
</script>

<style>
.nav-link.active {
    color: #eb1616 !important; /* Your theme's primary color */
    font-weight: bold;
    position: relative;
}

.nav-link.active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 2px;
    background-color: #eb1616; /* Your theme's primary color */
}

/* Remove the previous login button styles */
html, body {
    overflow-x: hidden;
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
/* Cart Badge Styles */
.cart-badge {
    position: absolute !important;
    top: -8px !important;
    right: -8px !important;
    min-width: 18px !important;
    height: 18px !important;
    padding: 0 4px !important;
    font-size: 11px !important;
    font-weight: bold !important;
    line-height: 18px !important;
    border-radius: 50% !important;
    background-color: #ff0000 !important;
    color: white !important;
    text-align: center !important;
    z-index: 1001 !important;
    align-items: center !important;
    justify-content: center !important;
    font-family: 'Roboto', sans-serif !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;
    display: none !important; /* Hidden by default */
}

.cart-badge.show {
    display: flex !important; /* Only show when has .show class */
}

/* Cart icon hover effect */
#cartLink:hover .material-symbols-outlined {
    color: #eb1616 !important;
    transition: color 0.2s ease !important;
}

/* Responsive cart badge */
@media (max-width: 768px) {
    .cart-badge {
        min-width: 16px !important;
        height: 16px !important;
        font-size: 10px !important;
        line-height: 16px !important;
        top: -6px !important;
        right: -6px !important;
    }
}

/* Notification Dropdown Style */
.notification-menu {
    background-color: white !important;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1) !important;
    position: absolute !important;
    right: 0 !important;
    left: auto !important;
    transform-origin: top right !important;
    min-width: 300px !important;
    max-width: 400px !important;
    max-height: 80vh !important; /* 80% of viewport height */
    overflow-y: auto !important;
    padding: 8px 0 !important;
    border-radius: 8px !important;
    border: 1px solid rgba(0,0,0,0.1) !important;
}

.notifications-container {
    width: 100% !important;
}

/* Updated dropdown item styles */
.dropdown-item {
    padding: 12px 15px !important;
    border-bottom: 1px solid rgba(0,0,0,0.05) !important;
    white-space: normal !important; /* Allow text to wrap */
    word-wrap: break-word !important;
    min-height: 70px !important;
    display: flex !important;
    align-items: flex-start !important;
}

.dropdown-item:last-child {
    border-bottom: none !important;
}

/* Style for notification content wrapper */
.dropdown-item .flex-grow-1 {
    padding-right: 10px !important;
    line-height: 1.4 !important;
}

/* Style for notification text */
.dropdown-item .notification-text {
    color: #000 !important;
    font-size: 0.9rem !important;
    margin-bottom: 4px !important;
    display: block !important;
}

/* Style for notification time */
.dropdown-item .notification-time {
    color: #666 !important;
    font-size: 0.8rem !important;
    display: block !important;
    margin-top: 4px !important;
}

/* Profile image in notification */
.dropdown-item img.rounded-circle {
    min-width: 40px !important;
    height: 40px !important;
    margin-right: 12px !important;
    object-fit: cover !important;
}

/* Hover effect */
.dropdown-item:hover {
    background-color: rgba(0,0,0,0.03) !important;
}

/* Empty state */
.notifications-container:empty::after {
    content: 'No notifications' !important;
    display: block !important;
    text-align: center !important;
    padding: 20px !important;
    color: #666 !important;
    font-style: italic !important;
}

/* Scrollbar styling */
.notification-menu::-webkit-scrollbar {
    width: 6px !important;
}

.notification-menu::-webkit-scrollbar-track {
    background: #f1f1f1 !important;
}

.notification-menu::-webkit-scrollbar-thumb {
    background: #888 !important;
    border-radius: 3px !important;
}

.notification-menu::-webkit-scrollbar-thumb:hover {
    background: #555 !important;
}

/* Keep existing notification badge styles */
.notification-count {
    position: absolute !important;
    top: -5px !important;
    right: -5px !important;
    min-width: 18px !important;
    height: 18px !important;
    padding: 0 5px !important;
    font-size: 12px !important;
    font-weight: bold !important;
    line-height: 18px !important;
    border-radius: 9px !important;
    background-color: #ff0000 !important;
    color: white !important;
    text-align: center !important;
    z-index: 1001 !important;
    display: none;
}

.notification-count.show {
    display: block !important;
}

/* Ensure the notification icon container has proper positioning */
#notificationDropdown {
    position: relative !important;
    padding-right: 15px !important;
}

/* Make sure the notification icon is visible */
#notificationDropdown img {
    width: 24px !important;
    height: 24px !important;
    display: block !important;
}

/* Action Dropdown Styles (Report, Edit, Delete) */
.action-dropdown {
    min-width: auto !important;
    width: fit-content !important;
    padding: 0.5rem 0 !important;
    margin: 0 !important;
    background-color: white !important;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2) !important;
    border-radius: 4px !important;
}

.action-dropdown .dropdown-item {
    padding: 0.5rem 1rem !important;
    min-height: auto !important;
    white-space: nowrap !important;
    border: none !important;
    display: flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
    font-size: 0.9rem !important;
}

.action-dropdown .dropdown-item:hover {
    background-color: rgba(0,0,0,0.05) !important;
}

/* Profile dropdown spacing on navbar */
.navbar .dropdown-menu.action-dropdown {
    margin-top: 0 !important; /* nearly touch the icon */
}

</style>
<style>
/* Mini-cart styles */
.minicart-menu { width: min(360px, calc(100vw - 32px)); max-height: 70vh; overflow: hidden; margin-right: 16px; z-index: 1061; }
.minicart-header { position: sticky; top: 0; z-index: 1; }
.minicart-footer { position: sticky; bottom: 0; background: #fff; }
.minicart-items { max-height: 50vh; overflow-y: auto; }
.minicart-item { display: flex; gap: .5rem; padding: .6rem .75rem; align-items: center; border-bottom: 1px solid rgba(0,0,0,.06); }
.minicart-item:last-child { border-bottom: none; }
.minicart-thumb { width: 52px; height: 52px; object-fit: cover; border-radius: 6px; background: #f8f9fa; }
.minicart-body { flex: 1; min-width: 0; }
.minicart-title { font-size: .9rem; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #111; }
.minicart-meta { font-size: .8rem; color: #6c757d; }
.minicart-price { font-weight: 700; font-size: .95rem; color: #000; }
.minicart-remove { color: #dc3545; cursor: pointer; border: none; background: transparent; padding: .25rem; }
.minicart-item:hover { background: rgba(0,0,0,.02); }
.minicart-items:empty::after { content: 'Your cart is empty.'; display: block; padding: 1rem; color: #6c757d; font-size: .9rem; }
@media (max-width: 480px) {
    .minicart-menu { width: calc(100vw - 24px); margin-right: 12px; }
}
/* Disable hover-open specifically for the cart dropdown to avoid off-screen placement */
#cartDropdown:hover > .dropdown-menu:not(.show) { display: none !important; }
</style>

<script>
// Add this after your existing DOMContentLoaded script
document.addEventListener('DOMContentLoaded', function() {
    // Add action-dropdown class to all action dropdowns
    document.querySelectorAll('.dropdown-menu:not(.notification-menu)').forEach(menu => {
        menu.classList.add('action-dropdown');
    });

    // Ensure the mini-cart dropdown is fully visible within the viewport
    const cartDropdown = document.getElementById('cartDropdown');
    const adjustMinicartPosition = () => {
        const menu = cartDropdown?.querySelector('.minicart-menu');
        if (!menu) return;
        // reset any previous adjustments first
        menu.style.transform = '';
        // Measure and adjust
        const rect = menu.getBoundingClientRect();
        const vw = window.innerWidth || document.documentElement.clientWidth;
        const pad = 8; // small gutter from edges
        let shiftX = 0;
        if (rect.right > vw - pad) {
            shiftX -= (rect.right - (vw - pad));
        }
        if (rect.left < pad) {
            shiftX += (pad - rect.left);
        }
        if (shiftX !== 0) {
            menu.style.transform = `translateX(${Math.round(shiftX)}px)`;
        }
    };
    if (cartDropdown) {
        cartDropdown.addEventListener('shown.bs.dropdown', adjustMinicartPosition);
        window.addEventListener('resize', () => {
            const menu = cartDropdown.querySelector('.minicart-menu');
            if (menu && menu.classList.contains('show')) adjustMinicartPosition();
        });
        window.addEventListener('scroll', () => {
            const menu = cartDropdown.querySelector('.minicart-menu');
            if (menu && menu.classList.contains('show')) adjustMinicartPosition();
        }, true);
    }
});
</script>