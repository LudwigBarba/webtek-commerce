<?php
session_start();

// Include database connection with error handling
require_once 'admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/shop-logout.php"); 
    exit();
}

// Fetch products from database
$products_query = "SELECT * FROM products ORDER BY created_at DESC";
$products_result = mysqli_query($con, $products_query);

if (!$products_result) {
    die("Database query failed: " . mysqli_error($con));
}

$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);

// Get unique categories for sidebar
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categories_result = mysqli_query($con, $categories_query);
$categories = [];
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row['category'];
    }
}

// Get price range for filter including variant prices
$all_prices = [];

// Get base prices
$price_query = "SELECT price FROM products WHERE price IS NOT NULL AND price != ''";
$price_result = mysqli_query($con, $price_query);
if ($price_result) {
    while ($row = mysqli_fetch_assoc($price_result)) {
        if (is_numeric($row['price'])) {
            $all_prices[] = (float)$row['price'];
        }
    }
}

// Get variant prices
$variant_query = "SELECT variant_prices FROM products WHERE variant_prices IS NOT NULL AND variant_prices != ''";
$variant_result = mysqli_query($con, $variant_query);
if ($variant_result) {
    while ($row = mysqli_fetch_assoc($variant_result)) {
        $variant_prices_json = $row['variant_prices'];
        if (!empty($variant_prices_json)) {
            $variant_prices = json_decode($variant_prices_json, true);
            if (is_array($variant_prices)) {
                foreach ($variant_prices as $variant_price) {
                    if (is_numeric($variant_price)) {
                        $all_prices[] = (float)$variant_price;
                    }
                }
            }
        }
    }
}

// Calculate min and max prices
$min_price = !empty($all_prices) ? min($all_prices) : 0;
$max_price = !empty($all_prices) ? max($all_prices) : 25077;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Webtek Philippines Incorporated</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
   <link rel="shortcut icon" href="IMG2/navicon-logo.png" type="image/x-icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/feedback.css" rel="stylesheet">

    <style>
        /* Align base page resolution/layout with index.php */
        html, body {
            overflow-x: hidden !important;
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

        body{
            background-color: #ffffff !important;
        }

        .main-content {
            width: 100%;
            min-height: calc(100vh - 200px); /* Adjust based on footer height */
        }

        /* Maintain your existing responsive styles */
        @media (max-width: 768px) {
            .main-content {
                min-height: calc(100vh - 150px);
            }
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

.list-group-item.active {
    background-color: #dc3545;
    color: white;
    border-color: #dc3545;
}

.list-group-item.active:hover {
    background-color: #c82333;
    color: white;
}

.list-group-item i {
    opacity: 0;
    transition: all 0.3s ease;
}

.list-group-item:hover i,
.list-group-item.active i {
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
    /* Ensure the card can stretch to match tallest in the row */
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
    height: 220px; /* reduced to shorten overall card */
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

.wishlist-btn.active {
    background: #dc3545;
    color: white;
}

.wishlist-btn.active i {
    content: '\f004';
    font-weight: 900;
}

.cart-btn:hover {
    background: #007bff;
    color: white;
}

.product-info {
    padding: 16px; /* slightly tighter */
    text-align: left;
    display: flex;
    flex-direction: column;
    /* Allow the info section to grow so the button can stick to the bottom */
    flex: 1 1 auto;
}

.product-content {
    /* Let content take remaining space above the button */
    flex: 1 1 auto;
}

.product-button-wrapper {
    margin-top: auto;
    padding-top: 15px;
}

/* Keep image section from shrinking when card stretches */
.product-image-container { flex-shrink: 0; }

/* Make Bootstrap grid columns stretch children to equal heights */
.row.g-4 > [class^="col-"],
.row.g-4 > [class*=" col-"] {
    display: flex;
}
.row.g-4 > [class^="col-"] > .product-card,
.row.g-4 > [class*=" col-"] > .product-card {
    width: 100%;
}

/* Description handling: clamp to fixed lines when present */
.product-description {
    /* Clamp multi-line HTML content with ellipsis without altering containers */
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 4; /* show a bit less to keep card compact */
    overflow: hidden;
    line-height: 1.5;
    color: #6c757d;
    font-size: 14px;
    min-height: calc(1.5em * 2.5); /* slightly smaller baseline */
}

/* When description node is missing, reserve the same space virtually */
.product-content:not(:has(.product-description))::after {
    content: "";
    display: block;
    line-height: 1.5;
    min-height: calc(1.5em * 3);
}

/* Add a small heading label without touching HTML */
.product-description::before {
    content: "Description";
    display: block;
    font-weight: 600;
    color: #212529;
    margin-bottom: 4px; /* tighter spacing */
}

/* Visually indent lines that already start with a bullet character '•' */
/* Normalize list spacing in clamped block */
.product-description p { margin: 0 0 0.25rem; }
.product-description ul { margin: 0 0 0.25rem 1rem; padding-left: 1rem; }
.product-description li { margin: 0; }

/* Optional: if your text uses dashes instead of bullets, the hanging indent still helps */
.product-description {
    padding-right: 2px; /* tiny padding to avoid clipping ellipsis */
}

.product-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px; 
    line-height: 1.4;
    height: 44px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.product-price {
    margin-bottom: 10px; 
}

.current-price {
    font-size: 18px;
    font-weight: bold;
    color: #000; /* Changed from blue to black */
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

/* Animation for wishlist toggle */
@keyframes heartBeat {
    0% { transform: scale(1); }
    14% { transform: scale(1.3); }
    28% { transform: scale(1); }
    42% { transform: scale(1.3); }
    70% { transform: scale(1); }
}

.wishlist-btn.animate {
    animation: heartBeat 0.8s ease-in-out;
}

/* Loading states */
.action-btn.loading {
    pointer-events: none;
}

.action-btn.loading i {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Variant Modal Styles */
.variant-options {
    display: grid;
    gap: 10px;
}

.variant-option {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 12px 16px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.variant-option:hover {
    border-color: #007bff;
    background-color: #f8f9fa;
}

.variant-option.selected {
    border-color: #007bff;
    background-color: #e7f1ff;
    color: #0056b3;
}

.variant-option .variant-name {
    font-weight: 500;
}

.variant-option .variant-price {
    font-weight: bold;
    color: #007bff;
}

.variant-option.selected .variant-price {
    color: #0056b3;
}

.modal-body .product-image-container img {
    max-height: 300px;
    object-fit: cover;
    width: 100%;
}

.quantity-selection .input-group button {
    width: 40px;
}

.price-display {
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

/* Responsive adjustments for modal */
@media (max-width: 768px) {
    .modal-body .row {
        flex-direction: column;
    }
    
    .modal-body .col-md-5,
    .modal-body .col-md-7 {
        flex: 0 0 auto;
        width: 100%;
    }
    
    .variant-option {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .variant-option .variant-price {
        align-self: flex-end;
    }
}
    </style>
</head>

<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-grow text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <!-- Navbar Start -->
    <?php include 'components/header.php'; ?>
    <!-- Navbar End -->

    <!-- Main Content Start -->
    <div class="main-content">


        <div class="container-fluid">
            <div class="row bg-white p-5 pt-5">
                <!-- Main Content Column -->
                <div class="col-lg-9">
                    <div class="row g-4">
                        <?php if (!empty($products)): ?>
                            <?php foreach($products as $index => $item): ?>
                            <?php 
                                // Handle both single image and multiple images (JSON)
                                $images = [];
                                $image_path = $item['image_path'];
                                
                                // Try to decode as JSON first
                                $decoded = json_decode($image_path, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $images = $decoded; // Multiple images stored as JSON array
                                } else {
                                    $images = [$image_path]; // Single image stored as string
                                }
                                
                                $main_image = $images[0]; // First image for display
                                
                                // Handle variant pricing and calculate price range for filtering
                                // Check inquiry flag (1 or 'active')
                                $is_inquire = isset($item['inquire']) && ($item['inquire'] === 1 || $item['inquire'] === '1' || strtolower((string)$item['inquire']) === 'active');

                                $display_price = number_format($item['price'] ?? 0, 2);
                                $min_price_for_filter = (float)($item['price'] ?? 0);
                                $max_price_for_filter = (float)($item['price'] ?? 0);
                                
                                if (!$is_inquire && !empty($item['variant_prices'])) {
                                    $variant_prices = json_decode($item['variant_prices'], true);
                                    if (is_array($variant_prices) && !empty($variant_prices)) {
                                        $prices = array_values($variant_prices);
                                        $min_price_for_filter = min($prices);
                                        $max_price_for_filter = max($prices);
                                        
                                        if ($min_price_for_filter == $max_price_for_filter) {
                                            $display_price = number_format($min_price_for_filter, 2);
                                        } else {
                                            $display_price = number_format($min_price_for_filter, 2) . ' - ' . number_format($max_price_for_filter, 2);
                                        }
                                    }
                                }

                                if ($is_inquire) {
                                    $display_price = 'For Inquiry';
                                }
                            ?>
                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100"
                                     data-min-price="<?= $min_price_for_filter ?>"
                                     data-max-price="<?= $max_price_for_filter ?>"
                                     data-product-url="product.php?id=<?= (int)$item['id'] ?>">
                                    <div class="product-image-container position-relative">
                                        <a href="product.php?id=<?= (int)$item['id'] ?>" class="d-block">
                                            <img src="<?php echo htmlspecialchars($main_image); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                 class="product-image"
                                                 onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                                        </a>
                                        
                                        <!-- Action Icons -->
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="product-<?= $item['id'] ?>" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <?php if (!$is_inquire): ?>
                                            <button class="action-btn cart-btn add-to-cart-btn" 
                                                    data-product-id="product-<?= $item['id'] ?>" 
                                                    data-product-name="<?= htmlspecialchars($item['name']) ?>"
                                                    data-product-price="<?= $item['price'] ?>"
                                                    data-product-image="<?= htmlspecialchars($main_image) ?>"
                                                    data-product-description="<?= htmlspecialchars($item['description'] ?? '') ?>"
                                                    data-variant-options="<?= htmlspecialchars($item['option_text'] ?? '') ?>"
                                                    data-variant-prices="<?= htmlspecialchars($item['variant_prices'] ?? '') ?>"
                                                    title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title"><a href="product.php?id=<?= (int)$item['id'] ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($item['name']); ?></a></h5>
                                            
                                            <!-- Category Badge -->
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
                                            
                                            <!-- Description Preview (use admin rich text; clamped via CSS) -->
                                            <?php
                                                $rawDesc = $item['description'] ?? '';
                                                $plainDesc = trim(strip_tags($rawDesc));
                                                if ($plainDesc !== ''):
                                                    // Allow safe formatting tags commonly produced by the admin's editor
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
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Sample Products for Demo -->
                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Headset" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-1" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-1" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">Gaming Headset Pro</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱2,999.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Mouse" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-2" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-2" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">RGB Gaming Mouse</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱1,599.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Keyboard" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-3" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-3" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">Mechanical Gaming Keyboard</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱3,299.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Chair" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-4" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-4" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">Ergonomic Gaming Chair</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱7,999.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Monitor" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-5" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-5" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">24" Gaming Monitor 144Hz</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱12,999.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4">
                                <div class="product-card h-100">
                                    <div class="product-image-container position-relative">
                                        <img src="IMG2/default-product.svg" alt="Gaming Controller" class="product-image">
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="sample-6" title="Add to Wishlist">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn cart-btn add-to-cart-btn" data-product-id="sample-6" title="Add to Cart">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <div class="product-content">
                                            <h5 class="product-title">Wireless Gaming Controller</h5>
                                            <div class="product-price">
                                                <span class="current-price">₱1,899.00</span>
                                            </div>
                                        </div>
                                        <div class="product-button-wrapper">
                                            <button class="btn btn-primary product-link-btn">View Details</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Pagination and Sort Controls -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <!-- Results Info -->
                            <div id="resultsInfo" class="text-muted small">
                                Loading products...
                            </div>
                        </div>
                        <div class="col-md-6">
                            <!-- Sort Options -->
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
                        <ul class="pagination justify-content-center">
                            <!-- Pagination items will be dynamically inserted here -->
                        </ul>
                    </nav>
                </div>

                <!-- Right Sidebar -->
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
                            <?php if (!empty($categories)): ?>
                                <?php foreach($categories as $category): ?>
                                <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="<?= htmlspecialchars($category) ?>">
                                    <?= htmlspecialchars($category) ?>
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="CCTV Cameras">
                                    CCTV Cameras
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                                <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="Access Door Locks">
                                    Access Door Locks
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                                <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="Fire Detection Alarm Systems">
                                    Fire Detection Alarm Systems
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Price Filter -->
                    <div class="mb-4">
                        <h4 class="mb-3">Filter by price</h4>
                        <div class="price-filter">
                            <input type="range" class="form-range mb-3" id="priceRange" min="<?= $min_price ?>" max="<?= $max_price ?>" value="<?= $max_price ?>">
                            <div class="d-flex justify-content-between align-items-center" >
                                <div class="input-group input-group-sm" style="width: 45%;" >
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- KYUSI MERCH END -->
    </div>
  <?php include 'components/chatbot.php'; ?>
    <!-- Footer Start -->
    <?php include 'components/footer.php'; ?>
    <!-- Footer End -->

    <!-- Include Modals -->
    <?php include 'components/feedback-modal.php'; ?>
   
    <!-- Variant Selection Modal -->
    <div class="modal fade" id="variantModal" tabindex="-1" aria-labelledby="variantModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="variantModalLabel">Select Product Options</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Product Image -->
                        <div class="col-md-5">
                            <div class="product-image-container mb-3">
                                <img id="modalProductImage" src="" alt="Product Image" class="img-fluid rounded">
                            </div>
                        </div>
                        
                        <!-- Product Info and Variants -->
                        <div class="col-md-7">
                            <h6 id="modalProductName" class="fw-bold mb-3"></h6>
                            <p id="modalProductDescription" class="text-muted small mb-3"></p>
                            
                            <!-- Variant Selection -->
                            <div class="variant-selection mb-4">
                                <label class="form-label fw-bold">Choose Option:</label>
                                <div id="variantOptions" class="variant-options">
                                    <!-- Variant options will be dynamically inserted here -->
                                </div>
                            </div>
                            
                            <!-- Price Display -->
                            <div class="price-display mb-4">
                                <span class="text-muted">Price: </span>
                                <span id="selectedPrice" class="fw-bold text-primary fs-5">₱0.00</span>
                            </div>
                            
                            <!-- Quantity Selection -->
                            <div class="quantity-selection mb-4">
                                <label class="form-label fw-bold">Quantity:</label>
                                <div class="input-group" style="width: 130px;">
                                    <button class="btn btn-outline-secondary" type="button" id="decreaseQty">-</button>
                                    <input type="number" class="form-control text-center" id="modalQuantity" value="1" min="1" max="99">
                                    <button class="btn btn-outline-secondary" type="button" id="increaseQty">+</button>
                                </div>
                            </div>
                            
                            <!-- Error Message -->
                            <div id="variantError" class="alert alert-warning d-none">
                                <i class="fas fa-exclamation-triangle"></i>
                                Please select a variant option.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="addToCartFromModal">
                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Back to Top -->
    <a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>

    <script>
        // Wishlist and Cart Functionality for MERCH page
        document.addEventListener('DOMContentLoaded', function() {
            // Pagination state
            const PAGE_SIZE = 9; // 3 rows * 3 columns
            let currentPage = 1;

            // Initialize wishlist from localStorage
            let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
            // Cache the initial DOM order as the canonical "Newest First"
            window.__originalProductOrder = Array.from(document.querySelectorAll('.col-xl-4'));
            // Initialize filter visibility for all items
            window.__originalProductOrder.forEach(c => { try { c.dataset.filterVisible = '1'; } catch(e){} });

            // Helpers for pagination and visibility
            const productsGrid = document.querySelector('.row.g-4');
            function getAllProductContainers(){
                return Array.from(productsGrid.querySelectorAll(':scope > .col-xl-4'));
            }
            function getFilteredContainers(){
                return getAllProductContainers().filter(c => (c.dataset.filterVisible ?? '1') !== '0');
            }
            function renderPagination(){
                const paginationNav = document.getElementById('paginationContainer');
                if (!paginationNav) return;
                const ul = paginationNav.querySelector('ul.pagination');
                if (!ul) return;
                const totalFiltered = getFilteredContainers().length;
                const totalPages = Math.ceil(totalFiltered / PAGE_SIZE) || 1;
                // Clamp current page
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                // Hide if only one page or zero items
                if (totalPages <= 1) {
                    paginationNav.style.display = 'none';
                    ul.innerHTML = '';
                    return;
                }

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

                // Prev
                ul.appendChild(makeLi('«', currentPage-1, currentPage===1, false, 'Previous'));
                // Page numbers (show all for simplicity)
                for (let p=1; p<=totalPages; p++){
                    ul.appendChild(makeLi(String(p), p, false, p===currentPage));
                }
                // Next
                ul.appendChild(makeLi('»', currentPage+1, currentPage===totalPages, false, 'Next'));
            }
            function applyPagination(resetToFirst=false){
                if (resetToFirst) currentPage = 1;
                const filtered = getFilteredContainers();
                const startIdx = (currentPage-1) * PAGE_SIZE;
                const endIdx = startIdx + PAGE_SIZE;
                // First hide all items that are filter-hidden; we'll manage display for filtered ones
                const all = getAllProductContainers();
                all.forEach(c => {
                    if ((c.dataset.filterVisible ?? '1') === '0') {
                        c.style.display = 'none';
                    }
                });
                // Show only current page items among filtered
                filtered.forEach((c, idx) => {
                    c.style.display = (idx >= startIdx && idx < endIdx) ? 'block' : 'none';
                });
                renderPagination();
                updateResultsInfo();
            }
            
            // Update wishlist button states on page load
            updateWishlistButtons();

            // Make entire product card clickable to open View Details
            // Ignores clicks on interactive elements like buttons and links
            document.querySelectorAll('.product-card.h-100').forEach(card => {
                // Derive URL from data attribute or existing image link
                const linkEl = card.querySelector('a[href^="product.php?id="]');
                const url = card.dataset.productUrl || (linkEl ? linkEl.getAttribute('href') : null);
                if (!url) return; // skip sample/demo cards without a URL

                // Visual cue
                card.style.cursor = 'pointer';
                card.setAttribute('role', 'link');
                card.setAttribute('tabindex', '0');

                const shouldIgnore = (evt) => !!evt.target.closest('a, button, .product-actions, .product-button-wrapper, input, select, textarea, label');

                card.addEventListener('click', (evt) => {
                    if (shouldIgnore(evt)) return;
                    window.location.href = url;
                });

                // Keyboard accessibility
                card.addEventListener('keydown', (evt) => {
                    if ((evt.key === 'Enter' || evt.key === ' ') && !shouldIgnore(evt)) {
                        evt.preventDefault();
                        window.location.href = url;
                    }
                });
            });
            
            // Wishlist functionality
            document.querySelectorAll('.wishlist-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.dataset.productId;
                    const productCard = this.closest('.product-card');
                    
                    if (this.classList.contains('active')) {
                        // Remove from wishlist
                        removeFromWishlist(productId);
                        this.classList.remove('active');
                        this.querySelector('i').classList.remove('fas');
                        this.querySelector('i').classList.add('far');
                        showToast('Removed from wishlist', 'info');
                    } else {
                        // Add to wishlist
                        const productData = getProductData(productCard);
                        addToWishlist(productId, productData);
                        this.classList.add('active', 'animate');
                        this.querySelector('i').classList.remove('far');
                        this.querySelector('i').classList.add('fas');
                        showToast('Added to wishlist', 'success');
                        
                        // Remove animation class after animation completes
                        setTimeout(() => {
                            this.classList.remove('animate');
                        }, 800);
                    }
                });
            });

            // Enhanced Cart functionality with variant support
            document.querySelectorAll('.cart-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const variantOptions = this.dataset.variantOptions;
                    const variantPrices = this.dataset.variantPrices;
                    
                    // Check if product has variants
                    if (variantOptions && variantOptions.trim() !== '') {
                        // Show variant selection modal
                        showVariantModal(this);
                    } else {
                        // Direct add to cart for products without variants
                        const productId = this.dataset.productId.replace('product-', '');
                        const productName = this.dataset.productName;
                        const productPrice = parseFloat(this.dataset.productPrice);
                        const productImage = this.dataset.productImage;
                        const productDescription = this.dataset.productDescription;
                        
                        const productData = {
                            id: productId,
                            name: productName,
                            price: productPrice,
                            image: productImage,
                            description: productDescription,
                            quantity: 1
                        };
                        
                        // Use cart.js functionality if available for database integration
                        if (window.cart && typeof window.cart.addToCart === 'function') {
                            window.cart.addToCart(productData, this);
                        } else {
                            // Fallback to direct add to cart
                            addToCartDirect(productData, this);
                        }
                    }
                });
            });

            // Variant Modal Functionality
            function showVariantModal(button) {
                const productId = button.dataset.productId.replace('product-', '');
                const productName = button.dataset.productName;
                const productPrice = parseFloat(button.dataset.productPrice);
                const productImage = button.dataset.productImage;
                const productDescription = button.dataset.productDescription;
                const variantOptions = button.dataset.variantOptions;
                const variantPrices = button.dataset.variantPrices;
                
                // Populate modal with product info
                document.getElementById('modalProductImage').src = productImage;
                document.getElementById('modalProductImage').alt = productName;
                document.getElementById('modalProductName').textContent = productName;
                document.getElementById('modalProductDescription').textContent = productDescription;
                
                // Parse variant options and prices
                const variants = variantOptions ? variantOptions.split(' | ').map(v => v.trim()).filter(v => v) : [];
                let prices = {};
                
                try {
                    if (variantPrices && variantPrices.trim() !== '' && variantPrices !== '{}') {
                        prices = JSON.parse(variantPrices);
                    }
                } catch (e) {
                    console.error('Error parsing variant prices:', e);
                }
                
                // Create variant options
                const variantContainer = document.getElementById('variantOptions');
                variantContainer.innerHTML = '';
                
                variants.forEach((variant, index) => {
                    const variantPrice = prices[variant] || productPrice;
                    const optionDiv = document.createElement('div');
                    optionDiv.className = 'variant-option';
                    optionDiv.dataset.variant = variant;
                    optionDiv.dataset.price = variantPrice;
                    
                    optionDiv.innerHTML = `
                        <span class="variant-name">${variant}</span>
                        <span class="variant-price">₱${variantPrice.toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                    `;
                    
                    optionDiv.addEventListener('click', function() {
                        // Remove selection from other options
                        document.querySelectorAll('.variant-option').forEach(opt => opt.classList.remove('selected'));
                        // Select this option
                        this.classList.add('selected');
                        // Update price display
                        document.getElementById('selectedPrice').textContent = `₱${variantPrice.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                        // Hide error message
                        document.getElementById('variantError').classList.add('d-none');
                    });
                    
                    variantContainer.appendChild(optionDiv);
                });
                
                // Set default price (first variant or base price)
                const defaultPrice = variants.length > 0 ? (prices[variants[0]] || productPrice) : productPrice;
                document.getElementById('selectedPrice').textContent = `₱${defaultPrice.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                
                // Auto-select first variant if only one option
                if (variants.length === 1) {
                    variantContainer.firstElementChild.classList.add('selected');
                }
                
                // Reset quantity
                document.getElementById('modalQuantity').value = 1;
                
                // Store product data on modal
                const modal = document.getElementById('variantModal');
                modal.dataset.productId = productId;
                modal.dataset.originalButton = button.dataset.productId;
                
                // Show modal
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
            }
            
            // Quantity controls in modal
            document.getElementById('decreaseQty').addEventListener('click', function() {
                const qtyInput = document.getElementById('modalQuantity');
                const currentQty = parseInt(qtyInput.value);
                if (currentQty > 1) {
                    qtyInput.value = currentQty - 1;
                }
            });
            
            document.getElementById('increaseQty').addEventListener('click', function() {
                const qtyInput = document.getElementById('modalQuantity');
                const currentQty = parseInt(qtyInput.value);
                if (currentQty < 99) {
                    qtyInput.value = currentQty + 1;
                }
            });
            
            // Add to cart from modal
            document.getElementById('addToCartFromModal').addEventListener('click', function() {
                const selectedVariant = document.querySelector('.variant-option.selected');
                
                if (!selectedVariant) {
                    // Show error message
                    document.getElementById('variantError').classList.remove('d-none');
                    return;
                }
                
                const modal = document.getElementById('variantModal');
                const productId = modal.dataset.productId;
                const quantity = parseInt(document.getElementById('modalQuantity').value);
                const variant = selectedVariant.dataset.variant;
                const price = parseFloat(selectedVariant.dataset.price);
                const productName = document.getElementById('modalProductName').textContent;
                const productImage = document.getElementById('modalProductImage').src;
                
                const productData = {
                    id: productId,
                    name: productName,
                    price: price,
                    image: productImage,
                    quantity: quantity,
                    variant: variant
                };
                
                // Find original button
                const originalButton = document.querySelector(`[data-product-id="${modal.dataset.originalButton}"]`);
                
                // Add to cart
                if (window.cart && typeof window.cart.addToCart === 'function') {
                    window.cart.addToCart(productData, originalButton);
                } else {
                    addToCartDirect(productData, originalButton);
                }
                
                // Close modal
                const bsModal = bootstrap.Modal.getInstance(modal);
                bsModal.hide();
            });
            
            // Fallback add to cart function
            async function addToCartDirect(productData, button) {
                try {
                    if (button) {
                        button.classList.add('loading');
                        const icon = button.querySelector('i');
                        if (icon) {
                            icon.classList.add('fa-spinner', 'fa-spin');
                            icon.classList.remove('fa-shopping-cart');
                        }
                    }
                    
                    const formData = new FormData();
                    formData.append('action', 'add_to_cart');
                    formData.append('product_id', productData.id);
                    formData.append('quantity', productData.quantity);
                    if (productData.variant) {
                        formData.append('variant', productData.variant);
                    }
                    
                    const response = await fetch('ajax/cart_operations.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showToast(data.message || 'Added to cart successfully!', 'success');
                        // Ensure header cart UI reflects the change
                        if (window.cart) {
                            await window.cart.loadCartFromServer();
                            window.cart.updateCartUI();
                        }
                    } else {
                        throw new Error(data.error || 'Failed to add product to cart');
                    }
                    
                } catch (error) {
                    console.error('Error adding to cart:', error);
                    showToast('Failed to add product to cart', 'error');
                } finally {
                    if (button) {
                        button.classList.remove('loading');
                        const icon = button.querySelector('i');
                        if (icon) {
                            icon.classList.remove('fa-spinner', 'fa-spin');
                            icon.classList.add('fa-shopping-cart');
                        }
                    }
                }
            }

            function getProductData(productCard) {
                return {
                    id: productCard.querySelector('.wishlist-btn').dataset.productId,
                    name: productCard.querySelector('.product-title').textContent.trim(),
                    price: extractPrice(productCard.querySelector('.current-price').textContent),
                    image: productCard.querySelector('.product-image').src
                };
            }

            function extractPrice(priceText) {
                return parseInt(priceText.replace(/[^\d]/g, '')) || 0;
            }

            function addToWishlist(productId, productData) {
                if (!wishlist.find(item => item.id === productId)) {
                    wishlist.push(productData);
                    localStorage.setItem('wishlist', JSON.stringify(wishlist));
                }
            }

            function removeFromWishlist(productId) {
                wishlist = wishlist.filter(item => item.id !== productId);
                localStorage.setItem('wishlist', JSON.stringify(wishlist));
            }

            function updateWishlistButtons() {
                document.querySelectorAll('.wishlist-btn').forEach(button => {
                    const productId = button.dataset.productId;
                    if (wishlist.find(item => item.id === productId)) {
                        button.classList.add('active');
                        button.querySelector('i').classList.remove('far');
                        button.querySelector('i').classList.add('fas');
                    }
                });
            }

            function showToast(message, type = 'info') {
                const toast = document.createElement('div');
                toast.className = `alert alert-${type} position-fixed`;
                toast.style.cssText = `
                    top: 20px; 
                    right: 20px; 
                    z-index: 9999; 
                    min-width: 300px;
                    opacity: 0;
                    transition: all 0.3s ease;
                `;
                toast.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'info' ? 'info-circle' : 'exclamation-circle'}"></i> 
                    ${message}
                    <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
                `;
                
                document.body.appendChild(toast);
                
                setTimeout(() => toast.style.opacity = '1', 100);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => {
                        if (toast.parentElement) {
                            toast.remove();
                        }
                    }, 300);
                }, 3000);
            }

            // Enhanced search functionality
            const searchInput = document.querySelector('input[placeholder="Search products..."]');
            const searchBtn = document.querySelector('.btn-danger');
            
            function performSearch() {
                const searchTerm = searchInput.value.toLowerCase().trim();
                const productCards = document.querySelectorAll('.product-card');
                let visibleCount = 0;
                productCards.forEach(card => {
                    const productTitle = card.querySelector('.product-title').textContent.toLowerCase();
                    const productCategory = card.querySelector('.badge') ? card.querySelector('.badge').textContent.toLowerCase() : '';
                    const descNode = card.querySelector('.product-description');
                    const productDescription = descNode ? descNode.textContent.toLowerCase() : '';
                    const productContainer = card.closest('.col-xl-4');
                    const matches = (searchTerm === '' || productTitle.includes(searchTerm) || productCategory.includes(searchTerm) || productDescription.includes(searchTerm));
                    productContainer.dataset.filterVisible = matches ? '1' : '0';
                    if (matches) visibleCount++;
                });
                updateNoResultsMessage(visibleCount, 'search');
                applyPagination(true);
            }

            // Category filtering functionality
            document.querySelectorAll('.category-filter').forEach(categoryLink => {
                categoryLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Remove active class from all category links
                    document.querySelectorAll('.category-filter').forEach(link => {
                        link.classList.remove('active');
                    });
                    
                    // Add active class to clicked category
                    this.classList.add('active');
                    
                    const selectedCategory = this.getAttribute('data-category');
                    const productCards = document.querySelectorAll('.product-card');
                    let visibleCount = 0;
                    
                    productCards.forEach(card => {
                        const productContainer = card.closest('.col-xl-4');
                        const categoryBadge = card.querySelector('.badge');
                        const productCategory = categoryBadge ? categoryBadge.textContent.trim() : '';
                        
                        const show = (selectedCategory === 'all' || productCategory === selectedCategory);
                        productContainer.dataset.filterVisible = show ? '1' : '0';
                        if (show) visibleCount++;
                    });
                    
                    // Clear search when filtering by category
                    searchInput.value = '';
                    
                    // Show coming soon message for categories with no products
                    showCategoryMessage(visibleCount, selectedCategory);
                    
                    applyPagination(true);
                });
            });

            searchBtn.addEventListener('click', performSearch);
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performSearch();
                }
            });

            // Real-time search as user types
            searchInput.addEventListener('input', function() {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(performSearch, 300);
            });

            // Enhanced price filter functionality
            const priceRange = document.getElementById('priceRange');
            const minPriceInput = document.getElementById('minPriceInput');
            const maxPriceInput = document.getElementById('maxPriceInput');
            const filterBtn = document.getElementById('priceFilterBtn');

            function filterByPrice() {
                const minPrice = parseInt(minPriceInput.value) || 0;
                const maxPrice = parseInt(maxPriceInput.value) || 999999;
                const productCards = document.querySelectorAll('.product-card');
                let visibleCount = 0;
                productCards.forEach(card => {
                    const productContainer = card.closest('.col-xl-4');
                    const productMinPrice = parseFloat(card.getAttribute('data-min-price')) || 0;
                    const productMaxPrice = parseFloat(card.getAttribute('data-max-price')) || 0;
                    const hasOverlap = (productMinPrice <= maxPrice && productMaxPrice >= minPrice);
                    productContainer.dataset.filterVisible = hasOverlap ? '1' : '0';
                    if (hasOverlap) visibleCount++;
                });
                updateNoResultsMessage(visibleCount, 'price');
                applyPagination(true);
            }

            filterBtn.addEventListener('click', filterByPrice);
            
            // Update price inputs when range slider changes
            if (priceRange) {
                priceRange.addEventListener('input', function() {
                    maxPriceInput.value = this.value;
                });
                
                // Allow manual input updates
                minPriceInput.addEventListener('input', function() {
                    if (parseInt(this.value) > parseInt(maxPriceInput.value)) {
                        this.value = maxPriceInput.value;
                    }
                });
                
                maxPriceInput.addEventListener('input', function() {
                    if (parseInt(this.value) < parseInt(minPriceInput.value)) {
                        this.value = minPriceInput.value;
                    }
                    priceRange.value = this.value;
                });
            }

            // Enhanced sorting functionality
            const sortSelect = document.getElementById('sortSelect');
            
            function sortProducts() {
                const sortValue = sortSelect.value;
                const [sortBy, sortOrder] = sortValue.split(':');
                const productContainers = Array.from(document.querySelectorAll('.col-xl-4'));
                const productsGrid = document.querySelector('.row.g-4');
                
                // Special handling for created_at: the initial DOM order is Newest First (from SQL)
                // So Oldest First is simply the reverse of the current DOM order
                if (sortBy === 'created_at') {
                    const base = (window.__originalProductOrder && window.__originalProductOrder.length)
                        ? window.__originalProductOrder
                        : productContainers;
                    const ordered = sortOrder === 'ASC' ? base.slice().reverse() : base.slice();
                    productsGrid.innerHTML = '';
                    ordered.forEach(container => productsGrid.appendChild(container));
                    applyPagination(false);
                    return;
                }
                
                // Sort the product containers
                productContainers.sort((a, b) => {
                    const cardA = a.querySelector('.product-card');
                    const cardB = b.querySelector('.product-card');
                    
                    let valueA, valueB;
                    
                    switch(sortBy) {
                        case 'name':
                            valueA = cardA.querySelector('.product-title').textContent.trim().toLowerCase();
                            valueB = cardB.querySelector('.product-title').textContent.trim().toLowerCase();
                            break;
                            
                        case 'price':
                            // Use the minimum price for sorting (from data attributes)
                            valueA = parseFloat(cardA.getAttribute('data-min-price')) || 0;
                            valueB = parseFloat(cardB.getAttribute('data-min-price')) || 0;
                            break;
                            
                        default:
                            return 0;
                    }
                    
                    if (sortOrder === 'ASC') {
                        if (sortBy === 'name') {
                            return valueA.localeCompare(valueB);
                        }
                        return valueA - valueB;
                    } else {
                        if (sortBy === 'name') {
                            return valueB.localeCompare(valueA);
                        }
                        return valueB - valueA;
                    }
                });
                
                // Clear the grid and re-append sorted products
                productsGrid.innerHTML = '';
                productContainers.forEach(container => {
                    productsGrid.appendChild(container);
                });
                
                applyPagination(false);
            }
            
            // Add event listener for sort dropdown
            sortSelect.addEventListener('change', sortProducts);
            
            // Function to update results info
            function updateResultsInfo() {
                const all = getAllProductContainers();
                const filtered = getFilteredContainers();
                const total = all.length;
                const totalFiltered = filtered.length;
                const start = totalFiltered ? ((currentPage - 1) * PAGE_SIZE + 1) : 0;
                const end = Math.min(currentPage * PAGE_SIZE, totalFiltered);
                const resultsInfo = document.getElementById('resultsInfo');
                if (resultsInfo) {
                    if (totalFiltered <= PAGE_SIZE) {
                        // Single page or no pagination needed
                        if (totalFiltered === total) {
                            resultsInfo.textContent = `Showing ${total} products`;
                        } else {
                            resultsInfo.textContent = `Showing ${totalFiltered} of ${total} products`;
                        }
                    } else {
                        resultsInfo.textContent = `Showing ${start}-${end} of ${totalFiltered} products`;
                    }
                }
            }
            
            // Initialize results info and pagination on page load
            applyPagination(true);

            // If navigated with a category in URL (e.g., SHOP.php?category=Biometrics+Access+Control or #Biometrics%20Access%20Control), auto-select it
            (function applyCategoryFromURL() {
                const params = new URLSearchParams(window.location.search);
                const fromQuery = params.get('category');
                const fromHash = decodeURIComponent((window.location.hash || '').replace(/^#/, ''));
                const targetCategory = (fromQuery && fromQuery.trim()) ? fromQuery.trim() : (fromHash && fromHash.trim()) ? fromHash.trim() : '';
                if (!targetCategory) return;

                // Find the matching link by data-category text
                const links = Array.from(document.querySelectorAll('.category-filter'));
                const match = links.find(l => (l.getAttribute('data-category') || '').trim().toLowerCase() === targetCategory.toLowerCase());
                if (match) {
                    // Simulate a click to reuse existing logic
                    match.click();
                    // Optionally, scroll into view on small screens
                    setTimeout(() => { try { match.scrollIntoView({block:'center', behavior:'smooth'}); } catch(e){} }, 200);
                }
            })();

            // Clear filters function
            function clearAllFilters() {
                // Reset search
                searchInput.value = '';
                
                // Reset category
                document.querySelectorAll('.category-filter').forEach(link => {
                    link.classList.remove('active');
                });
                document.querySelector('.category-filter[data-category="all"]').classList.add('active');
                
                // Reset price filter
                minPriceInput.value = <?= $min_price ?>;
                maxPriceInput.value = <?= $max_price ?>;
                priceRange.value = <?= $max_price ?>;
                
                // Reset sort order
                sortSelect.value = 'created_at:DESC';
                
                // Mark all products as filter-visible
                document.querySelectorAll('.product-card').forEach(card => {
                    card.closest('.col-xl-4').dataset.filterVisible = '1';
                });
                
                // Re-sort products to default order
                sortProducts();
                
                // Hide no results and category messages
                const noResultsMsg = document.getElementById('noResultsMessage');
                if (noResultsMsg) {
                    noResultsMsg.remove();
                }
                
                const categoryMsg = document.getElementById('categoryMessage');
                if (categoryMsg) {
                    categoryMsg.remove();
                }
                
                showToast('All filters cleared', 'success');
                applyPagination(true);
            }

            // Add clear filters button
            const clearFiltersBtn = document.createElement('button');
            clearFiltersBtn.className = 'btn btn-outline-secondary w-100 mt-2';
            clearFiltersBtn.innerHTML = '<i class="fas fa-times"></i> Clear All Filters';
            clearFiltersBtn.addEventListener('click', clearAllFilters);
            filterBtn.parentElement.appendChild(clearFiltersBtn);

            // Function to show category-specific messages
            function showCategoryMessage(visibleCount, selectedCategory) {
                const existingMsg = document.getElementById('categoryMessage');
                if (existingMsg) {
                    existingMsg.remove();
                }
                
                if (visibleCount === 0 && selectedCategory !== 'all') {
                    const categoryMessageDiv = document.createElement('div');
                    categoryMessageDiv.id = 'categoryMessage';
                    categoryMessageDiv.className = 'col-12 text-center py-5';
                    categoryMessageDiv.innerHTML = `
                        <div class="card border-0 bg-light">
                            <div class="card-body py-5">
                                <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                                <h4 class="text-dark mb-3">${selectedCategory}</h4>
                                <h5 class="text-muted mb-3">Coming Soon!</h5>
                                <p class="text-muted mb-4">We're working hard to bring you amazing products in this category. Stay tuned for updates!</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <button class="btn btn-primary" onclick="clearAllFilters()">
                                        <i class="fas fa-arrow-left"></i> View All Products
                                    </button>
                                    <button class="btn btn-outline-secondary" onclick="window.location.href='contact-us.php'">
                                        <i class="fas fa-envelope"></i> Request Product
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    const productsRow = document.querySelector('.row.g-4');
                    productsRow.appendChild(categoryMessageDiv);
                } else if (visibleCount === 0) {
                    // For search with no results
                    updateNoResultsMessage(visibleCount, 'search');
                }
            }

            // Function to show/hide no results message (for search only)
            function updateNoResultsMessage(visibleCount, filterType) {
                const existingMsg = document.getElementById('noResultsMessage');
                if (existingMsg) {
                    existingMsg.remove();
                }
                
                const existingCategoryMsg = document.getElementById('categoryMessage');
                if (existingCategoryMsg) {
                    existingCategoryMsg.remove();
                }
                
                if (visibleCount === 0 && filterType === 'search') {
                    const noResultsDiv = document.createElement('div');
                    noResultsDiv.id = 'noResultsMessage';
                    noResultsDiv.className = 'col-12 text-center py-5';
                    noResultsDiv.innerHTML = `
                        <div class="card">
                            <div class="card-body">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Products Found</h5>
                                <p class="text-muted mb-3">No products match your current search criteria.</p>
                                <button class="btn btn-primary" onclick="clearAllFilters()">
                                    <i class="fas fa-refresh"></i> Clear Search
                                </button>
                            </div>
                        </div>
                    `;
                    
                    const productsRow = document.querySelector('.row.g-4');
                    productsRow.appendChild(noResultsDiv);
                } else if (visibleCount === 0 && filterType === 'price') {
                    const noResultsDiv = document.createElement('div');
                    noResultsDiv.id = 'noResultsMessage';
                    noResultsDiv.className = 'col-12 text-center py-5';
                    noResultsDiv.innerHTML = `
                        <div class="card">
                            <div class="card-body">
                                <i class="fas fa-money-bill-alt fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Products in Price Range</h5>
                                <p class="text-muted mb-3">No products match your current price criteria. Try adjusting the price range.</p>
                                <button class="btn btn-primary" onclick="clearAllFilters()">
                                    <i class="fas fa-refresh"></i> Reset Price Filter
                                </button>
                            </div>
                        </div>
                    `;
                    
                    const productsRow = document.querySelector('.row.g-4');
                    productsRow.appendChild(noResultsDiv);
                }
            }

            // Make clearAllFilters globally accessible
            window.clearAllFilters = clearAllFilters;

            // Real-time product updates
            let lastUpdateTimestamp = new Date().toISOString().slice(0, 19).replace('T', ' ');
            let updateInterval;
            let isUpdating = false;

            // Function to check for new products
            async function checkForNewProducts() {
                if (isUpdating) return;
                
                try {
                    isUpdating = true;
                    const response = await fetch(`ajax/get_products.php?last_update=${encodeURIComponent(lastUpdateTimestamp)}`);
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const data = await response.json();
                    
                    if (data.success && data.new_products_count > 0) {
                        // Update timestamp
                        lastUpdateTimestamp = data.timestamp;
                        
                        // Add new products to the grid
                        addNewProductsToGrid(data.products);
                        
                        // Update categories if needed
                        updateCategories(data.categories);
                        
                        // Update price range if needed
                        updatePriceRange(data.price_range);
                        
                        // Show notification for new products
                        showToast(`${data.new_products_count} new product${data.new_products_count > 1 ? 's' : ''} added!`, 'success');
                    }
                    
                } catch (error) {
                    console.error('Error checking for new products:', error);
                } finally {
                    isUpdating = false;
                }
            }

            // Function to add new products to the grid
            function addNewProductsToGrid(newProducts) {
                const productsGrid = document.querySelector('.row.g-4');
                const noResultsMsg = document.getElementById('noResultsMessage');
                const categoryMsg = document.getElementById('categoryMessage');
                
                // Remove no results or category messages if they exist
                if (noResultsMsg) noResultsMsg.remove();
                if (categoryMsg) categoryMsg.remove();
                
                newProducts.forEach(product => {
                    // Check if product already exists
                    const existingProduct = document.querySelector(`[data-product-id="product-${product.id}"]`);
                    if (existingProduct) return;
                    
                    // Handle images
                    let images = [];
                    try {
                        const decoded = JSON.parse(product.image_path);
                        images = Array.isArray(decoded) ? decoded : [product.image_path];
                    } catch {
                        images = [product.image_path];
                    }
                    const mainImage = images[0];
                    
                    // Handle pricing and inquiry flag
                    const isInquire = (product.inquire === 1 || product.inquire === '1' || String(product.inquire).toLowerCase() === 'active');
                    let displayPrice = parseFloat(product.price || 0).toFixed(2);
                    let minPriceForFilter = parseFloat(product.price || 0) || 0;
                    let maxPriceForFilter = parseFloat(product.price || 0) || 0;
                    if (!isInquire && product.variant_prices) {
                        try {
                            const variantPricesObj = JSON.parse(product.variant_prices);
                            const prices = Array.isArray(variantPricesObj) ? variantPricesObj : Object.values(variantPricesObj || {});
                            if (prices.length > 0) {
                                const minPrice = Math.min(...prices.map(p => parseFloat(p) || 0));
                                const maxPrice = Math.max(...prices.map(p => parseFloat(p) || 0));
                                minPriceForFilter = minPrice;
                                maxPriceForFilter = maxPrice;
                                displayPrice = minPrice === maxPrice ? 
                                    parseFloat(minPrice).toFixed(2) : 
                                    `${parseFloat(minPrice).toFixed(2)} - ${parseFloat(maxPrice).toFixed(2)}`;
                            }
                        } catch (e) {
                            // Use default price if variant parsing fails
                        }
                    }
                    if (isInquire) {
                        displayPrice = 'For Inquiry';
                        minPriceForFilter = 0;
                        maxPriceForFilter = 0;
                    }
                    
                    // Create product card HTML
                    const productHTML = `
                        <div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 mb-4 new-product" style="opacity: 0; transform: translateY(20px);">
                            <div class="product-card h-100" data-min-price="${minPriceForFilter}" data-max-price="${maxPriceForFilter}">
                                <div class="product-image-container position-relative">
                                    <img src="${htmlEscape(mainImage)}" 
                                         alt="${htmlEscape(product.name)}" 
                                         class="product-image"
                                         onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                                    
                                    <!-- Action Icons -->
                                    <div class="product-actions">
                                        <button class="action-btn wishlist-btn" data-product-id="product-${product.id}" title="Add to Wishlist">
                                            <i class="far fa-heart"></i>
                                        </button>
                                        ${!isInquire ? `
                                        <button class=\"action-btn cart-btn add-to-cart-btn\" data-product-id=\"product-${product.id}\" title=\"Add to Cart\">
                                            <i class=\"fas fa-shopping-cart\"></i>
                                        </button>
                                        ` : ''}
                                    </div>
                                </div>
                                
                                <div class="product-info">
                                    <div class="product-content">
                                        <h5 class="product-title">${htmlEscape(product.name)}</h5>
                                        
                                        ${product.category ? `
                                        <div class="mb-2">
                                            <span class="badge bg-secondary">${htmlEscape(product.category)}</span>
                                        </div>
                                        ` : ''}
                                        
                                        <div class="product-price">
                                            ${isInquire ? `
                                                <span class=\"current-price\">For Inquiry</span>
                                            ` : `
                                                <span class=\"current-price\">₱${displayPrice}</span>
                                            `}
                                        </div>
                                        
                                        ${product.description ? `
                                        <p class="text-muted small mb-3">
                                            ${htmlEscape(product.description.replace(/<[^>]*>/g, '').substring(0, 80))}${product.description.length > 80 ? '...' : ''}
                                        </p>
                                        ` : ''}
                                    </div>
                                    
                                    <div class="product-button-wrapper">
                                        ${isInquire ? `
                                            <a class=\"btn btn-primary product-link-btn\" href=\"https://web.facebook.com/webtekincadvancetechnologyandsolution?is-descendent-of-single-product-block=false&_rdc=1&_rdr#\" target=\"_blank\" rel=\"noopener noreferrer\">
                                                Inquire Now
                                            </a>
                                        ` : `
                                            <button class=\"btn btn-primary product-link-btn\" data-product-id=\"${product.id}\">View Details</button>
                                        `}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Insert the new product at the beginning
                    productsGrid.insertAdjacentHTML('afterbegin', productHTML);
                    
                    // Get the newly added element and animate it
                    const newProductEl = productsGrid.querySelector('.new-product');
                    if (newProductEl) {
                        // Remove the temporary class
                        newProductEl.classList.remove('new-product');
                        
                        // Animate the entrance
                        setTimeout(() => {
                            newProductEl.style.transition = 'all 0.5s ease';
                            newProductEl.style.opacity = '1';
                            newProductEl.style.transform = 'translateY(0)';
                        }, 100);
                        
                        // Add event listeners for the new product
                        addProductEventListeners(newProductEl);
                        // Update the original order cache: prepend newest
                        try {
                            if (Array.isArray(window.__originalProductOrder)) {
                                window.__originalProductOrder = [newProductEl, ...window.__originalProductOrder];
                            } else {
                                window.__originalProductOrder = Array.from(document.querySelectorAll('.col-xl-4'));
                            }
                        } catch(e) { /* noop */ }
                        // Ensure new items are considered filter-visible by default and reapply pagination
                        try { newProductEl.dataset.filterVisible = '1'; } catch(e){}
                    }
                });
                // Re-apply pagination after dynamic updates
                applyPagination(false);
            }

            // Function to add event listeners to new products
            function addProductEventListeners(productElement) {
                // Wishlist functionality
                const wishlistBtn = productElement.querySelector('.wishlist-btn');
                if (wishlistBtn) {
                    wishlistBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const productId = this.dataset.productId;
                        const productCard = this.closest('.product-card');
                        
                        if (this.classList.contains('active')) {
                            removeFromWishlist(productId);
                            this.classList.remove('active');
                            this.querySelector('i').classList.remove('fas');
                            this.querySelector('i').classList.add('far');
                            showToast('Removed from wishlist', 'info');
                        } else {
                            const productData = getProductData(productCard);
                            addToWishlist(productId, productData);
                            this.classList.add('active', 'animate');
                            this.querySelector('i').classList.remove('far');
                            this.querySelector('i').classList.add('fas');
                            showToast('Added to wishlist', 'success');
                            
                            setTimeout(() => {
                                this.classList.remove('animate');
                            }, 800);
                        }
                    });
                }
                
                // Cart functionality
                const cartBtn = productElement.querySelector('.cart-btn');
                if (cartBtn) {
                    cartBtn.addEventListener('click', function() {
                        this.classList.add('loading');
                        this.querySelector('i').classList.add('fa-spinner', 'fa-spin');
                        this.querySelector('i').classList.remove('fa-shopping-cart');
                        
                        setTimeout(() => {
                            this.classList.remove('loading');
                            this.querySelector('i').classList.remove('fa-spinner', 'fa-spin');
                            this.querySelector('i').classList.add('fa-shopping-cart');
                        }, 1000);
                    });
                }
            }

            // Function to update categories
            function updateCategories(newCategories) {
                const categoriesList = document.querySelector('.list-group');
                const existingCategories = Array.from(categoriesList.querySelectorAll('.category-filter:not([data-category="all"])')).map(el => el.getAttribute('data-category'));
                
                newCategories.forEach(category => {
                    if (!existingCategories.includes(category)) {
                        const categoryHTML = `
                            <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center category-filter" data-category="${htmlEscape(category)}">
                                ${htmlEscape(category)}
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        `;
                        categoriesList.insertAdjacentHTML('beforeend', categoryHTML);
                        
                        // Add event listener to new category
                        const newCategoryEl = categoriesList.lastElementChild;
                        newCategoryEl.addEventListener('click', function(e) {
                            e.preventDefault();
                            
                            document.querySelectorAll('.category-filter').forEach(link => {
                                link.classList.remove('active');
                            });
                            
                            this.classList.add('active');
                            
                            const selectedCategory = this.getAttribute('data-category');
                            const productCards = document.querySelectorAll('.product-card');
                            let visibleCount = 0;
                            
                            productCards.forEach(card => {
                                const productContainer = card.closest('.col-xl-4');
                                const categoryBadge = card.querySelector('.badge');
                                const productCategory = categoryBadge ? categoryBadge.textContent.trim() : '';
                                
                                if (selectedCategory === 'all' || productCategory === selectedCategory) {
                                    productContainer.style.display = 'block';
                                    visibleCount++;
                                } else {
                                    productContainer.style.display = 'none';
                                }
                            });
                            
                            searchInput.value = '';
                            showCategoryMessage(visibleCount, selectedCategory);
                        });
                    }
                });
            }

            // Function to update price range
            function updatePriceRange(priceRange) {
                const currentMin = parseInt(minPriceInput.value);
                const currentMax = parseInt(maxPriceInput.value);
                
                // Update only if new range is different
                if (priceRange.min !== currentMin || priceRange.max !== currentMax) {
                    minPriceInput.setAttribute('min', priceRange.min);
                    maxPriceInput.setAttribute('max', priceRange.max);
                    priceRange.setAttribute('min', priceRange.min);
                    priceRange.setAttribute('max', priceRange.max);
                    
                    // Update values if they're at defaults
                    if (currentMin === 0) minPriceInput.value = priceRange.min;
                    if (currentMax === 0 || currentMax === 25077) {
                        maxPriceInput.value = priceRange.max;
                        priceRange.value = priceRange.max;
                    }
                }
            }

            // Utility function to escape HTML
            function htmlEscape(str) {
                return str
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Start real-time updates
            function startRealTimeUpdates() {
                // Check immediately
                checkForNewProducts();
                
                // Then check every 30 seconds
                updateInterval = setInterval(checkForNewProducts, 30000);
                
                console.log('Real-time product updates started');
            }

            // Stop real-time updates
            function stopRealTimeUpdates() {
                if (updateInterval) {
                    clearInterval(updateInterval);
                    updateInterval = null;
                    console.log('Real-time product updates stopped');
                }
            }

            // Start updates when page loads
            startRealTimeUpdates();

            // Stop updates when page is about to unload
            window.addEventListener('beforeunload', stopRealTimeUpdates);

            // Pause updates when page is not visible (optional performance optimization)
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    stopRealTimeUpdates();
                } else {
                    startRealTimeUpdates();
                }
            });
        });
    </script>
</body>
</html>