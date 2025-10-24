<?php
session_start();
require_once '../admin/config/dbcon.php';

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: ../SHOP.php");
    exit();
}

// Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $displayName = trim($_POST['displayName']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        // Basic validation
        if (empty($email) || empty($displayName) || empty($username) || empty($password)) {
            throw new Exception('Please fill in all required fields.');
        }

        // Email format validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }

        // Check if email already exists
        $checkEmail = $conn->prepare("SELECT Email FROM users WHERE Email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        if ($checkEmail->get_result()->num_rows > 0) {
            throw new Exception('This email is already registered.');
        }

        // Check if username already exists
        $checkUsername = $conn->prepare("SELECT Username FROM users WHERE Username = ?");
        $checkUsername->bind_param("s", $username);
        $checkUsername->execute();
        if ($checkUsername->get_result()->num_rows > 0) {
            throw new Exception('This username is already taken.');
        }

        // Password strength validation
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters long.');
        }

        // Hash password and insert user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (DisplayName, Username, Password, Email) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $displayName, $username, $hashedPassword, $email);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Your account has been created successfully! Please log in.',
                
                    
            ]);
        } else {
            throw new Exception('Error creating account: ' . $stmt->error);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

// Login

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['email'];
    $password = $_POST['password'];

    // Retrieve the user data
    $sql = "SELECT * FROM users WHERE Username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // Verify password (banned_users check removed)
        if (password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user['Id'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['displayName'] = $user['DisplayName'];
            $_SESSION['photo'] = $user['Photo'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful.',
                'redirect' => '../NEWS.php'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid username or password.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password.'
        ]);
    }
    exit();
}
?>


<head>
    <meta charset="utf-8">
    <title>WEBTEK</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
   <link rel="shortcut icon" href="../IMG2/navicon-logo.png" type="image/x-icon">

    <!-- Material Icons -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"/>

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"/>

    <!-- Libraries Stylesheet -->
    <link href="../lib/animate/animate.min.css" rel="stylesheet">
    <link href="../lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">
</head>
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

/* Sidebar Styles */
.list-group-item {
    border: 1px solid #ddd;
    margin-bottom: 2px;
    transition: all 0.3s ease;
}

.list-group-item:hover {
    background-color: #f8f9fa;
    color: #dc3545;
}

.list-group-item i {
    opacity: 0;
    transition: all 0.3s ease;
}

.list-group-item:hover i {
    opacity: 1;
}

.price-filter input[type="number"] {
    border: 1px solid #ddd;
}

.price-filter .form-range::-webkit-slider-thumb {
    background: #dc3545;
}

.price-filter .form-range::-moz-range-thumb {
    background: #dc3545;
}

@media (max-width: 991px) {
    .col-lg-3 {
        margin-top: 2rem;
    }
}

/* Product Card Styles */
.product-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border: 1px solid #f0f0f0;
    /* Match logged-in page card behavior */
    height: 100%;
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.product-image-container {
    position: relative;
    overflow: hidden;
    background-color: #f8f9fa;
}

.product-image {
    width: 100%;
    height: 220px; /* match SHOP.php */
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-card:hover .product-image {
    transform: scale(1.05);
}

.product-actions {
    position: absolute;
    top: 15px;
    right: 15px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    opacity: 0;
    transform: translateX(20px);
    transition: all 0.3s ease;
}

.product-card:hover .product-actions {
    opacity: 1;
    transform: translateX(0);
}

.action-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: none;
    background: white;
    color: #666;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.action-btn:hover {
    transform: scale(1.1);
    color: white;
}

.wishlist-btn:hover {
    background: #dc3545;
    color: white;
}

.cart-btn:hover {
    background: #007bff;
    color: white;
}

.product-info {
    padding: 16px;
    text-align: left;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

.product-content { flex: 1 1 auto; }
.product-button-wrapper { margin-top: auto; padding-top: 15px; }

/* Keep image section from shrinking when card stretches */
.product-image-container { flex-shrink: 0; }

/* Make Bootstrap grid columns stretch children to equal heights */
.row.g-4 > [class^="col-"],
.row.g-4 > [class*=" col-"] { display: flex; }
.row.g-4 > [class^="col-"] > .product-card,
.row.g-4 > [class*=" col-"] > .product-card { width: 100%; }

.product-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
    line-height: 1.4;
    height: 44px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.product-price {
    margin-bottom: 15px;
}

.current-price {
    font-size: 18px;
    font-weight: bold;
    color: #000; /* match SHOP.php */
}

.product-link-btn {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.product-link-btn:hover {
    transform: translateY(-2px);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .product-image {
        height: 200px;
    }
    
    .product-actions {
        opacity: 1;
        transform: translateX(0);
        position: static;
        flex-direction: row;
        justify-content: center;
        padding: 10px;
        background: rgba(255,255,255,0.9);
    }
    
    .action-btn {
        position: relative;
    }
}

/* Description handling to match SHOP.php */
.product-description {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 4;
    overflow: hidden;
    line-height: 1.5;
    color: #6c757d;
    font-size: 14px;
    min-height: calc(1.5em * 2.5);
    padding-right: 2px;
}
.product-content:not(:has(.product-description))::after {
    content: "";
    display: block;
    line-height: 1.5;
    min-height: calc(1.5em * 3);
}
.product-description::before {
    content: "Description";
    display: block;
    font-weight: 600;
    color: #212529;
    margin-bottom: 4px;
}
.product-description p { margin: 0 0 0.25rem; }
.product-description ul { margin: 0 0 0.25rem 1rem; padding-left: 1rem; }
.product-description li { margin: 0; }

.wishlist-btn.active { background: #dc3545; color: #fff; }
.wishlist-btn.active i { content: '\f004'; font-weight: 900; }
</style>

<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->


    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark py-lg-0 px-lg-5 wow fadeIn" data-wow-delay="0.1s">
        <a href="../index.php" class="navbar-brand ms-4 ms-lg-0">
            <h1 class="mb-0 text-primary text-uppercase">
                <img src="../IMG2/WEBTEKlogo.jpg" alt="logo"  style="width: 250px; height: 50px;">
            </h1>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-center">
         <a href="../index.php" class="nav-item nav-link">Home</a>
              <a href="../SHOP.php" class="nav-item nav-link active">SHOP</a>
           <a href="../TEAMS.php" class="nav-item nav-link">SERVICES</a>
          <a href="../NEWS.php" class="nav-item nav-link">GALLERY</a>
          <a href="../CONTACT.php" class="nav-item nav-link">CONTACT</a>
           <a href="../about.php" class="nav-item nav-link">ABOUT US</a>
          
    
          
              
                <!-- LOGIN button with white border -->
                <a href="#" class="nav-item nav-link btn btn-primary rounded-0 py-1 px-3 text-center border border-white" style="background-color: #1E1D1D;" data-bs-toggle="modal" data-bs-target="#LOGINMODAL">LOGIN</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->


   
<!-- KYUSI MERCH -->
<div class="container-fluid my-0 py-4" style="background-color: rgba(30, 29, 29, 1);">
    <div class="row gx-5 justify-content-center">
        <div class="col-lg-7 text-center">
            <div class="section-title position-relative text-center mx-auto" style="max-width: 600px;">
                <h1 class="display-4 text-uppercase text-white animated slideInDown">WEBTEK SHOP</h1>
            </div>
        </div>
    </div>
</div>
<div class="container-fluid">
    <div class="row bg-white p-5 pt-5">
        <!-- Main Content Column -->
        <div class="col-lg-9">
            <div class="row g-4">
        <?php
    // Fetch products from database (mirror SHOP.php)
        $products_query = "SELECT * FROM products ORDER BY created_at DESC";
        $products_result = mysqli_query($con, $products_query);

        if (!$products_result) {
            die("Database query failed: " . mysqli_error($con));
        }

        $products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);

        if (!empty($products)): 
            foreach($products as $index => $item): 
                // Prepare image
                $images = [];
                $image_path = $item['image_path'] ?? '';
                $decoded = json_decode($image_path, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) { $images = $decoded; } else { $images = [$image_path]; }
                $main_image = $images[0] ?: 'IMG2/default-product.svg';
                // Price range and inquiry
                $is_inquire = isset($item['inquire']) && ($item['inquire'] === 1 || $item['inquire'] === '1' || strtolower((string)$item['inquire']) === 'active');
                $display_price = number_format((float)($item['price'] ?? 0), 2);
                $min_price_for_filter = (float)($item['price'] ?? 0);
                $max_price_for_filter = (float)($item['price'] ?? 0);
                if (!$is_inquire && !empty($item['variant_prices'])) {
                    $variant_prices = json_decode($item['variant_prices'], true);
                    if (is_array($variant_prices) && !empty($variant_prices)) {
                        $vals = array_map('floatval', array_values($variant_prices));
                        $min_price_for_filter = min($vals);
                        $max_price_for_filter = max($vals);
                        $display_price = $min_price_for_filter == $max_price_for_filter ? number_format($min_price_for_filter, 2) : number_format($min_price_for_filter, 2) . ' - ' . number_format($max_price_for_filter, 2);
                    }
                }
                if ($is_inquire) { $display_price = 'For Inquiry'; }
            ?>
                <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                    <div class="product-card h-100" data-min-price="<?= $min_price_for_filter ?>" data-max-price="<?= $max_price_for_filter ?>" data-product-url="product.php?id=<?= (int)$item['id'] ?>">
                        <div class="product-image-container position-relative">
                            <a href="product.php?id=<?= (int)$item['id'] ?>" class="d-block">
                                <img src="../<?php echo htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="product-image"
                                     onerror="this.onerror=null; this.src='../IMG2/default-product.svg';">
                            </a>
                            
                            <!-- Action Icons -->
                            <div class="product-actions">
                                <button class="action-btn wishlist-btn guest-action" data-product-id="product-<?= (int)$item['id'] ?>" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <?php if (!$is_inquire): ?>
                                <button class="action-btn cart-btn guest-action" data-product-id="product-<?= (int)$item['id'] ?>" title="Add to Cart">
                                    <i class="fas fa-shopping-cart"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="product-info">
                            <div class="product-content">
                                <h5 class="product-title"><a href="product.php?id=<?= (int)$item['id'] ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($item['name']); ?></a></h5>
                                <?php if (!empty($item['category'])): ?>
                                <div class="mb-2">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="product-price">
                                    <?php if ($is_inquire): ?>
                                        <span class="current-price">For Inquiry</span>
                                    <?php else: ?>
                                        <span class="current-price">₱<?= $display_price ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php
                                    $rawDesc = $item['description'] ?? '';
                                    $plainDesc = trim(strip_tags($rawDesc));
                                    if ($plainDesc !== ''):
                                        $allowedTags = '<p><br><strong><b><em><ul><ol><li>';
                                        $safeDesc = strip_tags($rawDesc, $allowedTags);
                                ?>
                                <div class="product-description mb-3">
                                    <?= $safeDesc ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-button-wrapper">
                                <?php if ($is_inquire): ?>
                                    <a class="btn btn-primary product-link-btn" href="https://web.facebook.com/webtekincadvancetechnologyandsolution?is-descendent-of-single-product-block=false&_rdc=1&_rdr#" target="_blank" rel="noopener noreferrer">
                                        Inquire Now
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-primary product-link-btn" href="product.php?id=<?= (int)$item['id'] ?>">
                                        View Details
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach;
        else: ?>
            <!-- Sample Products for Demo -->
            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Headset" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-1" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-1" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">Gaming Headset Pro</h5>
                        <div class="product-price">
                            <span class="current-price">₱2,999.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Mouse" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-2" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-2" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">RGB Gaming Mouse</h5>
                        <div class="product-price">
                            <span class="current-price">₱1,599.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Keyboard" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-3" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-3" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">Mechanical Gaming Keyboard</h5>
                        <div class="product-price">
                            <span class="current-price">₱3,299.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Chair" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-4" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-4" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">Ergonomic Gaming Chair</h5>
                        <div class="product-price">
                            <span class="current-price">₱7,999.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Monitor" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-5" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-5" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">24" Gaming Monitor 144Hz</h5>
                        <div class="product-price">
                            <span class="current-price">₱12,999.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                <div class="product-card h-100">
                    <div class="product-image-container position-relative">
                        <img src="../IMG2/default-product.svg" alt="Gaming Controller" class="product-image">
                        <div class="product-actions">
                            <button class="action-btn wishlist-btn guest-action" data-product-id="sample-6" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="action-btn cart-btn guest-action" data-product-id="sample-6" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">Wireless Gaming Controller</h5>
                        <div class="product-price">
                            <span class="current-price">₱1,899.00</span>
                        </div>
                        <button class="btn btn-primary product-link-btn">View Details</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
            </div>
            
            <!-- Results info and Sort controls (mirror SHOP.php) -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div id="resultsInfo" class="text-muted small">Loading products...</div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end align-items-center gap-2">
                        <label class="form-label mb-0 small">Sort by:</label>
                        <select id="sortSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="created_at:DESC">Newest First</option>
                            <option value="created_at:ASC">Oldest First</option>
                            <option value="name:ASC">Name A-Z</option>
                            <option value="name:DESC">Name Z-A</option>
                            <option value="price:ASC">Price Low-High</option>
                            <option value="price:DESC">Price High-Low</option>
                        </select>
                    </div>
                </div>
            </div>
            <!-- Pagination -->
            <nav aria-label="Product pagination" id="paginationContainer" style="display: none;">
                <ul class="pagination justify-content-center"></ul>
            </nav>
        </div>

        <!-- Right Sidebar -->
        <?php
    // Build categories and price range like SHOP.php for guest page
        $categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
        $categories_result = mysqli_query($con, $categories_query);
        $categories = [];
        if ($categories_result) { while ($row = mysqli_fetch_assoc($categories_result)) { $categories[] = $row['category']; } }
        $all_prices = [];
        $price_res = mysqli_query($con, "SELECT price FROM products WHERE price IS NOT NULL AND price != ''");
        if ($price_res) { while ($r = mysqli_fetch_assoc($price_res)) { if (is_numeric($r['price'])) $all_prices[] = (float)$r['price']; } }
        $vp_res = mysqli_query($con, "SELECT variant_prices FROM products WHERE variant_prices IS NOT NULL AND variant_prices != ''");
        if ($vp_res) { while ($r = mysqli_fetch_assoc($vp_res)) { $vpjson = $r['variant_prices']; if ($vpjson) { $vp = json_decode($vpjson, true); if (is_array($vp)) { foreach ($vp as $v) { if (is_numeric($v)) $all_prices[] = (float)$v; } } } } }
        $min_price = !empty($all_prices) ? min($all_prices) : 0;
        $max_price = !empty($all_prices) ? max($all_prices) : 25077;
        ?>
        <div class="col-lg-3">
            <!-- Search Box -->
            <div class="mb-4">
                <h4 class="mb-3" style="color:#000">Search</h4>
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Search products..." style="border: 1px solid #ddd; padding: 10px;">
                    <button class="btn btn-danger" style="background-color:#eb1616!important" type="button">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>

            <!-- Categories -->
            <div class="mb-4">
                <h4 class="mb-3" style="color:#000">Categories</h4>
                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="all">
                        All Products
                        <i class="bi bi-chevron-right"></i>
                    </a>
                    <?php foreach($categories as $category): ?>
                        <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="<?= htmlspecialchars($category) ?>">
                            <?= htmlspecialchars($category) ?>
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Price Filter -->
            <div class="mb-4">
                <h4 class="mb-3">Filter by price</h4>
                <div class="price-filter">
                    <input type="range" class="form-range mb-3" id="priceRange" min="<?= $min_price ?>" max="<?= $max_price ?>" value="<?= $max_price ?>">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="input-group input-group-sm" style="width: 45%;">
                            <span class="input-group-text">₱</span>
                            <input type="number" class="form-control" id="minPriceInput" value="<?= $min_price ?>" min="<?= $min_price ?>">
                        </div>
                        <div class="px-2">-</div>
                        <div class="input-group input-group-sm" style="width: 45%;">
                            <span class="input-group-text">₱</span>
                            <input type="number" class="form-control" id="maxPriceInput" value="<?= $max_price ?>" max="<?= $max_price ?>">
                        </div>
                    </div>
                    <button class="btn w-100 mt-3" style="background-color:#eb1616!important; color:#fff!important;" id="priceFilterBtn">Filter</button>
                    <button class="btn btn-outline-secondary w-100 mt-2" id="clearFiltersBtn">✖ Clear All Filters</button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- KYUSI MERCH END -->
    <?php include '../components/footer.php'; ?>
    <!-- Footer End -->
  


    <!-- Back to Top -->
    <?php include __DIR__ . '/../components/contact-modal.php'; ?>


    <?php include '../components/auth-modals.php'; ?>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../lib/wow/wow.min.js"></script>
    <script src="../lib/easing/easing.min.js"></script>
    <script src="../lib/waypoints/waypoints.min.js"></script>
    <script src="../lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>






 
<!-- Add SweetAlert2 CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>




$('#LOGINMODAL').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false);
});


$('#registerModal').on('hidden.bs.modal', function () {
    $(this).find('button').prop('disabled', false); 
});





// Login form submission
$('#form1').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        type: 'POST',
        url: window.location.pathname,
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Show success message
                Swal.fire({
                    title: 'Welcome Back!',
                    text: response.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    background: '#ffffff',
                    color: '#000000'
                }).then(() => {
                    // Redirect to SHOP.php
                    window.location.href = "../SHOP.php";
                });
            } else {
                // Show error message
                Swal.fire({
                    title: 'Error',
                    text: response.message,
                    icon: 'error',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000'
                });
            }
        }
    });
});

// Registration form submission
$('#form2').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        type: 'POST',
        url: window.location.pathname,
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Show success message
                Swal.fire({
                    title: 'Welcome to WEBTEK!',
                    text: response.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    background: '#ffffff',
                    color: '#000000'
                }).then(() => {
                    // Properly close the registration modal
                    $('#registerModal').modal('hide');
                    // Remove modal backdrop if it exists
                    $('.modal-backdrop').remove();
                    // Reset body classes
                    $('body').removeClass('modal-open');
                    // Clear any inline styles added by Bootstrap
                    $('body').removeAttr('style');
                    // Clear the form
                    $('#form2')[0].reset();
                    // Show login modal
                    $('#LOGINMODAL').modal('show');
                });
            } else {
                // Show error message
                Swal.fire({
                    title: 'Error',
                    text: response.message,
                    icon: 'error',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000'
                });
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            Swal.fire({
                title: 'Error',
                text: 'An error occurred. Please try again.',
                icon: 'error',
                confirmButtonColor: '#6B0000',
                background: '#ffffff',
                color: '#000000'
            });
        }
    });
});

// Guest Product Card Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Pagination state
    const PAGE_SIZE = 9; // 3 rows * 3 columns
    let currentPage = 1;
    // Cache initial DOM order for created_at sorting (Newest First)
    window.__originalProductOrder = Array.from(document.querySelectorAll('.col-xl-4'));
    // Mark everything filter-visible initially
    window.__originalProductOrder.forEach(c => { try { c.dataset.filterVisible = '1'; } catch(e){} });
    // Handler to open login modal
    function promptLogin() {
        Swal.fire({
            title: 'Login Required',
            text: 'Please login or create an account to add items to cart and wishlist',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#6B0000',
            cancelButtonColor: '#7F7F7F',
            confirmButtonText: 'Login',
            cancelButtonText: 'Register',
            background: '#ffffff',
            color: '#000000',
            iconColor: '#007bff'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#LOGINMODAL').modal('show');
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                $('#registerModal').modal('show');
            }
        });
    }

    // Guest action handlers for cart and wishlist
    document.querySelectorAll('.guest-action').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            promptLogin();
        });
    });

    // Make product-card clickable like MERCH
    document.querySelectorAll('.product-card.h-100').forEach(card => {
        const linkEl = card.querySelector('a[href^="product.php?id="]');
        const url = card.dataset.productUrl || (linkEl ? linkEl.getAttribute('href') : null);
        if (!url) return;
        const shouldIgnore = (evt) => !!evt.target.closest('a, button, .product-actions, .product-button-wrapper, input, select, textarea, label');
        card.style.cursor = 'pointer';
        card.addEventListener('click', (evt) => { if (!shouldIgnore(evt)) { window.location.href = url; } });
        card.addEventListener('keydown', (evt) => { if ((evt.key === 'Enter' || evt.key === ' ') && !shouldIgnore(evt)) { evt.preventDefault(); window.location.href = url; } });
    });

    // Search functionality for guest mode
    const searchInput = document.querySelector('input[placeholder="Search products..."]');
    const searchBtn = document.querySelector('.btn-danger');
    // Price filter functionality (overlap-aware)
    const priceRange = document.getElementById('priceRange');
    const minPriceInput = document.getElementById('minPriceInput');
    const maxPriceInput = document.getElementById('maxPriceInput');
    const filterBtn = document.getElementById('priceFilterBtn');
    const clearFiltersBtn = document.getElementById('clearFiltersBtn');
    const categoryLinks = document.querySelectorAll('.category-filter');

    function getSelectedCategory(){
        const active = document.querySelector('.category-filter.active');
        return (active ? (active.getAttribute('data-category')||'all') : 'all').toLowerCase();
    }

    function applyAllFilters(){
        const searchTerm = (searchInput?.value || '').toLowerCase().trim();
        const category = getSelectedCategory();
        const minPrice = parseFloat(minPriceInput?.value) || 0;
        const maxPrice = parseFloat(maxPriceInput?.value) || Number.MAX_SAFE_INTEGER;
        const containers = Array.from(document.querySelectorAll('.col-xl-4'));
        let visibleCount = 0;
        containers.forEach(container => {
            const card = container.querySelector('.product-card');
            if (!card) { container.style.display = 'none'; return; }
            const title = (card.querySelector('.product-title')?.textContent || '').toLowerCase();
            const catText = (card.querySelector('.badge')?.textContent || '').toLowerCase();
            const desc = (card.querySelector('.product-description')?.textContent || '').toLowerCase();
            const pmin = parseFloat(card.getAttribute('data-min-price')) || 0;
            const pmax = parseFloat(card.getAttribute('data-max-price')) || 0;
            const matchesSearch = !searchTerm || title.includes(searchTerm) || catText.includes(searchTerm) || desc.includes(searchTerm);
            const matchesCategory = (category==='all') || (catText === category.toLowerCase());
            const matchesPrice = (pmin <= maxPrice && pmax >= minPrice);
            const show = matchesSearch && matchesCategory && matchesPrice;
            container.dataset.filterVisible = show ? '1' : '0';
            if (show) visibleCount++;
        });
        updateNoResultsMessage(visibleCount, 'filter');
        applyPagination(true);
    }

    function performSearch(){ applyAllFilters(); }
    searchBtn?.addEventListener('click', performSearch);
    searchInput?.addEventListener('keypress', function(e) { if (e.key === 'Enter') { e.preventDefault(); performSearch(); } });
    searchInput?.addEventListener('input', function(){ clearTimeout(this.searchTimeout); this.searchTimeout = setTimeout(performSearch, 300); });

    function filterByPrice(){ applyAllFilters(); }
    filterBtn?.addEventListener('click', filterByPrice);
    // Category filtering
    categoryLinks.forEach(link => {
        link.addEventListener('click', function(e){
            e.preventDefault();
            categoryLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            applyAllFilters();
        });
    });
    // Clear all filters
    clearFiltersBtn?.addEventListener('click', function(e){
        e.preventDefault();
        if (searchInput) searchInput.value = '';
        // set All active
        categoryLinks.forEach(l => l.classList.remove('active'));
        const allLink = Array.from(categoryLinks).find(l => (l.getAttribute('data-category')||'').toLowerCase()==='all');
        allLink?.classList.add('active');
        // reset price range to bounds
        if (priceRange && maxPriceInput) priceRange.value = maxPriceInput.getAttribute('max') || priceRange.value;
        if (minPriceInput) minPriceInput.value = minPriceInput.getAttribute('min') || '';
        if (maxPriceInput) maxPriceInput.value = maxPriceInput.getAttribute('max') || '';
        // reset sort to default
        const sortSelect = document.getElementById('sortSelect');
        if (sortSelect) sortSelect.value = 'created_at:DESC';
        applyAllFilters();
        if (typeof sortProducts === 'function') sortProducts();
    });
    priceRange?.addEventListener('input', function() { if (maxPriceInput) maxPriceInput.value = this.value; });
    minPriceInput?.addEventListener('input', function() { if (parseInt(this.value) > parseInt(maxPriceInput.value)) this.value = maxPriceInput.value; });
    maxPriceInput?.addEventListener('input', function() { if (parseInt(this.value) < parseInt(minPriceInput.value)) this.value = minPriceInput.value; if (priceRange) priceRange.value = this.value; });

    // Sorting
    const sortSelect = document.getElementById('sortSelect');
    function sortProducts(){
        const [sortBy, sortOrder] = (sortSelect?.value || 'created_at:DESC').split(':');
        const productContainers = Array.from(document.querySelectorAll('.col-xl-4'));
        const productsGrid = document.querySelector('.row.g-4');

        // Handle created_at specially: DOM is Newest First by default; Oldest First reverses it
        if (sortBy==='created_at'){
            const base = (window.__originalProductOrder && window.__originalProductOrder.length)
                ? window.__originalProductOrder
                : productContainers;
            const ordered = sortOrder==='ASC' ? base.slice().reverse() : base.slice();
            productsGrid.innerHTML = '';
            ordered.forEach(c => productsGrid.appendChild(c));
            applyPagination(false);
            return;
        }

        // Other sorts: name, price
        productContainers.sort((a,b)=>{
            const cardA = a.querySelector('.product-card');
            const cardB = b.querySelector('.product-card');
            if (sortBy==='name'){
                const valueA = cardA.querySelector('.product-title').textContent.trim().toLowerCase();
                const valueB = cardB.querySelector('.product-title').textContent.trim().toLowerCase();
                return sortOrder==='ASC'?valueA.localeCompare(valueB):valueB.localeCompare(valueA);
            }
            if (sortBy==='price'){
                const valueA = parseFloat(cardA.getAttribute('data-min-price'))||0;
                const valueB = parseFloat(cardB.getAttribute('data-min-price'))||0;
                return sortOrder==='ASC'?valueA-valueB:valueB-valueA;
            }
            return 0;
        });
        productsGrid.innerHTML = '';
        productContainers.forEach(c => productsGrid.appendChild(c));
        applyPagination(false);
    }
    sortSelect?.addEventListener('change', sortProducts);

    function getAllProductContainers(){ return Array.from(document.querySelectorAll('.row.g-4 > .col-xl-4')); }
    function getFilteredContainers(){ return getAllProductContainers().filter(c => (c.dataset.filterVisible ?? '1') !== '0'); }
    function renderPagination(){
        const paginationNav = document.getElementById('paginationContainer');
        const ul = paginationNav?.querySelector('ul.pagination');
        if (!paginationNav || !ul) return;
        const totalFiltered = getFilteredContainers().length;
        const totalPages = Math.ceil(totalFiltered / PAGE_SIZE) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;
        if (totalPages <= 1){ paginationNav.style.display = 'none'; ul.innerHTML=''; return; }
        paginationNav.style.display = '';
        ul.innerHTML = '';
        const makeLi = (text, page, disabled=false, active=false, ariaLabel='') => {
            const li = document.createElement('li');
            li.className = `page-item${disabled?' disabled':''}${active?' active':''}`;
            const a = document.createElement('a');
            a.className = 'page-link';
            a.href = '#';
            if (ariaLabel) a.setAttribute('aria-label', ariaLabel);
            a.textContent = text;
            a.addEventListener('click', (e)=>{
                e.preventDefault();
                if (disabled || active) return;
                currentPage = page;
                applyPagination();
            });
            li.appendChild(a);
            return li;
        };
        ul.appendChild(makeLi('«', currentPage-1, currentPage===1, false, 'Previous'));
        for (let p=1; p<=totalPages; p++) ul.appendChild(makeLi(String(p), p, false, p===currentPage));
        ul.appendChild(makeLi('»', currentPage+1, currentPage===totalPages, false, 'Next'));
    }
    function applyPagination(resetToFirst=false){
        if (resetToFirst) currentPage = 1;
        const filtered = getFilteredContainers();
        const startIdx = (currentPage-1) * PAGE_SIZE;
        const endIdx = startIdx + PAGE_SIZE;
        // Hide filter-hidden items
        getAllProductContainers().forEach(c => { if ((c.dataset.filterVisible ?? '1') === '0') c.style.display = 'none'; });
        // Show only page slice
        filtered.forEach((c, idx) => { c.style.display = (idx>=startIdx && idx<endIdx) ? 'block' : 'none'; });
        renderPagination();
        updateResultsInfo();
    }
    function updateResultsInfo(){
        const all = getAllProductContainers();
        const filtered = getFilteredContainers();
        const total = all.length;
        const totalFiltered = filtered.length;
        const start = totalFiltered ? ((currentPage-1)*PAGE_SIZE + 1) : 0;
        const end = Math.min(currentPage*PAGE_SIZE, totalFiltered);
        const el = document.getElementById('resultsInfo');
        if (!el) return;
        if (totalFiltered <= PAGE_SIZE){
            el.textContent = (totalFiltered===total) ? `Showing ${total} products` : `Showing ${totalFiltered} of ${total} products`;
        } else {
            el.textContent = `Showing ${start}-${end} of ${totalFiltered} products`;
        }
    }
    applyPagination(true);

    // No results / category message helpers
    function updateNoResultsMessage(visibleCount, filterType){
        document.getElementById('noResultsMessage')?.remove();
        if (visibleCount===0){
            const noResultsDiv = document.createElement('div');
            noResultsDiv.id = 'noResultsMessage'; noResultsDiv.className = 'col-12 text-center py-5';
            noResultsDiv.innerHTML = `
                <div class="card"><div class="card-body">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Products Found</h5>
                    <p class="text-muted mb-3">No products match your current criteria.</p>
                    <a class="btn btn-primary" href="#" onclick="window.location.reload()"><i class="fas fa-refresh"></i> Reset</a>
                </div></div>`;
            document.querySelector('.row.g-4').appendChild(noResultsDiv);
        }
    }

    // Default active category to 'All' if none selected
    (function(){
        const links = Array.from(document.querySelectorAll('.category-filter'));
        if (!links.some(l => l.classList.contains('active'))){
            const allLink = links.find(l => (l.getAttribute('data-category')||'').toLowerCase()==='all');
            allLink?.classList.add('active');
        }
    })();

    // Apply category from URL
    (function(){
        const params = new URLSearchParams(window.location.search);
        const fromQuery = params.get('category');
        const fromHash = decodeURIComponent((window.location.hash||'').replace(/^#/,''));
        const target = (fromQuery&&fromQuery.trim())?fromQuery.trim():(fromHash&&fromHash.trim())?fromHash.trim():'';
        if (!target) return;
        const links = Array.from(document.querySelectorAll('.category-filter'));
        const match = links.find(l => (l.getAttribute('data-category')||'').trim().toLowerCase() === target.toLowerCase());
        match?.click();
    })();

    // Real-time updates for guests, using ../ajax path
    let lastUpdateTimestamp = new Date().toISOString().slice(0,19).replace('T',' ');
    let updateInterval;
    async function checkForNewProducts(){
        try {
            const response = await fetch(`../ajax/get_products.php?last_update=${encodeURIComponent(lastUpdateTimestamp)}`);
            if (!response.ok) return;
            const data = await response.json();
            if (data.success && data.new_products_count > 0){
                lastUpdateTimestamp = data.timestamp;
                const productsGrid = document.querySelector('.row.g-4');
                data.products.forEach(p => {
                    let images=[]; try { const dec = JSON.parse(p.image_path); images = Array.isArray(dec)?dec:[p.image_path]; } catch { images=[p.image_path]; }
                    const mainImage = images[0];
                    const isInquire = (p.inquire===1 || p.inquire==='1' || String(p.inquire).toLowerCase()==='active');
                    let displayPrice=''; let minF=0, maxF=0;
                    if (isInquire){ displayPrice='For Inquiry'; }
                    else {
                        let base = parseFloat(p.price||0)||0; minF=base; maxF=base; displayPrice = base.toFixed(2);
                        if (p.variant_prices){ try { const map = JSON.parse(p.variant_prices); const vals = Array.isArray(map)?map:Object.values(map||{}); if (vals.length){ const mn=Math.min(...vals.map(v=>parseFloat(v)||0)); const mx=Math.max(...vals.map(v=>parseFloat(v)||0)); minF=mn; maxF=mx; displayPrice = mn===mx?mn.toFixed(2):`${mn.toFixed(2)} - ${mx.toFixed(2)}`; } } catch{} }
                    }
                    const html = `
                        <div class=\"col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4\">
                            <div class=\"product-card h-100\" data-min-price=\"${minF}\" data-max-price=\"${maxF}\" data-product-url=\"product.php?id=${p.id}\">
                                <div class=\"product-image-container position-relative\">
                                    <a href=\"product.php?id=${p.id}\" class=\"d-block\">
                                        <img src=\"../${(mainImage||'').replace(/\"/g,'&quot;')}\" alt=\"${(p.name||'').replace(/\"/g,'&quot;')}\" class=\"product-image\" onerror=\"this.onerror=null; this.src='../IMG2/default-product.svg';\">
                                    </a>
                                    <div class=\"product-actions\">
                                        <button class=\"action-btn wishlist-btn guest-action\" data-product-id=\"product-${p.id}\" title=\"Add to Wishlist\"><i class=\"far fa-heart\"></i></button>
                                        ${!isInquire?`<button class=\"action-btn cart-btn guest-action\" data-product-id=\"product-${p.id}\" title=\"Add to Cart\"><i class=\"fas fa-shopping-cart\"></i></button>`:''}
                                    </div>
                                </div>
                                <div class=\"product-info\">
                                    <div class=\"product-content\">
                                        <h5 class=\"product-title\"><a href=\"product.php?id=${p.id}\" class=\"text-decoration-none text-dark\">${(p.name||'')}</a></h5>
                                        ${p.category?`<div class='mb-2'><span class='badge bg-secondary'>${p.category}</span></div>`:''}
                                        <div class=\"product-price\">${isInquire?`<span class='current-price'>For Inquiry</span>`:`<span class='current-price'>₱${displayPrice}</span>`}</div>
                                    </div>
                                    <div class=\"product-button-wrapper\">
                                        ${isInquire?`<a class='btn btn-primary product-link-btn' href='https://web.facebook.com/webtekincadvancetechnologyandsolution?is-descendent-of-single-product-block=false&_rdc=1&_rdr#' target='_blank' rel='noopener noreferrer'>Inquire Now</a>`:`<a class='btn btn-primary product-link-btn' href='product.php?id=${p.id}'>View Details</a>`}
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    productsGrid.insertAdjacentHTML('afterbegin', html);
                });
                document.querySelectorAll('.guest-action').forEach(btn => {
                    if (!btn._guestBound){ btn._guestBound=true; btn.addEventListener('click', (e)=>{ e.preventDefault(); e.stopPropagation(); promptLogin(); }); }
                });
                // Rebind guest handlers and re-apply current filters
                try { if (typeof applyAllFilters === 'function') applyAllFilters(); } catch(e) {}
                // Update original order cache: re-capture current DOM order as Newest First
                try { window.__originalProductOrder = Array.from(document.querySelectorAll('.col-xl-4')); } catch(e) {}
                // Ensure newly injected items are filter-visible and re-apply pagination
                try { document.querySelectorAll('.row.g-4 > .col-xl-4').forEach(c=>{ if (!c.dataset.filterVisible) c.dataset.filterVisible='1'; }); } catch(e){}
                applyPagination(false);
            }
        } catch(e) { /* ignore */ }
    }
    function startUpdates(){ stopUpdates(); checkForNewProducts(); updateInterval = setInterval(checkForNewProducts, 30000); }
    function stopUpdates(){ if (updateInterval){ clearInterval(updateInterval); updateInterval = null; } }
    startUpdates();
    window.addEventListener('beforeunload', stopUpdates);
    document.addEventListener('visibilitychange', ()=>{ if (document.hidden) stopUpdates(); else startUpdates(); });
});

// Login Modal: Password toggle
const passwordFieldLogin = document.getElementById('inputPassword1');
const eyeSlashIconLogin = document.getElementById('eye-slash-login');
const eyeOpenIconLogin = document.getElementById('eye-open-login');

// Register Modal: Password toggle
const passwordFieldRegister = document.getElementById('inputPassword2');
const eyeSlashIconRegister = document.getElementById('eye-slash-register');
const eyeOpenIconRegister = document.getElementById('eye-open-register');

// Function to toggle password visibility in Login Modal
document.querySelector('#eye-slash-login').parentElement.addEventListener('click', function() {
    if (passwordFieldLogin.type === "password") {
        passwordFieldLogin.type = "text";
        eyeSlashIconLogin.classList.add('d-none');
        eyeOpenIconLogin.classList.remove('d-none');
    } else {
        passwordFieldLogin.type = "password";
        eyeOpenIconLogin.classList.add('d-none');
        eyeSlashIconLogin.classList.remove('d-none');
    }
});

// Function to toggle password visibility in Register Modal
document.querySelector('#eye-slash-register').parentElement.addEventListener('click', function() {
    if (passwordFieldRegister.type === "password") {
        passwordFieldRegister.type = "text";
        eyeSlashIconRegister.classList.add('d-none');
        eyeOpenIconRegister.classList.remove('d-none');
    } else {
        passwordFieldRegister.type = "password";
        eyeOpenIconRegister.classList.add('d-none');
        eyeSlashIconRegister.classList.remove('d-none');
    }
});

function initializePasswordToggles() {
    // For login password
    const loginPasswordInput = document.getElementById('inputPasswordLogin');
    const loginEyeSlash = document.getElementById('eye-slash-login');
    const loginEyeOpen = document.getElementById('eye-open-login');

    if (loginEyeSlash && loginEyeOpen && loginPasswordInput) {
        loginEyeSlash.addEventListener('click', function() {
            loginPasswordInput.type = 'text';
            loginEyeSlash.classList.add('d-none');
            loginEyeOpen.classList.remove('d-none');
        });

        loginEyeOpen.addEventListener('click', function() {
            loginPasswordInput.type = 'password';
            loginEyeSlash.classList.remove('d-none');
            loginEyeOpen.classList.add('d-none');
        });
    }

    // For register password
    const registerPasswordInput = document.getElementById('inputPasswordRegister');
    const registerEyeSlash = document.getElementById('eye-slash-register');
    const registerEyeOpen = document.getElementById('eye-open-register');

    if (registerEyeSlash && registerEyeOpen && registerPasswordInput) {
        registerEyeSlash.addEventListener('click', function() {
            registerPasswordInput.type = 'text';
            registerEyeSlash.classList.add('d-none');
            registerEyeOpen.classList.remove('d-none');
        });

        registerEyeOpen.addEventListener('click', function() {
            registerPasswordInput.type = 'password';
            registerEyeSlash.classList.remove('d-none');
            registerEyeOpen.classList.add('d-none');
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initializePasswordToggles();
});








</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // For login password
        const loginPasswordInput = document.getElementById('inputPasswordLogin');
        const loginEyeSlash = document.getElementById('eye-slash-login');
        const loginEyeOpen = document.getElementById('eye-open-login');

        if (loginEyeSlash && loginEyeOpen && loginPasswordInput) {
            loginEyeSlash.addEventListener('click', function() {
                loginPasswordInput.type = 'text';
                loginEyeSlash.classList.add('d-none');
                loginEyeOpen.classList.remove('d-none');
            });

            loginEyeOpen.addEventListener('click', function() {
                loginPasswordInput.type = 'password';
                loginEyeSlash.classList.remove('d-none');
                loginEyeOpen.classList.add('d-none');
            });
        }

        // For register password
        const registerPasswordInput = document.getElementById('inputPasswordRegister');
        const registerEyeSlash = document.getElementById('eye-slash-register');
        const registerEyeOpen = document.getElementById('eye-open-register');

        if (registerEyeSlash && registerEyeOpen && registerPasswordInput) {
            registerEyeSlash.addEventListener('click', function() {
                registerPasswordInput.type = 'text';
                registerEyeSlash.classList.add('d-none');
                registerEyeOpen.classList.remove('d-none');
            });

            registerEyeOpen.addEventListener('click', function() {
                registerPasswordInput.type = 'password';
                registerEyeSlash.classList.remove('d-none');
                registerEyeOpen.classList.add('d-none');
            });
        }
    });
</script>
</body>

</html>