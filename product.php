<?php
session_start();

require_once 'admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logouts/shop-logout.php");
    exit();
}

// Validate product id
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    header('Location: SHOP.php');
    exit();
}

// Fetch product
$product_sql = "SELECT * FROM products WHERE id = $product_id LIMIT 1";
$product_res = mysqli_query($con, $product_sql);
if (!$product_res || mysqli_num_rows($product_res) === 0) {
    header('Location: SHOP.php');
    exit();
}
$product = mysqli_fetch_assoc($product_res);

// Prepare images (single string or JSON array)
$images = [];
if (!empty($product['image_path'])) {
    $decoded = json_decode($product['image_path'], true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $images = $decoded;
    } else {
        $images = [$product['image_path']];
    }
}
if (empty($images)) {
    $images = ['IMG2/default-product.svg'];
}
$main_image = $images[0];

// Flags and pricing
$is_inquire = isset($product['inquire']) && ($product['inquire'] === 1 || $product['inquire'] === '1' || strtolower((string)$product['inquire']) === 'active');
$base_price = (float)($product['price'] ?? 0);
$display_price = number_format($base_price, 2);

// Variants
$variant_options_text = trim((string)($product['option_text'] ?? ''));
$variant_prices_raw = trim((string)($product['variant_prices'] ?? ''));
$variant_map = [];
if ($variant_prices_raw !== '') {
    $decoded_prices = json_decode($variant_prices_raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_prices)) {
        $variant_map = $decoded_prices;
    }
}

// Determine display price range if variants exist
if (!$is_inquire && !empty($variant_map)) {
    $prices = array_values($variant_map);
    $prices = array_map(function($p){ return (float)$p; }, $prices);
    $min_p = min($prices);
    $max_p = max($prices);
    if ($min_p === $max_p) {
        $display_price = number_format($min_p, 2);
    } else {
        $display_price = number_format($min_p, 2) . ' - ' . number_format($max_p, 2);
    }
}

// Related products (same category)
$category = mysqli_real_escape_string($con, (string)($product['category'] ?? ''));
$related = [];
if ($category !== '') {
    $related_sql = "SELECT * FROM products WHERE category = '$category' AND id <> $product_id ORDER BY created_at DESC LIMIT 3";
    $related_res = mysqli_query($con, $related_sql);
    if ($related_res) {
        while ($row = mysqli_fetch_assoc($related_res)) { $related[] = $row; }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($product['name']); ?> - Product Details</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link rel="shortcut icon" href="IMG2/navicon-logo.png" type="image/x-icon">

    <!-- Google Web Fonts (match SHOP.php) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link href="css/feedback.css" rel="stylesheet">

    <style>
        /* Align base layout with index.php for consistent resolution */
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

        .product-gallery { display: flex; gap: 1rem; }
        .product-gallery .main-image { flex: 1; }
        .product-gallery .thumbs { width: 110px; display: flex; flex-direction: column; gap: .5rem; }
        .product-gallery img { border-radius: 8px; }
        .product-gallery .thumb { cursor: pointer; border: 2px solid transparent; }
        .product-gallery .thumb.active { border-color: #0d6efd; }
    .product-gallery .main-image img { cursor: pointer; }
    .product-gallery .thumbs img { cursor: pointer; }

    /* Previous chip options preserved for backward compatibility but not used now */
    .variant-options { display: none; }
    /* Make price container invisible and price text black */
    .price-display { padding: 0; background: transparent; border-radius: 0; border-left: none; }
    .price-display .h5, .price-display .h5.mb-0 { color: #000 !important; }
    .price-display .text-muted { color: #000 !important; opacity: 1 !important; }
    /* Section labels */
        .section-label { display:inline-block; font-weight:800; color:#343a40; background:#f1f3f5; border-radius:4px; padding:6px 12px; font-size:1.2rem; }
    /* Darker label for choose option */
        #variantBlock .form-label { color:#000; font-weight:800; }
        /* Compact variant dropdown (shorter height) */
        #variantSelect.form-select, #variantSelect.form-select-sm {
            font-size: .8rem;
            padding-top: .1rem;
            padding-bottom: .1rem;
            padding-left: .5rem;
            padding-right: 1.75rem; /* keep arrow room */
            line-height: 1.1;
            height: 26px; /* approx half of default */
            min-height: 26px;
            width: 60%; /* make dropdown a bit wider */
        }
        @media (max-width: 576px) {
            #variantSelect.form-select, #variantSelect.form-select-sm {
                width: 100%; /* full width on small screens for usability */
            }
        }
        .related-card { border-radius: 10px; overflow: hidden; border: 1px solid #f0f0f0; }
        .related-card .img { height: 160px; object-fit: cover; width: 100%; }
        .badge-category { background: #2a2d30ff; }
        /* Force black text for product name and description heading */
        #productTitle, #productDescriptionTitle { color: #000 !important; }
        /* Ensure product description text (including bold/strong and list items) is black */
        .product-description, .product-description * { color: #000 !important; }

        /* Right sidebar related list */
        .related-sidebar h5 { font-weight: 800; color: #000; }
        .related-item { display: flex; align-items: center; gap: .75rem; padding: .6rem; border: 1px solid #f0f0f0; border-radius: 8px; background: #fff; }
        .related-item + .related-item { margin-top: .6rem; }
        .related-item img { width: 70px; height: 70px; object-fit: cover; border-radius: 6px; }
        .related-item .ri-body { flex: 1; min-width: 0; }
        .related-item .ri-title { font-size: .95rem; margin: 0 0 .2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .related-item .ri-meta { font-size: .8rem; color: #6c757d; }
        .related-item .ri-price { font-weight: 700; font-size: .9rem; color: #000; }

        /* Modal gallery */
        .modal-body .carousel-item img { max-height: 70vh; object-fit: contain; background:#000; }
        .modal-content { background: #000; }
        /* Hide arrow controls to match minimal sketch; re-enable if desired */
        .modal .carousel-control-prev, .modal .carousel-control-next { display: none !important; }
        .modal-thumbs { background: #000; }
        .modal-thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 6px; border: 2px solid transparent; cursor: pointer; opacity: .9; }
        .modal-thumb:hover { opacity: 1; }
        .modal-thumb.active { border-color: #0d6efd; }
    </style>
</head>
<body>
    <?php include 'components/header.php'; ?>

    <div class="container py-5">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="SHOP.php">Products</a></li>
                <?php if (!empty($product['category'])): ?>
                    <li class="breadcrumb-item"><a href="SHOP.php?category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-9">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="product-gallery">
                            <div class="main-image">
                                <img id="mainImage" src="<?php echo htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="img-fluid" onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                            </div>
                            <?php if (count($images) > 1): ?>
                            <div class="thumbs">
                                <?php foreach ($images as $idx => $img): ?>
                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="thumb-<?php echo $idx; ?>" class="thumb img-fluid <?php echo $idx===0?'active':''; ?>" data-src="<?php echo htmlspecialchars($img); ?>" onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h3 id="productTitle" class="mb-2"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <?php if (!empty($product['category'])): ?>
                            <div class="mb-2">
                                <a href="SHOP.php?category=<?php echo urlencode($product['category']); ?>" class="text-decoration-none">
                                    <span class="badge badge-category"><?php echo htmlspecialchars($product['category']); ?></span>
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="price-display mb-3">
                            <?php if ($is_inquire): ?>
                                <span class="h5 mb-0">For Inquiry</span>
                            <?php else: ?>
                                <span class="text-muted">Price:</span>
                                <span id="priceAmount" class="h5 mb-0">₱<?php echo $display_price; ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!$is_inquire && (!empty($variant_options_text) || !empty($variant_map))): ?>
                            <div id="variantBlock" class="mb-3">
                                <label class="form-label" style="color:#636363!important">Choose Option</label>
                                <div class="d-flex align-items-center gap-2">
                                    <select id="variantSelect" class="form-select form-select-sm">
                                        <option value="" selected>Choose an option</option>
                                        <?php
                                        $opts = [];
                                        if (!empty($variant_options_text)) {
                                            $opts = array_values(array_filter(array_map('trim', explode(' | ', $variant_options_text))));
                                        } elseif (!empty($variant_map)) {
                                            $opts = array_keys($variant_map);
                                        }
                                        foreach ($opts as $i => $opt):
                                            $vprice = isset($variant_map[$opt]) ? (float)$variant_map[$opt] : $base_price;
                                        ?>
                                            <option value="<?php echo htmlspecialchars($opt); ?>" data-price="<?php echo htmlspecialchars($vprice); ?>">
                                                <?php echo htmlspecialchars($opt); ?> - ₱<?php echo number_format($vprice, 2); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" id="clearVariantBtn" class="btn btn-outline-secondary btn-sm d-none" title="Clear selection" aria-label="Clear selection">&times;</button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!$is_inquire): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="input-group" style="width: 150px;">
                                <button class="btn btn-outline-secondary" type="button" id="decQty">-</button>
                                <input type="number" class="form-control text-center" id="qty" value="1" min="1" max="99">
                                <button class="btn btn-outline-secondary" type="button" id="incQty">+</button>
                            </div>
                            <button id="addToCartBtn" class="btn btn-primary">
                                <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                            </button>
                        </div>
                        <div id="variantError" class="alert alert-warning py-2 d-none"><i class="fas fa-exclamation-triangle me-1"></i>Please select an option.</div>
                        <?php else: ?>
                            <a class="btn btn-primary" href="https://web.facebook.com/webtekincadvancetechnologyandsolution?is-descendent-of-single-product-block=false&_rdc=1&_rdr#" target="_blank" rel="noopener noreferrer">Inquire Now</a>
                        <?php endif; ?>

                        <hr>
                        <div>
                            <h5 id="productDescriptionTitle" class="mb-3">Product Description</h5>
                            <div class="product-description">
                                <?php
                                $rawDesc = $product['description'] ?? '';
                                $allowedTags = '<p><br><strong><b><em><ul><ol><li><h1><h2><h3><h4><h5><h6>';
                                echo $rawDesc ? strip_tags($rawDesc, $allowedTags) : '<p>No description available.</p>';
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <aside class="related-sidebar">
                    <h5 class="mb-3">Related Products</h5>
                    <?php if (empty($related)): ?>
                        <p class="text-muted small">No related products found.</p>
                    <?php else: ?>
                        <div class="related-list">
                        <?php foreach ($related as $rp): 
                            $rimages = [];
                            $rpath = $rp['image_path'] ?? '';
                            $dec = json_decode($rpath, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($dec)) { $rimages = $dec; } else { $rimages = [$rpath]; }
                            $rimg = $rimages[0] ?: 'IMG2/default-product.svg';
                            $rinquire = isset($rp['inquire']) && ($rp['inquire'] === 1 || $rp['inquire'] === '1' || strtolower((string)$rp['inquire']) === 'active');
                            $rdisplay = '';
                            if ($rinquire) {
                                $rdisplay = 'For Inquiry';
                            } else {
                                $rprice = (float)($rp['price'] ?? 0);
                                $rvraw = trim((string)($rp['variant_prices'] ?? ''));
                                if ($rvraw !== '') {
                                    $rv = json_decode($rvraw, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($rv) && !empty($rv)) {
                                        $vals = array_map(function($p){return (float)$p;}, array_values($rv));
                                        $minv = min($vals); $maxv = max($vals);
                                        $rdisplay = $minv === $maxv ? number_format($minv,2) : number_format($minv,2).' - '.number_format($maxv,2);
                                    } else {
                                        $rdisplay = number_format($rprice,2);
                                    }
                                } else {
                                    $rdisplay = number_format($rprice,2);
                                }
                            }
                        ?>
                            <a class="related-item text-decoration-none" href="product.php?id=<?php echo (int)$rp['id']; ?>">
                                <img src="<?php echo htmlspecialchars($rimg); ?>" alt="<?php echo htmlspecialchars($rp['name']); ?>" onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                                <div class="ri-body">
                                    <h6 class="ri-title text-dark"><?php echo htmlspecialchars($rp['name']); ?></h6>
                                    <div class="ri-meta"><?php echo !empty($rp['category']) ? htmlspecialchars($rp['category']) : '&nbsp;'; ?></div>
                                    <div class="ri-price"><?php echo $rinquire ? 'For Inquiry' : '₱'.$rdisplay; ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php 
                        $catParam = !empty($product['category']) ? ('?category=' . urlencode($product['category'])) : '';
                    ?>
                    <a href="SHOP.php<?php echo $catParam; ?>" class="btn btn-primary w-100 mt-3">View All</a>
                </aside>
            </div>
        </div>
    </div>

    <!-- Image Modal Gallery -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-body p-0 position-relative">
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                    <div id="imageCarousel" class="carousel slide" data-bs-ride="false">
                        <div class="carousel-inner">
                            <?php foreach ($images as $idx => $img): ?>
                                <div class="carousel-item <?php echo $idx===0 ? 'active' : ''; ?>">
                                    <img src="<?php echo htmlspecialchars($img); ?>" class="d-block w-100" alt="image-<?php echo $idx; ?>" onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if (count($images) > 1): ?>
                    <div class="modal-thumbs py-3 text-center">
                        <div class="d-inline-flex gap-2 flex-wrap justify-content-center">
                            <?php foreach ($images as $tidx => $timg): ?>
                                <img src="<?php echo htmlspecialchars($timg); ?>" alt="thumb-<?php echo $tidx; ?>" class="modal-thumb <?php echo $tidx===0?'active':''; ?>" data-index="<?php echo $tidx; ?>" onerror="this.onerror=null; this.src='IMG2/default-product.svg';">
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'components/chatbot.php'; ?>
    <?php include 'components/footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <script src="js/feedback.js"></script>

    <!-- Back to Top (match SHOP.php) -->
    <a href="#" class="btn btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Thumbnails
            document.querySelectorAll('.thumb').forEach(t => {
                t.addEventListener('click', function(){
                    const src = this.getAttribute('data-src');
                    const main = document.getElementById('mainImage');
                    if (src && main) { main.src = src; }
                    document.querySelectorAll('.thumb').forEach(th => th.classList.remove('active'));
                    this.classList.add('active');
                });
            });

            // Variant selection (dropdown)
            const variantSelect = document.getElementById('variantSelect');
            const clearVariantBtn = document.getElementById('clearVariantBtn');
            if (variantSelect) {
                const priceAmountEl = document.getElementById('priceAmount');
                const baseName = <?php echo json_encode($product['name']); ?>;
                const defaultDisplayPrice = <?php echo json_encode($display_price); ?>; // could be range or base
                // On load, update price with first selection
                const updatePriceFromSelect = () => {
                    const sel = variantSelect.options[variantSelect.selectedIndex];
                    const p = parseFloat(sel?.dataset?.price || '');
                    if (!isNaN(p) && priceAmountEl) {
                        priceAmountEl.textContent = `₱${p.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                        clearVariantBtn && clearVariantBtn.classList.remove('d-none');
                    } else {
                        // Reset to default display price (range or base)
                        if (priceAmountEl) priceAmountEl.textContent = `₱${defaultDisplayPrice}`;
                        clearVariantBtn && clearVariantBtn.classList.add('d-none');
                    }
                    document.getElementById('variantError')?.classList.add('d-none');
                };
                variantSelect.addEventListener('change', updatePriceFromSelect);
                updatePriceFromSelect();

                // Clear button: deselect variant and reset price
                clearVariantBtn && clearVariantBtn.addEventListener('click', () => {
                    variantSelect.value = '';
                    updatePriceFromSelect();
                });
            }

            // Quantity controls
            const qty = document.getElementById('qty');
            document.getElementById('decQty')?.addEventListener('click', () => { const v = parseInt(qty.value||'1'); if (v>1) qty.value = v-1; });
            document.getElementById('incQty')?.addEventListener('click', () => { const v = parseInt(qty.value||'1'); if (v<99) qty.value = v+1; });

            // Add to cart
            document.getElementById('addToCartBtn')?.addEventListener('click', async function(){
                // Determine selected variant from dropdown if present
                let selectedVariant = '';
                if (variantSelect) {
                    selectedVariant = variantSelect.value || '';
                }
                const requiresVariant = !!variantSelect;
                if (requiresVariant && !selectedVariant) {
                    document.getElementById('variantError')?.classList.remove('d-none');
                    return;
                }

                const payload = new FormData();
                payload.append('action', 'add_to_cart');
                payload.append('product_id', '<?php echo (int)$product['id']; ?>');
                payload.append('quantity', document.getElementById('qty').value || '1');
                if (selectedVariant) { payload.append('variant', selectedVariant); }

                try {
                    this.classList.add('disabled');
                    const icon = this.querySelector('i');
                    if (icon) { icon.classList.remove('fa-shopping-cart'); icon.classList.add('fa-spinner','fa-spin'); }
                    const resp = await fetch('ajax/cart_operations.php', { method: 'POST', body: payload });
                    const data = await resp.json();
                    if (data.success) {
                        const prodName = <?php echo json_encode($product['name']); ?>;
                        const vText = selectedVariant ? ` (${selectedVariant})` : '';
                        showToast(`${prodName}${vText} added to cart.`, 'success');
                        if (window.cart && typeof window.cart.loadCartFromServer === 'function') {
                            await window.cart.loadCartFromServer();
                            window.cart.updateCartUI && window.cart.updateCartUI();
                        }
                    } else {
                        throw new Error(data.error || 'Add to cart failed');
                    }
                } catch (e) {
                    console.error(e);
                    showToast('Failed to add to cart', 'danger');
                } finally {
                    this.classList.remove('disabled');
                    const icon = this.querySelector('i');
                    if (icon) { icon.classList.remove('fa-spinner','fa-spin'); icon.classList.add('fa-shopping-cart'); }
                }
            });

            function showToast(message, type) {
                const toast = document.createElement('div');
                toast.className = `alert alert-${type||'info'} position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; opacity:0; transition: all .3s ease;';
                toast.innerHTML = `${message} <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>`;
                document.body.appendChild(toast);
                setTimeout(()=>toast.style.opacity='1',50);
                setTimeout(()=>{ toast.style.opacity='0'; setTimeout(()=>toast.remove(),300); }, 3000);
            }
        });
    </script>
    <script>
        // Separate handler to wire up modal gallery without touching existing logic
        document.addEventListener('DOMContentLoaded', function() {
            const mainImg = document.getElementById('mainImage');
            const modalEl = document.getElementById('imageModal');
            const carouselEl = document.getElementById('imageCarousel');
            if (!mainImg || !modalEl || !carouselEl) return;

            const openModalAt = (index) => {
                let carousel = bootstrap.Carousel.getInstance(carouselEl);
                if (!carousel) {
                    carousel = new bootstrap.Carousel(carouselEl, { interval: false, ride: false, wrap: true });
                }
                try { carousel.to(index || 0); } catch (e) {}
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
                setActiveThumb(index || 0);
            };

            mainImg.addEventListener('click', () => {
                const thumbs = Array.from(document.querySelectorAll('.thumb'));
                let idx = thumbs.findIndex(t => t.classList.contains('active'));
                if (idx < 0) idx = 0;
                openModalAt(idx);
            });

            // Optional: double-click a thumbnail to open modal at that image
            document.querySelectorAll('.thumb').forEach((t, i) => {
                t.addEventListener('dblclick', () => openModalAt(i));
            });

            // Modal thumbs interaction and syncing
            const setActiveThumb = (i) => {
                document.querySelectorAll('#imageModal .modal-thumb').forEach((mt, mi) => {
                    if (mi === i) mt.classList.add('active'); else mt.classList.remove('active');
                });
            };
            document.querySelectorAll('#imageModal .modal-thumb').forEach((mt) => {
                mt.addEventListener('click', () => {
                    const i = parseInt(mt.getAttribute('data-index')) || 0;
                    let carousel = bootstrap.Carousel.getInstance(carouselEl);
                    if (!carousel) {
                        carousel = new bootstrap.Carousel(carouselEl, { interval: false, ride: false, wrap: true });
                    }
                    try { carousel.to(i); } catch(e) {}
                    setActiveThumb(i);
                });
            });
            carouselEl.addEventListener('slid.bs.carousel', (e) => {
                const active = Array.from(carouselEl.querySelectorAll('.carousel-item')).findIndex(ci => ci.classList.contains('active'));
                if (active >= 0) setActiveThumb(active);
            });
        });
    </script>
</body>
</html>
