<?php
include('check_auth.php');
include('config/dbcon.php');

// Authentication check
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header('Location: login.php');
    exit();
}

// Get admin info
$admin_id = $_SESSION['admin_user']['id'];
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin_info = mysqli_fetch_assoc($result);

// Fetch products from database
$product_query = "SELECT * FROM products ORDER BY created_at DESC";
$product_result = mysqli_query($con, $product_query);
$products = mysqli_fetch_all($product_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="../IMG2/logo/logo.png" rel="icon">
  <title>WEBTEK ADMIN</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=image_arrow_up" />
  <!-- Quill Rich Text Editor -->
  <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
  <link href="../IMG2/K.png" rel="icon">
  <!-- Cache buster -->
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
  <meta http-equiv="Pragma" content="no-cache" />
  <meta http-equiv="Expires" content="0" />
  <style>
        /* Responsive PRODUCTS heading */
        .products-title {
            color: #000;
            border: 2px solid #000;
            border-radius: 20px;
            display: inline-block; /* shrink to text width */
            padding: 0.5rem 1.25rem;
            line-height: 1.1;
            /* Scale smoothly from mobile to desktop */
            font-size: clamp(1.5rem, 4vw + 0.5rem, 4.375rem); /* up to ~70px */
            max-width: 100%;
            white-space: nowrap; /* keep on one line; remove if wrapping desired */
        }

        @media (max-width: 576px) {
            .products-title {
                border-radius: 12px;
                padding: 0.4rem 0.9rem;
            }
        }
        /* Layout: remove page scroll and enable scroll inside products grid */
        html, body {
            height: 100%;
            overflow: hidden; /* Hide outer/page scrolling */
        }

            #wrapper {
                height: 100vh; /* Ensure full viewport height for flex chain */
            }

        #content-wrapper {
            height: 100%;
            display: flex;
            flex-direction: column; /* Header + main content */
            min-height: 0; /* Allow children to shrink */
        }

        .main-content-container {
            flex: 1; /* Take remaining height under header */
            display: flex;
            flex-direction: column;
            min-height: 0; /* Required for nested flex scroll areas */
        }

        .main-content-container > .container-fluid {
            flex: 1; /* Let inner container fill height */
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .products-scroll {
            flex: 1; /* Fill remaining height below title/actions */
            overflow-y: auto; /* Scroll only inside products list */
            overflow-x: hidden;
            min-height: 0;
        }
    /* Reset font settings */
    #accordionSidebar * {
      font-family: inherit !important;
    }

    /* Hamburger menu color */
    .fa-bars {
      color: white !important;
    }

    /* Super specific font weight overrides */
    body #wrapper #accordionSidebar.sidebar-light .nav-item span {
      font-weight: 900 !important;
    }

    body #wrapper #accordionSidebar.sidebar-light .sidebar-brand .sidebar-brand-text {
      font-weight: 900 !important;
    }

    .sidebar-light .nav-item .nav-link span {
      font-weight: 900 !important;
    }

    /* Override any potential external CSS */
    .sidebar-light .nav-item span,
    .sidebar-light .nav-link span,
    .sidebar span,
    .nav-item span,
    .nav-link span {
      font-weight: 900 !important;
      font-family: inherit !important;
    }

    /* Active menu item color */
    .nav-item.active span {
      color: #FF0000 !important;
    }

    /* Card styles */
    .card {
      background-color: white !important;
      color: black !important;
    }
    .card a {
      color: black;
    }
    .card a:hover {
      color: #7F7F7F;
    }

    .delete-overlay {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 30px;
        height: 30px;
        background-color: #d33;
        color: white;
        border-radius: 50%;
        display: none;
        justify-content: center;
        align-items: center;
        cursor: pointer;
        font-weight: bold;
        z-index: 100;
    }

    /* Placeholder text styling for form inputs */
    #postTitle::placeholder,
    #merchPrice::placeholder,
    #merchOption::placeholder,
    #capsuleText::placeholder {
      color: #888 !important;
      opacity: 1; /* Ensures visibility */
    }

    /* Image preview styles */
    .image-preview-item {
        position: relative;
        display: inline-block;
    }

    .image-preview-item img {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid white;
    }

    .image-remove-btn {
        position: absolute;
        top: -8px;
        right: -8px;
        width: 24px;
        height: 24px;
        background-color: #d33;
        color: white;
        border: none;
        border-radius: 50%;
        font-size: 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10;
    }

    /* Variant item styles */
    .variant-item {
        background-color: #1a1a1a;
        border: 1px solid #444;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        position: relative;
    }

    .variant-remove-btn {
        position: absolute;
        top: 5px;
        right: 5px;
        background: rgba(220, 53, 69, 0.1);
        border: 1px solid rgba(220, 53, 69, 0.3);
        color: #dc3545;
        font-size: 16px;
        font-family: Arial, sans-serif;
        line-height: 1;
        cursor: pointer;
        padding: 0;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        z-index: 10;
    }

    .variant-remove-btn:hover {
        background: rgba(220, 53, 69, 0.2);
        border-color: #dc3545;
        color: #fff;
        transform: scale(1.1);
    }

    .variant-remove-btn:active {
        transform: scale(0.95);
    }

        .dropdown-item-admin {
        white-space: nowrap !important;  /* Prevent word break on larger screens */
    }

    /* Hide number input spinners */
    input[type="number"]::-webkit-outer-spin-button,
    input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
    }

    @media (max-width: 767.98px) {
        .dropdown-item-admin {
            white-space: normal !important;
            word-wrap: break-word !important;
            word-break: break-word !important;
        }
    }

    .show-delete .delete-overlay {
      display: flex;
    }

    .show-delete {
        position: relative;
    }

    .show-delete::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.1);
        z-index: 1;
    }

    #deleteToggleBtn.active {
        background-color: #d33 !important;
    }

    /* Product card styles */
    .product-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    }

    .product-image-container {
        width: 100%;
        height: 200px;
        overflow: hidden;
        border-radius: 8px;
        margin-bottom: 15px;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .product-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .product-card:hover .product-image {
        transform: scale(1.05);
    }

    .product-title {
        color: #333;
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 10px;
        flex-grow: 1;
    }

    .product-price {
        color: #007bff;
        font-size: 20px;
        font-weight: 700;
        margin: 0;
    }

    /* Product Detail Modal Styles */
    .product-detail-image-container {
        width: 100%;
        height: 300px;
        overflow: hidden;
        border-radius: 12px;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .product-detail-image-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-info {
        padding-left: 20px;
    }

    .price-section {
        border-bottom: 1px solid #e9ecef;
        padding-bottom: 15px;
    }

    .description-section {
        border-bottom: 1px solid #e9ecef;
        padding-bottom: 15px;
    }

    .options-section h5 {
        color: #495057;
    }

    /* Category badge styles */
    .category-section .badge {
        background-color: #6c757d !important;
        font-weight: 500;
        border-radius: 6px;
    }

    /* Product Image Gallery Styles */
    .main-image-container {
        width: 100%;
        height: 300px;
        overflow: hidden;
        border-radius: 12px;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .main-display-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: pointer;
    }

    .thumbnails-container {
        max-height: 100px;
        overflow-x: auto;
    }

    .thumbnail-image {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.3s ease;
    }

    .thumbnail-image:hover {
        border-color: #007bff;
        transform: scale(1.05);
    }

    .thumbnail-image.active {
        border-color: #007bff;
        box-shadow: 0 2px 8px rgba(0,123,255,0.3);
    }

    /* Variant list styles */
   

    .variant-list-item {
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
    }

    .variant-list-item:hover {
        transform: translateX(4px);
    }

    /* Notification animation */
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    /* Edit mode styles */
    .current-image-item {
        margin-right: 8px;
    }
    
    #editMode .image-preview-item {
        position: relative;
        display: inline-block;
        margin-right: 8px;
    }
    
    /* Edit mode styles */
    .current-image-item {
        margin: 5px;
        text-align: center;
    }
    
    .current-images-container {
        margin-bottom: 15px;
        padding: 10px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        background: #f8f9fa;
    }
    
    .current-images-container h6 {
        margin-bottom: 10px;
        color: #495057;
        font-weight: 600;
    }
    
    #editMode {
        display: none;
    }
    
    .edit-section {
        margin-bottom: 20px;
    }
    
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
    }
    
    .edit-image-container {
        border: 2px dashed #ccc;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        background: #fafafa;
    }

    .modal-body {
        max-height: 80vh;
        overflow-y: auto;
    }

    /* Quill editor styling for dark modal (add modal) */
    #addPostModal .ql-editor {
        background-color: #1a1a1a !important;
        color: white !important;
        border: 1px solid #555 !important;
    }

    #addPostModal .ql-editor.ql-blank::before {
        color: #888 !important;
        opacity: 0.7 !important;
    }

    #addPostModal .ql-toolbar {
        background-color: #2a2a2a !important;
        border: 1px solid #555 !important;
        border-bottom: none !important;
    }

    #addPostModal .ql-toolbar .ql-stroke {
        stroke: white !important;
    }

    #addPostModal .ql-toolbar .ql-fill {
        fill: white !important;
    }

    #addPostModal .ql-toolbar button:hover {
        background-color: #444 !important;
    }

    #addPostModal .ql-toolbar button.ql-active {
        background-color: #007bff !important;
    }
  </style>
</head>


<body id="page-top">
    <div id="wrapper">
        <!-- Include Sidebar -->
        <?php include 'components/sidebar.php'; ?>

        <div id="content-wrapper" class="d-flex flex-column">
          
            <!-- Include Header -->
            <?php include 'components/header.php'; ?>

    
        

  
        <!-- Main Content -->

        <div class="main-content-container">
          <div class="container-fluid ">
                        <div class="d-flex justify-content-center">
                            <h1 class="text-center fw-bold py-3 products-title">PRODUCTS</h1>
                        </div>
                        <!-- Action buttons moved above the product grid -->
                        <div class="d-flex justify-content-end mb-3">
                                <button class="d-flex justify-content-end btn-warning mx-3 px-4 py-2" data-bs-toggle="modal" data-bs-target="#addPostModal" style="font-size: 1.2rem; border-radius: 5px; background-color: #000000;">Add</button>
                                <button id="deleteToggleBtn" class="d-flex justify-content-end btn btn-danger px-4 py-2 me-md-5" style="font-size: 1.2rem; background-color: #8C0402;">Delete</button>
                        </div>
                        <div class="products-scroll">
                            <div class="row bg-white p-5 pt-5">
                <?php foreach($products as $item): ?>
                <?php 
                    // Handle both single image and multiple images (JSON)
                    $images = [];
                    $image_path = $item['image_path'];
                    
                    // Try to decode as JSON first
                    $decoded = json_decode($image_path, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $images = $decoded; // Multiple images stored as JSON array
                    } else {
                        $images = [$image_path]; // Single image stored as string (backward compatibility)
                    }
                    
                    $main_image = $images[0]; // First image for display
                    $all_images_json = json_encode($images);
                    
                    // Handle variant pricing and inquiry state
                    $is_inquiry = (isset($item['inquire']) && ($item['inquire'] === '1' || strtolower((string)$item['inquire']) === 'active'));
                    $display_price = number_format($item['price'], 2);
                    $variant_prices = [];
                    if (!$is_inquiry && !empty($item['variant_prices'])) {
                        $variant_prices = json_decode($item['variant_prices'], true);
                        if (is_array($variant_prices) && !empty($variant_prices)) {
                            $prices = array_values($variant_prices);
                            $min_price = min($prices);
                            $max_price = max($prices);
                            
                            if ($min_price == $max_price) {
                                $display_price = number_format($min_price, 2);
                            } else {
                                $display_price = number_format($min_price, 2) . ' - ' . number_format($max_price, 2);
                            }
                        }
                    }
                    $variant_prices_json = json_encode($variant_prices);
                ?>
                <div class="col-xl-4 text-center mb-4 wow fadeInUp" data-wow-delay="0.1s" style="position: relative;" data-product-id="<?php echo $item['id']; ?>">
                    <div class="product-card" data-bs-toggle="modal" data-bs-target="#productDetailModal" 
                         data-product-id="<?php echo $item['id']; ?>"
                         data-product-name="<?php echo htmlspecialchars($item['name']); ?>"
                         data-product-price="<?php echo number_format($item['price'], 2); ?>"
                         data-product-category="<?php echo htmlspecialchars($item['category'] ?? ''); ?>"
                         data-product-description="<?php echo htmlspecialchars($item['description']); ?>"
                         data-product-images="<?php echo htmlspecialchars($all_images_json); ?>"
                         data-product-options="<?php echo htmlspecialchars($item['option_lbl']); ?>"
                         data-product-variants="<?php echo htmlspecialchars($item['option_text']); ?>"
                         data-variant-prices="<?php echo htmlspecialchars($variant_prices_json); ?>"
                         data-product-inquire="<?php echo htmlspecialchars($item['inquire'] ?? '0'); ?>"
                         style="cursor: pointer;">
                        <div class="product-image-container">
                            <img src="../<?php echo htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="product-image">
                        </div>
                        <h3 class="mt-3 product-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                        <p class="product-price"><?php echo $is_inquiry ? 'For Inquiry' : ('₱' . $display_price); ?></p>
                    </div>
                    <div class="delete-overlay">X</div>
                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
        </div>
      </div>
      
        


        <!-- Modal -->
        <div class="modal fade" id="addPostModal" tabindex="-1" aria-labelledby="addPostModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-md modal-dialog-centered">
                <div class="modal-content" style="background-color: black; color: white; border: none;">
                    <div class="modal-header" style="justify-content: center; border: none;">
                        <h2 class="modal-title mt-3" id="addPostModalLabel">ADD NEW PRODUCT</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; right: 15px;"></button>
                    </div>
                    <div class="modal-body my-4" style="border: none;">
                        <form id="addMerchForm" enctype="multipart/form-data">
                            <div class="row">
                                <!-- Left Column - Image Upload -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" style="color: white; font-size: 14px; margin-bottom: 10px;">Product Image/s</label>
                                        
                                        <!-- Multiple Image Upload Area -->
                                        <div class="d-flex flex-wrap gap-2" id="imageUploadContainer">
                                            <label for="multipleImageInput" class="d-flex flex-column" style="cursor: pointer;">
                                                <div class="bg-black text-white d-flex align-items-center justify-content-center" style="width: 120px; height: 120px; border: 1px solid white; border-radius: 8px;">
                                                    <span class="material-symbols-outlined" style="font-size: 32px; color: white;">image_arrow_up</span>
                                                </div>
                                                <span class="mt-1 text-center" style="font-size: 12px; color: white;">Add Images</span>
                                            </label>
                                            <input type="file" id="multipleImageInput" name="images[]" class="d-none" accept="image/*" multiple>
                                        </div>
                                        <small style="color: #888; font-size: 12px;">You can select multiple images at once</small>
                                    </div>
                                </div>
                                
                                <!-- Right Column - Form Fields -->
                                <div class="col-md-6">
                                    <div class="d-flex flex-column gap-3">
                                        <!-- Name input -->
                                        <div>
                                            <label for="postTitle" class="form-label" style="color: white; font-size: 14px; margin-bottom: 5px;">Name of Product</label>
                                            <input type="text" class="form-control" id="postTitle" name="name" placeholder="Enter Product name" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555;">
                                        </div>
                                        
                                        <!-- Price input -->
                                        <div>
                                            <label for="merchPrice" class="form-label" style="color: white; font-size: 14px; margin-bottom: 5px;">Price</label>
                                            <input type="number" step="0.01" class="form-control" id="merchPrice" name="price" placeholder="0.00" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555;">
                                        </div>
                                        
                                        <!-- Category dropdown -->
                                        <div>
                                            <label for="categorySelect" class="form-label" style="color: white; font-size: 14px; margin-bottom: 5px;">Category</label>
                                            <select class="form-control" id="categorySelect" name="category" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555;">
                                                <option value="">Select Category</option>
                                                <option value="Access Door Locks">Access Door Locks</option>
                                                <option value="Biometrics Access Control">Biometrics Access Control</option>
                                                <option value="CCTV Cameras">CCTV Cameras</option>
                                                <option value="Fire Detection Alarm Systems">Fire Detection Alarm Systems</option>
                                                <option value="LED Display Panels">LED Display Panels</option>
                                                <option value="Nurse Call System">Nurse Call System</option>
                                                <option value="Public Address System">Public Address System</option>
                                                <option value="Solar Panels">Solar Panels</option>
                                                <option value="Solar Street Lights">Solar Street Lights</option>
                                            </select>
                                        </div>
                                        
                                        <!-- Description input -->
                                        <div>
                                            <label for="capsuleText" class="form-label" style="color: white; font-size: 14px; margin-bottom: 5px;">Description</label>
                                            <div id="addDescriptionEditor" style="height: 150px; background-color: white; border-radius: 7px;"></div>
                                            <textarea class="form-control" id="capsuleText" name="description" style="display: none;"></textarea>
                                        </div>
                                        
                                        <!-- Inquiry toggle -->
                                        <div>
                                            <div class="d-flex align-items-center" style="gap: 8px;">
                                                <input type="checkbox"
                                                       id="inquireCheck"
                                                       style="width: 18px;
                                                              height: 18px;
                                                              cursor: pointer;
                                                              appearance: auto;
                                                              -webkit-appearance: checkbox;
                                                              position: relative;
                                                              display: inline-block;
                                                              margin: 0;">
                                                <label for="inquireCheck" style="color: white; font-size: 14px; margin: 0; cursor: pointer;">Product is for Inquiry</label>
                                            </div>
                                            <small style="color:#888; font-size: 11px;">If checked, price will be disabled.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Options Section -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label" style="color: white; font-size: 16px; margin: 0;">Product Options</label>
                                        <select id="addOptionDropdown" class="form-select" style="background-color: #333; color: white; border: 1px solid #555; width: auto;">
                                            <option value="">Add an option</option>
                                            <option value="add">+ Add new option</option>
                                        </select>
                                    </div>
                                    
                                    <!-- Options Label (initially hidden) -->
                                    <div id="optionLabelSection" style="display: none;">
                                        <div class="mb-3">
                                            <label class="form-label" style="color: white; font-size: 14px; margin-bottom: 8px;">Option Category</label>
                                            <input type="text" class="form-control" id="optionLabel" name="option_label" placeholder="e.g., Camera Type, Package Size, Color" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555; font-size: 14px;">
                                            <small style="color: #888; font-size: 11px;">This will be the main category for all variants below</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Variants Container -->
                                    <div id="variantsContainer">
                                        <!-- Dynamic variants will be added here -->
                                    </div>
                                    
                                    <!-- Add more variants button (initially hidden) -->
                                    <div id="addMoreVariantsBtn" style="display: none;">
                                        <button type="button" class="btn btn-sm btn-outline-light" onclick="addVariant()">
                                            <span class="material-symbols-outlined" style="font-size: 16px;"></span> Add another variant
                                        </button>
                                    </div>
                                    
                                    <small style="color: #888; font-size: 12px;">Add variations like different sizes, colors, configurations, etc.</small>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer mb-3 me-2" style="border: none;">
                        <button type="button" class="btn btn-light px-4" id="postButton" style="padding-top: 1px; padding-bottom: 1px;">Post</button>
                    </div>
                </div>
            </div>
        </div>


        <!-- Product Detail Modal -->
        <div class="modal fade" id="productDetailModal" tabindex="-1" aria-labelledby="productDetailModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content" style="background-color: white; color: black; border: none; border-radius: 15px;">
                    <div class="modal-header" style="border: none; padding: 30px 30px 0;">
                        <h2 class="modal-title fw-bold" id="productDetailModalLabel">Product Details</h2>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-primary btn-sm" id="editProductBtn" style="display: none;">
                                <i class="fas fa-edit me-1"></i> Edit
                            </button>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body" style="padding: 20px 30px 30px;">
                        <!-- View Mode -->
                        <div id="viewMode">
                            <div class="row">
                                <!-- Product Images Gallery -->
                                <div class="col-md-5">
                                    <div class="product-images-gallery">
                                        <!-- Main Image Display -->
                                        <div class="main-image-container mb-3">
                                            <img id="productMainImage" src="" alt="Product Image" class="img-fluid rounded main-display-image">
                                        </div>
                                        
                                        <!-- Thumbnail Gallery -->
                                        <div id="productThumbnails" class="thumbnails-container d-flex gap-2 flex-wrap">
                                            <!-- Thumbnails will be populated here -->
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Product Information -->
                                <div class="col-md-7">
                                    <div class="product-info">
                                        <h3 id="productDetailName" class="fw-bold mb-3"></h3>
                                        <div class="price-section mb-3">
                                            <span class="h4 text-primary fw-bold" id="productDetailPrice"></span>
                                        </div>
                                        
                                        <div class="category-section mb-3">
                                            <h5 class="fw-semibold mb-2">Category</h5>
                                            <span id="productDetailCategory" class="badge bg-secondary px-3 py-2" style="font-size: 14px;"></span>
                                        </div>
                                        
                                        <div class="description-section mb-4">
                                            <h5 class="fw-semibold mb-2">Description</h5>
                                            <p id="productDetailDescription" class="text-muted"></p>
                                        </div>
                                        
                                        <!-- Options Section -->
                                        <div id="optionsSection" class="options-section" style="display: none;">
                                            <h5 class="fw-semibold mb-2">Available Options</h5>
                                            <div class="mb-2">
                                                <strong id="productDetailOptionsLabel"></strong>
                                            </div>
                                            <div id="productDetailVariants" class="variant-list-container">
                                                <!-- Variants will be populated here -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Edit Mode -->
                        <div id="editMode" style="display: none;">
                            <form id="editProductForm" enctype="multipart/form-data">
                                <input type="hidden" id="editProductId" name="id">
                                <div class="row">
                                    <!-- Left Column - Image Upload -->
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label" style="color: #333; font-size: 14px; margin-bottom: 10px;">Product Images</label>
                                            
                                            <!-- Current Images Display -->
                                            <div id="currentImagesContainer" class="mb-3">
                                                <small class="text-muted">Current images:</small>
                                                <div id="currentImagesList" class="d-flex flex-wrap gap-2 mt-2">
                                                    <!-- Current images will be displayed here -->
                                                </div>
                                            </div>
                                            
                                            <!-- New Images Upload -->
                                            <div class="d-flex flex-wrap gap-2" id="editImageUploadContainer">
                                                <label for="editMultipleImageInput" class="d-flex flex-column" style="cursor: pointer;">
                                                    <div class="bg-light text-dark d-flex align-items-center justify-content-center" style="width: 120px; height: 120px; border: 1px solid #ccc; border-radius: 8px;">
                                                        <span class="material-symbols-outlined" style="font-size: 32px; color: #666;">image_arrow_up</span>
                                                    </div>
                                                    <span class="mt-1 text-center" style="font-size: 12px; color: #666;">Add New Images</span>
                                                </label>
                                                <input type="file" id="editMultipleImageInput" name="new_images[]" class="d-none" accept="image/*" multiple>
                                            </div>
                                            <small style="color: #666; font-size: 12px;">Add new images to replace existing ones</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Right Column - Form Fields -->
                                    <div class="col-md-6">
                                        <div class="d-flex flex-column gap-3">
                                            <!-- Name input -->
                                            <div>
                                                <label for="editProductName" class="form-label" style="color: #333; font-size: 14px; margin-bottom: 5px;">Name of Product</label>
                                                <input type="text" class="form-control" id="editProductName" name="name" placeholder="Enter Product name" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc;">
                                            </div>
                                            
                                            <!-- Price input -->
                                            <div>
                                                <label for="editProductPrice" class="form-label" style="color: #333; font-size: 14px; margin-bottom: 5px;">Price</label>
                                                <input type="number" step="0.01" class="form-control" id="editProductPrice" name="price" placeholder="0.00" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc;">
                                            </div>
                                            
                                            <!-- Category dropdown -->
                                            <div>
                                                <label for="editCategorySelect" class="form-label" style="color: #333; font-size: 14px; margin-bottom: 5px;">Category</label>
                                                <select class="form-control" id="editCategorySelect" name="category" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc;">
                                                    <option value="">Select Category</option>
                                                    <option value="Access Door Locks">Access Door Locks</option>
                                                    <option value="Biometrics Access Control">Biometrics Access Control</option>
                                                    <option value="CCTV Cameras">CCTV Cameras</option>
                                                    <option value="Fire Detection Alarm Systems">Fire Detection Alarm Systems</option>
                                                    <option value="LED Display Panels">LED Display Panels</option>
                                                    <option value="Nurse Call System">Nurse Call System</option>
                                                    <option value="Public Address System">Public Address System</option>
                                                    <option value="Solar Panels">Solar Panels</option>
                                                    <option value="Solar Street Lights">Solar Street Lights</option>
                                                </select>
                                            </div>
                                            
                                            <!-- Description input -->
                                            <div>
                                                <label for="editProductDescription" class="form-label" style="color: #333; font-size: 14px; margin-bottom: 5px;">Description</label>
                                                <div id="editDescriptionEditor" style="height: 150px; background-color: white; border-radius: 7px;"></div>
                                                <textarea class="form-control" id="editProductDescription" name="description" style="display: none;"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Edit Options Section -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <label class="form-label" style="color: #333; font-size: 16px; margin: 0;">Update Product Options</label>
                                            <select id="editAddOptionDropdown" class="form-select" style="background-color: #f8f9fa; color: #333; border: 1px solid #ccc; width: auto;">
                                                <option value="">Add an option</option>
                                                <option value="add">+ Add new option</option>
                                            </select>
                                        </div>
                                        
                                        <!-- Edit Options Label (initially hidden) -->
                                        <div id="editOptionLabelSection" style="display: none;">
                                            <div class="mb-3">
                                                <label for="editOptionLabelInput" class="form-label" style="color: #333; font-size: 14px; margin-bottom: 5px;">Option Label</label>
                                                <input type="text" class="form-control" id="editOptionLabelInput" name="option_label_new" placeholder="e.g., Camera Type, Package Size, Color" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc;">
                                            </div>
                                        </div>
                                        
                                        <!-- Edit Variants Container -->
                                        <div id="editVariantsContainer">
                                            <!-- Dynamic variants will be added here -->
                                        </div>
                                        
                                        <!-- Add more variants button (initially hidden) -->
                                        <div id="editAddMoreVariantsBtn" style="display: none;">
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editAddVariant()">
                                                <i class="fas fa-plus me-1"></i> Add another variant
                                            </button>
                                        </div>
                                        
                                        <small style="color: #666; font-size: 12px;">Add variations like different sizes, colors, configurations, etc.</small>
                                    </div>
                                </div>
                                
                                <!-- Edit Form Buttons -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-secondary" id="cancelEditBtn">Cancel</button>
                                            <button type="button" class="btn btn-primary" id="saveEditBtn">Save Changes</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

      </div>
    </div>
    <script src="vendor/jquery/jquery.min.js"></script>
    <!-- Quill Rich Text Editor -->
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  </body>

  
<!-- JavaScript -->
<script>
  // Initialize Rich Text Editors
  let addDescriptionQuill, editDescriptionQuill;

  document.addEventListener('DOMContentLoaded', function() {
    // Initialize Quill for Add Modal
    addDescriptionQuill = new Quill('#addDescriptionEditor', {
      theme: 'snow',
      placeholder: 'Enter description...',
      modules: {
        toolbar: [
          [{ 'header': [1, 2, 3, false] }],
          ['bold', 'italic', 'underline', 'strike'],
          [{ 'list': 'ordered'}, { 'list': 'bullet' }],
          [{ 'indent': '-1'}, { 'indent': '+1' }],
          [{ 'color': [] }, { 'background': [] }],
          ['clean']
        ]
      }
    });

    // Initialize Quill for Edit Modal
    editDescriptionQuill = new Quill('#editDescriptionEditor', {
      theme: 'snow',
      placeholder: 'Enter description...',
      modules: {
        toolbar: [
          [{ 'header': [1, 2, 3, false] }],
          ['bold', 'italic', 'underline', 'strike'],
          [{ 'list': 'ordered'}, { 'list': 'bullet' }],
          [{ 'indent': '-1'}, { 'indent': '+1' }],
          [{ 'color': [] }, { 'background': [] }],
          ['clean']
        ]
      }
    });

    // Sync Quill content with hidden textareas
    addDescriptionQuill.on('text-change', function() {
      document.getElementById('capsuleText').value = addDescriptionQuill.root.innerHTML;
    });

    editDescriptionQuill.on('text-change', function() {
      document.getElementById('editProductDescription').value = editDescriptionQuill.root.innerHTML;
    });
        // Toggle price when product is for inquiry
        const priceInput = document.getElementById('merchPrice');
        const inquireCheck = document.getElementById('inquireCheck');
        function updateInquiryUI() {
            if (!priceInput || !inquireCheck) return;
            if (inquireCheck.checked) {
                priceInput.disabled = true;
                priceInput.value = '';
                priceInput.placeholder = 'N/A';
                priceInput.style.backgroundColor = '#333';
                priceInput.style.color = '#aaa';
                priceInput.style.borderColor = '#555';
            } else {
                priceInput.disabled = false;
                priceInput.placeholder = '0.00';
                priceInput.style.backgroundColor = 'black';
                priceInput.style.color = 'white';
                priceInput.style.borderColor = '#555';
            }
        }
        if (inquireCheck) {
            inquireCheck.addEventListener('change', updateInquiryUI);
            updateInquiryUI();
        }

        // Delete mode toggle
    const deleteToggleBtn = document.getElementById('deleteToggleBtn');
    const imageContainers = document.querySelectorAll('.col-xl-4');
    let deleteMode = false;

    deleteToggleBtn.addEventListener('click', function() {
        deleteMode = !deleteMode;
        if (deleteMode) {
            deleteToggleBtn.classList.add('active');
            deleteToggleBtn.textContent = 'Cancel Delete';
            Swal.fire({
                title: 'Delete Mode Activated',
                text: 'Click on any product to delete it',
                icon: 'info',
                confirmButtonColor: '#000'
            });
        } else {
            deleteToggleBtn.classList.remove('active');
            deleteToggleBtn.textContent = 'Delete';
        }
        
        imageContainers.forEach(container => {
            if (deleteMode) {
                container.classList.add('show-delete');
            } else {
                container.classList.remove('show-delete');
            }
        });
    });

    // Delete functionality
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-overlay') && deleteMode) {
            e.preventDefault();
            const container = e.target.closest('.col-xl-4');
            const productId = container.getAttribute('data-product-id');
            const productName = container.querySelector('.product-title').textContent;
            
            // Enhanced debug logging
            console.log('Delete clicked!');
            console.log('Container:', container);
            console.log('All attributes:', container.attributes);
            console.log('data-product-id attribute:', container.getAttribute('data-product-id'));
            console.log('Product ID:', productId);
            console.log('Product Name:', productName);
            console.log('Product ID type:', typeof productId);
            console.log('Product ID length:', productId ? productId.length : 'undefined');
            
            if (!productId || productId.trim() === '') {
                console.error('Product ID is missing or empty!');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not find product ID. Check console for details.',
                    confirmButtonColor: '#000'
                });
                return;
            }
            
            Swal.fire({
                title: 'Delete Product?',
                text: `Are you sure you want to delete "${productName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'No, keep it'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send delete request with proper form data
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('id', productId);
                    
                    console.log('Sending delete request with ID:', productId);
                    
                    fetch('admin-modules/merch_actions.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.text().then(text => {
                            try {
                                return JSON.parse(text);
                            } catch (e) {
                                console.error('Error parsing JSON:', text);
                                throw new Error('Invalid JSON response from server');
                            }
                        });
                    })
                    .then(data => {
                        if(data.success) {
                            Swal.fire({
                                title: 'Deleted!',
                                text: 'The product has been removed.',
                                icon: 'success',
                                confirmButtonColor: '#000'
                            }).then(() => {
                                // Remove the item from the page
                                container.remove();
                                
                                // If no more items, turn off delete mode
                                if (document.querySelectorAll('.col-xl-4').length === 0) {
                                    deleteMode = false;
                                    deleteToggleBtn.classList.remove('active');
                                    deleteToggleBtn.textContent = 'Delete';
                                }
                            });
                        } else {
                            throw new Error(data.message || 'Failed to delete');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: error.message || 'Something went wrong!',
                            confirmButtonColor: '#000'
                        });
                    });
                }
            });
        }
    });

    // Image preview functionality for multiple images
    const imageInput = document.getElementById('multipleImageInput');
    const imageContainer = document.getElementById('imageUploadContainer');
    let selectedImages = [];
    
    imageInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        
        files.forEach(file => {
            if (file && file.type.startsWith('image/')) {
                selectedImages.push(file);
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    addImagePreview(e.target.result, selectedImages.length - 1);
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Clear the input so same files can be selected again if needed
        imageInput.value = '';
        updateImageInput();
    });

    function addImagePreview(src, index) {
        const previewDiv = document.createElement('div');
        previewDiv.className = 'image-preview-item';
        previewDiv.innerHTML = `
            <img src="${src}" alt="Preview">
            <button type="button" class="image-remove-btn" onclick="removeImage(${index})">&times;</button>
        `;
        
        // Insert before the add button
        const addButton = imageContainer.querySelector('label');
        imageContainer.insertBefore(previewDiv, addButton);
    }

    function removeImage(index) {
        selectedImages.splice(index, 1);
        refreshImagePreviews();
        updateImageInput();
    }

    function refreshImagePreviews() {
        // Remove all preview items
        const previews = imageContainer.querySelectorAll('.image-preview-item');
        previews.forEach(preview => preview.remove());
        
        // Re-add all remaining images
        selectedImages.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                addImagePreview(e.target.result, index);
            }
            reader.readAsDataURL(file);
        });
    }

    function updateImageInput() {
        // Create a new DataTransfer object to update the file input
        const dt = new DataTransfer();
        selectedImages.forEach(file => dt.items.add(file));
        imageInput.files = dt.files;
    }

    // Make removeImage function global
    window.removeImage = removeImage;

    // Product Detail Modal functionality
    const productDetailModal = document.getElementById('productDetailModal');
    
    // Clean up modal data when hidden
    productDetailModal.addEventListener('hidden.bs.modal', function () {
        // Clear the product data from the modal
        productDetailModal.currentEditingProduct = null;
        
        // Reset to view mode
        document.getElementById('editMode').style.display = 'none';
        document.getElementById('viewMode').style.display = 'block';
        document.getElementById('productDetailModalLabel').textContent = 'Product Details';
        
        // Clear any edit form data
        document.getElementById('editProductForm').reset();
        editSelectedImages = [];
        removedCurrentImages = [];
        
        // Clear image previews
        const editImageContainer = document.getElementById('editImageUploadContainer');
        const previews = editImageContainer.querySelectorAll('.image-preview-item');
        previews.forEach(preview => preview.remove());
        
        // Clear variants
        document.getElementById('editVariantsContainer').innerHTML = '';
        document.getElementById('editOptionLabelSection').style.display = 'none';
        document.getElementById('editAddMoreVariantsBtn').style.display = 'none';
        document.getElementById('editOptionLabelInput').value = '';
        editVariantCounter = 0;
    });
    
    productDetailModal.addEventListener('show.bs.modal', function (event) {
        const productCard = event.relatedTarget;
        
        // Debug logging
        console.log('MODAL DEBUG - productCard:', productCard);
        console.log('MODAL DEBUG - event.relatedTarget:', event.relatedTarget);
        
        // Get data from the product card
    const productId = productCard.getAttribute('data-product-id');
        const productName = productCard.getAttribute('data-product-name');
        const productPrice = productCard.getAttribute('data-product-price');
        const productCategory = productCard.getAttribute('data-product-category');
        const productDescription = productCard.getAttribute('data-product-description');
        const productImagesJson = productCard.getAttribute('data-product-images');
        const productOptions = productCard.getAttribute('data-product-options');
        const productVariants = productCard.getAttribute('data-product-variants');
        const variantPricesJson = productCard.getAttribute('data-variant-prices');
    const productInquire = productCard.getAttribute('data-product-inquire');
        
        // Debug logging for all attributes
        console.log('MODAL DEBUG - productId from attribute:', productId);
        console.log('MODAL DEBUG - productName:', productName);
        console.log('MODAL DEBUG - all data attributes:', {
            id: productId,
            name: productName,
            price: productPrice,
            category: productCategory,
            description: productDescription,
            images: productImagesJson,
            options: productOptions,
            variants: productVariants
        });
        
        // Store current product data for editing - use modal-specific data attribute
        const currentEditingProduct = {
            id: productId,
            name: productName,
            price: productPrice,
            category: productCategory,
            description: productDescription,
            images: productImagesJson,
            options: productOptions,
            variants: productVariants,
            variantPrices: variantPricesJson,
            inquire: productInquire
        };
        
        // Store the product data directly on the modal element
        productDetailModal.currentEditingProduct = currentEditingProduct;
        
        // Show edit button
        document.getElementById('editProductBtn').style.display = 'block';
        
        // Ensure we're in view mode
        document.getElementById('viewMode').style.display = 'block';
        document.getElementById('editMode').style.display = 'none';
        document.getElementById('productDetailModalLabel').textContent = 'Product Details';
        
        // Populate modal content
        document.getElementById('productDetailName').textContent = productName;
        
        // Calculate and display price or inquiry status
        const isInquiry = productInquire === '1' || (productInquire && productInquire.toLowerCase && productInquire.toLowerCase() === 'active');
        if (isInquiry) {
            document.getElementById('productDetailPrice').textContent = 'For Inquiry';
        } else {
            // If not inquiry, show price or variant range
            if (productVariants && productVariants.trim() !== '' && variantPricesJson) {
                try {
                    const variantPricesMap = JSON.parse(variantPricesJson) || {};
                    const prices = Object.values(variantPricesMap).filter(price => price > 0);
                    
                    if (prices.length > 1) {
                        const minPrice = Math.min(...prices);
                        const maxPrice = Math.max(...prices);
                        document.getElementById('productDetailPrice').textContent = `₱${minPrice.toLocaleString()} - ${maxPrice.toLocaleString()}`;
                    } else if (prices.length === 1) {
                        document.getElementById('productDetailPrice').textContent = '₱' + prices[0].toLocaleString();
                    } else {
                        document.getElementById('productDetailPrice').textContent = '₱' + productPrice;
                    }
                } catch (e) {
                    document.getElementById('productDetailPrice').textContent = '₱' + productPrice;
                }
            } else {
                document.getElementById('productDetailPrice').textContent = '₱' + productPrice;
            }
        }
        
        document.getElementById('productDetailCategory').textContent = productCategory || 'No category specified';
        
        // Display description with HTML formatting
        const descriptionElement = document.getElementById('productDetailDescription');
        if (productDescription && productDescription.trim() !== '') {
            descriptionElement.innerHTML = productDescription;
        } else {
            descriptionElement.textContent = 'No description available';
        }
        
        // Handle multiple images
        let productImages = [];
        try {
            productImages = JSON.parse(productImagesJson);
            if (!Array.isArray(productImages)) {
                productImages = [productImagesJson]; // Fallback for single image
            }
        } catch (e) {
            productImages = [productImagesJson]; // Fallback for single image
        }
        
        // Set main image
        const mainImage = document.getElementById('productMainImage');
        mainImage.src = '../' + productImages[0];
        mainImage.alt = productName;
        
        // Populate thumbnails
        const thumbnailsContainer = document.getElementById('productThumbnails');
        thumbnailsContainer.innerHTML = '';
        
        if (productImages.length > 1) {
            productImages.forEach((imagePath, index) => {
                const thumbnail = document.createElement('img');
                thumbnail.src = '../' + imagePath;
                thumbnail.alt = `${productName} - Image ${index + 1}`;
                thumbnail.className = 'thumbnail-image' + (index === 0 ? ' active' : '');
                thumbnail.addEventListener('click', function() {
                    // Update main image
                    mainImage.src = '../' + imagePath;
                    
                    // Update active thumbnail
                    document.querySelectorAll('.thumbnail-image').forEach(thumb => {
                        thumb.classList.remove('active');
                    });
                    thumbnail.classList.add('active');
                });
                
                thumbnailsContainer.appendChild(thumbnail);
            });
        }
        
        // Handle options and variants
        const optionsSection = document.getElementById('optionsSection');
        const optionsLabel = document.getElementById('productDetailOptionsLabel');
        const variantsContainer = document.getElementById('productDetailVariants');
        
        if (productOptions && productVariants) {
            optionsSection.style.display = 'block';
            optionsLabel.textContent = productOptions + ':';
            
            // Clear previous variants
            variantsContainer.innerHTML = '';
            
            // Split variants and create badges
            const variants = productVariants.split(' | ')
                .map(v => v.trim())
                .filter(v => v && v.length > 0)
                .filter((value, index, self) => self.indexOf(value) === index); // Remove duplicates
            
            // Parse variant prices
            let variantPricesMap = {};
            try {
                variantPricesMap = JSON.parse(variantPricesJson) || {};
            } catch (e) {
                variantPricesMap = {};
            }
            
            variants.forEach((variant, index) => {
                const listItem = document.createElement('div');
                listItem.className = 'variant-list-item';
                
                // Check if this variant has a specific price
                const variantPrice = variantPricesMap[variant];
                const priceText = variantPrice ? ` - ₱${variantPrice.toLocaleString()}` : '';
                
                listItem.style.cssText = `
                    padding: 12px 16px;
                    margin: 4px 0;
                    cursor: pointer;
                    border-radius: 8px;
                    transition: all 0.3s ease;
                    background-color: transparent;
                    color: #333;
                    font-size: 14px;
                    font-weight: 500;
                    border-left: 3px solid transparent;
                    position: relative;
                `;
                listItem.innerHTML = `• ${variant}<span style="color: #007bff; font-weight: 600;">${priceText}</span>`;
                listItem.setAttribute('data-variant-index', index);
                listItem.setAttribute('data-variant-name', variant);
                
                // Add click event to change main image and price
                listItem.addEventListener('click', function() {
                    const variantIndex = parseInt(this.getAttribute('data-variant-index'));
                    const variantName = this.getAttribute('data-variant-name');
                    
                    // Update price if not inquiry
                    const productDetailPrice = document.getElementById('productDetailPrice');
                    if (!isInquiry) {
                        if (variantPricesMap[variantName]) {
                            productDetailPrice.textContent = '₱' + variantPricesMap[variantName].toLocaleString();
                        } else {
                            // Use base price
                            productDetailPrice.textContent = '₱' + productPrice;
                        }
                    } else {
                        productDetailPrice.textContent = 'For Inquiry';
                    }
                    
                    // Check if corresponding image exists
                    if (productImages[variantIndex]) {
                        // Update main image
                        const mainImage = document.getElementById('productMainImage');
                        mainImage.src = '../' + productImages[variantIndex];
                        
                        // Update active thumbnail if thumbnails exist
                        const thumbnails = document.querySelectorAll('.thumbnail-image');
                        if (thumbnails.length > 0) {
                            thumbnails.forEach(thumb => thumb.classList.remove('active'));
                            if (thumbnails[variantIndex]) {
                                thumbnails[variantIndex].classList.add('active');
                            }
                        }
                        
                        // Visual feedback - highlight selected variant
                        document.querySelectorAll('.variant-list-item').forEach(item => {
                            item.style.backgroundColor = 'transparent';
                            item.style.borderLeftColor = 'transparent';
                            item.style.color = '#333';
                            item.style.fontWeight = '500';
                        });
                        this.style.backgroundColor = '#f8f9fa';
                        this.style.borderLeftColor = '#007bff';
                        this.style.color = '#007bff';
                        this.style.fontWeight = '600';
                    } else {
                        // No corresponding image available
                        Swal.fire({
                            icon: 'info',
                            title: 'No Image Available',
                            text: `No corresponding image found for "${variant}"`,
                            timer: 2000,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end'
                        });
                    }
                });
                
                // Add hover effects
                listItem.addEventListener('mouseenter', function() {
                    if (this.style.borderLeftColor !== 'rgb(0, 123, 255)') { // Not selected
                        this.style.backgroundColor = '#f8f9fa';
                        this.style.borderLeftColor = '#dee2e6';
                        this.style.color = '#495057';
                    }
                });
                
                listItem.addEventListener('mouseleave', function() {
                    if (this.style.borderLeftColor !== 'rgb(0, 123, 255)') { // Not selected
                        this.style.backgroundColor = 'transparent';
                        this.style.borderLeftColor = 'transparent';
                        this.style.color = '#333';
                    }
                });
                
                variantsContainer.appendChild(listItem);
            });
        } else {
            optionsSection.style.display = 'none';
        }
    });

    // Edit Product Functionality
    let editSelectedImages = [];
    let removedCurrentImages = []; // Track images to be removed
    
    // Edit button click
    document.getElementById('editProductBtn').addEventListener('click', function() {
        // Get product data from the modal element (not from global variable)
        const currentProduct = productDetailModal.currentEditingProduct;
        
        // Debug logging
        console.log('EDIT DEBUG - currentEditingProduct:', currentProduct);
        console.log('EDIT DEBUG - currentProduct.id:', currentProduct ? currentProduct.id : 'undefined');
        console.log('EDIT DEBUG - type of currentProduct.id:', currentProduct ? typeof currentProduct.id : 'undefined');
        
        // Safety check - ensure we have product data
        if (!currentProduct || !currentProduct.id) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Product data not found. Please close and reopen the product details.',
                confirmButtonColor: '#007bff'
            });
            return;
        }
        
        // Switch to edit mode
        document.getElementById('viewMode').style.display = 'none';
        document.getElementById('editMode').style.display = 'block';
        document.getElementById('productDetailModalLabel').textContent = 'Edit Product';
        
        document.getElementById('editProductId').value = currentProduct.id;
        document.getElementById('editProductName').value = currentProduct.name;
        document.getElementById('editProductPrice').value = currentProduct.price.replace(/,/g, '');
        document.getElementById('editCategorySelect').value = currentProduct.category;

        // Disable price input when inquiry
        const editPriceInput = document.getElementById('editProductPrice');
        const isInquiryEdit = currentProduct.inquire === '1' || (currentProduct.inquire && currentProduct.inquire.toLowerCase && currentProduct.inquire.toLowerCase() === 'active');
        if (isInquiryEdit) {
            editPriceInput.disabled = true;
            editPriceInput.value = '';
            editPriceInput.placeholder = 'N/A (For Inquiry)';
            editPriceInput.style.backgroundColor = '#eee';
            editPriceInput.style.color = '#888';
            editPriceInput.style.borderColor = '#ccc';
        } else {
            editPriceInput.disabled = false;
            editPriceInput.placeholder = '0.00';
            editPriceInput.style.backgroundColor = 'white';
            editPriceInput.style.color = '#333';
            editPriceInput.style.borderColor = '#ccc';
        }
        
        // Set description in Quill editor
        editDescriptionQuill.root.innerHTML = currentProduct.description || '';
        document.getElementById('editProductDescription').value = currentProduct.description || '';
        
        // Show current images
        displayCurrentImages(JSON.parse(currentProduct.images));
        
        // Clear new image selections
        editSelectedImages = [];
        removedCurrentImages = []; // Reset removed images tracking
        const editImageContainer = document.getElementById('editImageUploadContainer');
        const previews = editImageContainer.querySelectorAll('.image-preview-item');
        previews.forEach(preview => preview.remove());
        
        // Clear any existing edit variants
        document.getElementById('editVariantsContainer').innerHTML = '';
        document.getElementById('editOptionLabelSection').style.display = 'none';
        document.getElementById('editAddMoreVariantsBtn').style.display = 'none';
        document.getElementById('editOptionLabelInput').value = '';
        editVariantCounter = 0;
        
        // Handle existing variants and prices
        if (currentProduct.variants && currentProduct.variants.trim() !== '') {
            // Set up the variant interface (but don't add empty variant)
            document.getElementById('editAddOptionDropdown').value = 'add';
            // Show option label section
            document.getElementById('editOptionLabelSection').style.display = 'block';
            // Show add more button
            document.getElementById('editAddMoreVariantsBtn').style.display = 'block';
            
            // Set the option label
            document.getElementById('editOptionLabelInput').value = currentProduct.options || '';
            
            // Parse existing variants and their prices
            const variants = currentProduct.variants.split(' | ')
                .map(v => v.trim())
                .filter(v => v && v.length > 0);
                
            let variantPricesMap = {};
            try {
                variantPricesMap = JSON.parse(currentProduct.variantPrices) || {};
            } catch (e) {
                console.log('No variant prices found or invalid JSON');
            }
            
            // Reset counter so existing variants start from 1
            editVariantCounter = 0;
            
            // Add existing variants to the interface
            variants.forEach(variant => {
                const price = variantPricesMap[variant] || 0;
                editAddVariant(variant, price);
            });
        }
    });
    
    // Cancel edit button
    document.getElementById('cancelEditBtn').addEventListener('click', function() {
        // Switch back to view mode
        document.getElementById('editMode').style.display = 'none';
        document.getElementById('viewMode').style.display = 'block';
        document.getElementById('productDetailModalLabel').textContent = 'Product Details';
        
        // Clear edit form
        document.getElementById('editProductForm').reset();
        editSelectedImages = [];
        removedCurrentImages = [];
    });
    
    // Function to display current images
    function displayCurrentImages(images) {
        const container = document.getElementById('currentImagesList');
        container.innerHTML = '';
        
        images.forEach((imagePath, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.className = 'current-image-item';
            imageDiv.style.cssText = 'position: relative; display: inline-block; margin: 5px;';
            imageDiv.setAttribute('data-image-index', index);
            imageDiv.setAttribute('data-image-path', imagePath);
            imageDiv.innerHTML = `
                <img src="../${imagePath}" alt="Current Image ${index + 1}" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #ccc;">
                <button type="button" class="btn btn-sm btn-danger current-image-remove-btn" onclick="removeCurrentImage(${index})" style="position: absolute; top: -8px; right: -8px; width: 24px; height: 24px; border-radius: 50%; font-size: 12px; padding: 0; z-index: 10;">&times;</button>
                <small class="d-block text-center mt-1" style="font-size: 10px; color: #666;">Current ${index + 1}</small>
            `;
            container.appendChild(imageDiv);
        });
    }
    
    // Function to remove current image
    function removeCurrentImage(imageIndex) {
        const imageDiv = document.querySelector(`[data-image-index="${imageIndex}"]`);
        if (imageDiv) {
            const imagePath = imageDiv.getAttribute('data-image-path');
            
            // Add to removed images list
            removedCurrentImages.push(imagePath);
            
            // Remove from UI with animation
            imageDiv.style.transition = 'all 0.3s ease';
            imageDiv.style.opacity = '0';
            imageDiv.style.transform = 'scale(0.8)';
            
            setTimeout(() => {
                imageDiv.remove();
                
                // Show notification
                const notification = document.createElement('div');
                notification.textContent = 'Image marked for removal';
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #dc3545;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 5px;
                    font-size: 12px;
                    z-index: 9999;
                    animation: slideIn 0.3s ease;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                `;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.remove();
                }, 2000);
            }, 300);
        }
    }
    
    // Edit image preview functionality
    const editImageInput = document.getElementById('editMultipleImageInput');
    const editImageContainer = document.getElementById('editImageUploadContainer');
    
    editImageInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        
        files.forEach(file => {
            if (file && file.type.startsWith('image/')) {
                editSelectedImages.push(file);
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    addEditImagePreview(e.target.result, editSelectedImages.length - 1);
                }
                reader.readAsDataURL(file);
            }
        });
        
        editImageInput.value = '';
        updateEditImageInput();
    });
    
    function addEditImagePreview(src, index) {
        const previewDiv = document.createElement('div');
        previewDiv.className = 'image-preview-item';
        previewDiv.innerHTML = `
            <img src="${src}" alt="Preview" style="width: 120px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #ccc;">
            <button type="button" class="btn btn-sm btn-danger" onclick="removeEditImage(${index})" style="position: absolute; top: -8px; right: -8px; width: 24px; height: 24px; border-radius: 50%; font-size: 12px; padding: 0;">&times;</button>
        `;
        previewDiv.style.cssText = 'position: relative; display: inline-block;';
        
        const addButton = editImageContainer.querySelector('label');
        editImageContainer.insertBefore(previewDiv, addButton);
    }
    
    function removeEditImage(index) {
        editSelectedImages.splice(index, 1);
        refreshEditImagePreviews();
        updateEditImageInput();
    }
    
    function refreshEditImagePreviews() {
        const previews = editImageContainer.querySelectorAll('.image-preview-item');
        previews.forEach(preview => preview.remove());
        
        editSelectedImages.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                addEditImagePreview(e.target.result, index);
            }
            reader.readAsDataURL(file);
        });
    }
    
    function updateEditImageInput() {
        const dt = new DataTransfer();
        editSelectedImages.forEach(file => dt.items.add(file));
        editImageInput.files = dt.files;
    }
    
    // Make edit functions global
    window.removeEditImage = removeEditImage;
    window.removeCurrentImage = removeCurrentImage;
    
    // Save edit button
    document.getElementById('saveEditBtn').addEventListener('click', function() {
        // Ensure Quill content is synced to hidden textarea before form submission
        document.getElementById('editProductDescription').value = editDescriptionQuill.root.innerHTML;
        
        // Create FormData manually without the form to avoid duplicate image submissions
        const formData = new FormData();
        
        // Add basic form data manually
        formData.append('action', 'update');
        formData.append('id', document.getElementById('editProductId').value);
        formData.append('name', document.getElementById('editProductName').value);
    // Respect inquiry state in update: if inquiry, set price to 0
    const isInquiryUpdate = (productDetailModal.currentEditingProduct?.inquire === '1') || (productDetailModal.currentEditingProduct?.inquire?.toLowerCase?.() === 'active');
    formData.append('price', isInquiryUpdate ? 0 : document.getElementById('editProductPrice').value);
    formData.append('inquire', isInquiryUpdate ? '1' : '0');
        formData.append('category', document.getElementById('editCategorySelect').value);
        formData.append('description', document.getElementById('editProductDescription').value);
        formData.append('option_lbl', document.getElementById('editOptionLabelInput').value);
        
        // Collect variants from the new variant system
        const editVariants = [];
        const editVariantPrices = [];
        
        document.querySelectorAll('.edit-variant-value').forEach((input, index) => {
            const variantName = input.value.trim();
            if (variantName) {
                editVariants.push(variantName);
                
                // Get corresponding price input
                const priceInput = input.closest('.variant-item').querySelector('.edit-variant-price');
                const price = priceInput ? parseFloat(priceInput.value) || 0 : 0;
                editVariantPrices.push(price);
            }
        });
        
        // If we have variants, send them as array elements
        if (editVariants.length > 0) {
            editVariants.forEach((variant, index) => {
                formData.append('option_variants[]', variant);
                formData.append('option_prices[]', editVariantPrices[index]);
            });
        }
        
        // Debug logging - check what ID is being sent
        const productId = formData.get('id');
        console.log('FRONTEND DEBUG - Product ID from form:', productId);
        console.log('FRONTEND DEBUG - Product ID type:', typeof productId);
        console.log('FRONTEND DEBUG - Current product data:', productDetailModal.currentEditingProduct);
        
        // Validate Product ID before proceeding
        if (!productId || productId.trim() === '' || productId === '0') {
            console.error('FRONTEND ERROR - Invalid Product ID:', productId);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Invalid product ID. Please close and reopen the product details.',
                confirmButtonColor: '#007bff'
            });
            return;
        }
        
        // Get form values for validation
        const name = formData.get('name');
    const price = formData.get('price');
    const inquireEdit = formData.get('inquire') === '1';
        const category = formData.get('category');
        
        // Validation
        if (!name) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please enter the product name!',
                confirmButtonColor: '#007bff'
            });
            return;
        }
        
        if (!inquireEdit) {
            if (!price || price <= 0) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Please enter a valid price!',
                    confirmButtonColor: '#007bff'
                });
                return;
            }
        }
        
        if (!category) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please select a category!',
                confirmButtonColor: '#007bff'
            });
            return;
        }
        
        // Add new images to form data (only from JavaScript, not from HTML input)
        editSelectedImages.forEach((file, index) => {
            formData.append('new_images[]', file);
        });
        
        // Add removed images data
        removedCurrentImages.forEach((imagePath, index) => {
            formData.append('remove_images[]', imagePath);
        });
        
        // Double-check the ID is still valid before sending
        const finalIdCheck = formData.get('id');
        console.log('FRONTEND DEBUG - Final ID check before sending:', finalIdCheck);
        if (!finalIdCheck || finalIdCheck.trim() === '' || finalIdCheck === '0') {
            console.error('FRONTEND ERROR - Final ID check failed:', finalIdCheck);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Product ID validation failed. Please refresh the page and try again.',
                confirmButtonColor: '#007bff'
            });
            return;
        }
        
        Swal.fire({
            title: 'Update Product?',
            text: "Are you sure you want to update this product?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#007bff',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, update it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Updating...',
                    text: 'Please wait while we update your product.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                fetch('admin-modules/merch_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('Error parsing JSON:', text);
                            throw new Error('Invalid JSON response from server');
                        }
                    });
                })
                .then(data => {
                    if(data.success) {
                        Swal.fire({
                            title: 'Updated!',
                            text: 'Your product has been updated successfully.',
                            icon: 'success',
                            confirmButtonColor: '#007bff'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message || 'Failed to update');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: error.message || 'Something went wrong!',
                        confirmButtonColor: '#007bff'
                    });
                });
            }
        });
    });

    // Options functionality
    let variantCounter = 0;
    let editVariantCounter = 0;

    // Handle dropdown selection for add modal
    document.getElementById('addOptionDropdown').addEventListener('change', function() {
        if (this.value === 'add') {
            showVariantInputs();
            this.value = ''; // Reset dropdown
        }
    });

    // Handle dropdown selection for edit modal
    document.getElementById('editAddOptionDropdown').addEventListener('change', function() {
        if (this.value === 'add') {
            editShowVariantInputs();
            this.value = ''; // Reset dropdown
        }
    });

    // Handle remove variant with event delegation
    document.addEventListener('click', function(e) {
        // Check if the clicked element is the remove button or inside it
        const removeBtn = e.target.closest('.variant-remove-btn');
        if (removeBtn) {
            e.preventDefault();
            e.stopPropagation();
            
            // Check which container this button belongs to
            const editContainer = removeBtn.closest('#editVariantsContainer');
            if (editContainer) {
                editRemoveVariant(removeBtn);
            } else {
                removeVariant(removeBtn);
            }
        }
    });

    function showVariantInputs() {
        // Show option label section
        document.getElementById('optionLabelSection').style.display = 'block';
        
        // Show add more button
        document.getElementById('addMoreVariantsBtn').style.display = 'block';
        
        // Add first variant input
        addVariant();
    }

    function addVariant(value = '') {
        const variantsContainer = document.getElementById('variantsContainer');
        
        // Get the next sequential number based on existing variants
        const existingVariants = variantsContainer.querySelectorAll('.variant-item');
        const nextNumber = existingVariants.length + 1;
        
        const variantDiv = document.createElement('div');
        variantDiv.className = 'variant-item';
        variantDiv.setAttribute('data-variant-number', nextNumber);
        
        variantDiv.innerHTML = `
            <button type="button" class="variant-remove-btn" onclick="removeVariant(this)">&times;</button>
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label" style="color: white; font-size: 13px; margin-bottom: 5px;">Variant ${nextNumber}</label>
                    <input type="text" class="form-control variant-value" name="option_variants[]" placeholder="e.g., 2 Dome, 2 Bullet" value="${value}" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555; font-size: 14px;">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" style="color: white; font-size: 13px; margin-bottom: 5px;">Price (₱)</label>
                    <input type="number" class="form-control variant-price" name="option_prices[]" placeholder="0" min="0" step="0.01" style="background-color: black; color: white; border-radius: 7px; border: 1px solid #555; font-size: 14px;">
                </div>
            </div>
        `;
        
        variantsContainer.appendChild(variantDiv);
    }

    function removeVariant(buttonElement) {
        const variantDiv = buttonElement.closest('.variant-item');
        if (variantDiv) {
            variantDiv.remove();
            
            // Reorganize remaining variants to have sequential numbers
            reorganizeVariants();
            
            // Hide sections if no variants left
            const remainingVariants = document.querySelectorAll('#variantsContainer .variant-item');
            if (remainingVariants.length === 0) {
                document.getElementById('optionLabelSection').style.display = 'none';
                document.getElementById('addMoreVariantsBtn').style.display = 'none';
            }
        }
    }

    function reorganizeVariants() {
        const variantsContainer = document.getElementById('variantsContainer');
        const variants = variantsContainer.querySelectorAll('.variant-item');
        
        variants.forEach((variant, index) => {
            const newNumber = index + 1;
            variant.setAttribute('data-variant-number', newNumber);
            
            // Update the label text
            const label = variant.querySelector('.form-label');
            if (label) {
                label.textContent = `Variant ${newNumber}`;
            }
        });
    }

    // Make functions globally accessible
    window.showVariantInputs = showVariantInputs;
    window.addVariant = addVariant;
    window.removeVariant = removeVariant;
    window.editShowVariantInputs = editShowVariantInputs;
    window.editAddVariant = editAddVariant;
    window.editRemoveVariant = editRemoveVariant;

    // Edit modal variant functions
    function editShowVariantInputs() {
        // Show option label section
        document.getElementById('editOptionLabelSection').style.display = 'block';
        
        // Show add more button
        document.getElementById('editAddMoreVariantsBtn').style.display = 'block';
        
        // Add first variant input
        editAddVariant();
    }

    function editAddVariant(value = '', price = '') {
        const variantsContainer = document.getElementById('editVariantsContainer');
        
        // Get the next sequential number based on existing variants
        const existingVariants = variantsContainer.querySelectorAll('.variant-item');
        const nextNumber = existingVariants.length + 1;
        
        const variantDiv = document.createElement('div');
        variantDiv.className = 'variant-item';
        variantDiv.setAttribute('data-variant-number', nextNumber);
        variantDiv.style.cssText = 'background-color: white; border: 1px solid #ccc; border-radius: 8px; padding: 15px; margin-bottom: 15px; position: relative;';
        
        variantDiv.innerHTML = `
            <button type="button" class="variant-remove-btn" onclick="editRemoveVariant(this)" style="position: absolute; top: 5px; right: 5px; background: rgba(220, 53, 69, 0.1); border: 1px solid rgba(220, 53, 69, 0.3); color: #dc3545; font-size: 16px; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;">&times;</button>
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label" style="color: #333; font-size: 13px; margin-bottom: 5px;">Variant ${nextNumber}</label>
                    <input type="text" class="form-control edit-variant-value" name="edit_option_variants[]" placeholder="e.g., 2 Dome, 2 Bullet" value="${value}" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc; font-size: 14px;">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" style="color: #333; font-size: 13px; margin-bottom: 5px;">Price (₱)</label>
                    <input type="number" class="form-control edit-variant-price" name="edit_option_prices[]" placeholder="0" min="0" step="0.01" value="${price}" style="background-color: white; color: #333; border-radius: 7px; border: 1px solid #ccc; font-size: 14px;">
                </div>
            </div>
        `;
        
        variantsContainer.appendChild(variantDiv);
    }

    function editRemoveVariant(buttonElement) {
        const variantDiv = buttonElement.closest('.variant-item');
        if (variantDiv) {
            variantDiv.remove();
            
            // Reorganize remaining variants to have sequential numbers
            editReorganizeVariants();
            
            // Hide sections if no variants left
            const remainingVariants = document.querySelectorAll('#editVariantsContainer .variant-item');
            if (remainingVariants.length === 0) {
                document.getElementById('editOptionLabelSection').style.display = 'none';
                document.getElementById('editAddMoreVariantsBtn').style.display = 'none';
            }
        }
    }

    function editReorganizeVariants() {
        const variantsContainer = document.getElementById('editVariantsContainer');
        const variants = variantsContainer.querySelectorAll('.variant-item');
        
        variants.forEach((variant, index) => {
            const newNumber = index + 1;
            variant.setAttribute('data-variant-number', newNumber);
            
            // Update the label text
            const label = variant.querySelector('.form-label');
            if (label) {
                label.textContent = `Variant ${newNumber}`;
            }
        });
    }

    // Handle form submission
    document.getElementById('postButton').addEventListener('click', function() {
        // Ensure Quill content is synced to hidden textarea before form submission
        document.getElementById('capsuleText').value = addDescriptionQuill.root.innerHTML;
        
        // Create FormData manually without the form to avoid duplicate image submissions
        const formData = new FormData();
        
    // Add basic form data manually
        formData.append('action', 'add');
        formData.append('name', document.getElementById('postTitle').value);
    const isInquiry = document.getElementById('inquireCheck')?.checked === true;
    const rawPrice = document.getElementById('merchPrice').value;
    formData.append('price', isInquiry ? 0 : rawPrice);
        formData.append('category', document.getElementById('categorySelect').value);
        formData.append('description', document.getElementById('capsuleText').value);
    formData.append('inquire', isInquiry ? '1' : '0');

        // Get form values for validation
        const name = formData.get('name');
    const price = formData.get('price');
    const inquire = formData.get('inquire') === '1';
        const category = formData.get('category');

        // Validation
        if (!name) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please enter the product name!',
                confirmButtonColor: '#000'
            });
            return;
        }

        if (selectedImages.length === 0) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please upload at least one image!',
                confirmButtonColor: '#000'
            });
            return;
        }

        if (!inquire && (!price || price <= 0)) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please enter a valid price!',
                confirmButtonColor: '#000'
            });
            return;
        }

        if (!category) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Please select a category!',
                confirmButtonColor: '#000'
            });
            return;
        }

        // Add selected images to form data (only from JavaScript, not from HTML input)
        selectedImages.forEach((file, index) => {
            formData.append('images[]', file);
        });

        // Collect variants data
        const optionLabel = document.getElementById('optionLabel').value.trim();
        const variants = [];
        const variantPrices = [];
        
        document.querySelectorAll('.variant-value').forEach((input, index) => {
            if (input.value.trim()) {
                variants.push(input.value.trim());
                
                // Get corresponding price input
                const priceInput = input.closest('.variant-item').querySelector('.variant-price');
                const price = priceInput ? parseFloat(priceInput.value) || 0 : 0;
                variantPrices.push(price);
            }
        });

        // Add option data to form data
        if (optionLabel && variants.length > 0) {
            formData.append('option_label', optionLabel);
            variants.forEach((variant, index) => {
                formData.append('option_variants[]', variant);
                formData.append('option_prices[]', variantPrices[index]);
            });
        }

        Swal.fire({
            title: 'Post Product?',
            text: "Are you sure you want to post this product?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#000',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, post it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Uploading...',
                    text: 'Please wait while we upload your product.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Use the correct path to merch_actions.php
                fetch('admin-modules/merch_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('Error parsing JSON:', text);
                            throw new Error('Invalid JSON response from server');
                        }
                    });
                })
                .then(data => {
                    if(data.success) {
                        Swal.fire({
                            title: 'Posted!',
                            text: 'Your product has been posted successfully.',
                            icon: 'success',
                            confirmButtonColor: '#000'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message || 'Failed to post');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: error.message || 'Something went wrong!',
                        confirmButtonColor: '#000'
                    });
                });
            }
        });
    });
  });
</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
  <!-- Chart scripts commented out to prevent errors when chart elements don't exist -->
  <!-- <script src="vendor/chart.js/Chart.min.js"></script> -->
  <!-- <script src="js/demo/chart-area-demo.js"></script> -->
  <script>
    $(document).ready(function() {
      $("#sidebarToggle").on('click', function(e) {
        e.preventDefault();
        $(".sidebar-container").toggleClass('toggled');
      });
    });
  </script>
  <script>
    document.getElementById('logoutBtn').addEventListener('click', function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Ready to Leave?',
            text: "Are you sure you want to logout?",
            icon: 'warning',
            iconColor: '#d33',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, logout!'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'logout.php';
            }
        });
    });
</script>
</html>