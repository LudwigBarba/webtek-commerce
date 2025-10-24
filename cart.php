<?php
require_once 'admin/config/dbcon.php';
session_start(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: homepage.php");
    exit();
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Shopping Cart - Kyusi Esports Community</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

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
        body {
            background-color: #f8f9fa;
            font-family: 'Roboto', sans-serif;
        }

        /* Floating alert container just below the sticky header */
        #floatingAlertContainer {
            position: fixed;
            right: 16px; /* right side of the screen */
            left: auto;
            transform: none;
            top: 80px; /* default, recalculated via JS */
            width: auto; /* shrink to content */
            max-width: 90vw; /* prevent overflow on small screens */
            z-index: 1080; /* above sticky header */
            display: none;
            pointer-events: none; /* clicks pass through except alerts */
            display: flex;
            flex-direction: column;
            align-items: flex-end; /* align alerts to the right */
            gap: 8px;
        }
        #floatingAlertContainer .alert {
            pointer-events: auto; /* allow dismiss button */
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            border-radius: 10px;
            margin: 0; /* spacing handled by container gap */
            width: -moz-fit-content;
            width: fit-content; /* content sized */
            max-width: 420px; /* keep readable line length */
        }

        .cart-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .cart-header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cart-items {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            transition: opacity 0.3s ease;
        }

        /* Selection checkboxes */
        .item-select {
            margin-right: 12px;
            display: flex;
            align-items: center;
        }
        .select-all-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .item-image:not([src*="default-product"]) {
            background-image: linear-gradient(45deg, #f8f9fa 25%, transparent 25%), 
                              linear-gradient(-45deg, #f8f9fa 25%, transparent 25%), 
                              linear-gradient(45deg, transparent 75%, #f8f9fa 75%), 
                              linear-gradient(-45deg, transparent 75%, #f8f9fa 75%);
            background-size: 8px 8px;
            background-position: 0 0, 0 4px, 4px -4px, -4px 0px;
        }

        .item-details {
            flex-grow: 1;
            margin-right: 20px;
        }

        .item-name {
            font-weight: 600;
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
        }

        .item-info {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .item-status {
            color: #ff6600;
            font-size: 12px;
            font-weight: 500;
        }

        .item-price {
            font-weight: 600;
            font-size: 16px;
            color: #333;
            min-width: 80px;
            text-align: right;
            margin-right: 20px;
        }

        .item-quantity {
            display: flex;
            align-items: center;
            margin-right: 20px;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #ddd;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
        }

        .quantity-btn:hover {
            background-color: #f8f9fa;
            border-color: #999;
        }

        .quantity-input {
            width: 50px;
            height: 32px;
            border: 1px solid #ddd;
            border-left: none;
            border-right: none;
            text-align: center;
            font-size: 14px;
        }

        .item-total {
            font-weight: 600;
            font-size: 16px;
            color: #333;
            min-width: 80px;
            text-align: right;
            margin-right: 10px;
        }

        .remove-btn {
            background: none;
            border: none;
            color: #dc3545;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            transition: color 0.2s;
        }

        .remove-btn:hover {
            color: #a71e2a;
        }

        .cart-summary {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .summary-row.total {
            font-size: 18px;
            font-weight: 600;
            border-top: 1px solid #e9ecef;
            padding-top: 15px;
            margin-top: 15px;
        }

        .coupon-section {
            margin: 15px 0;
            padding: 15px 0;
            border-top: 1px solid #e9ecef;
            border-bottom: 1px solid #e9ecef;
        }

        .coupon-input {
            border: 1px solid #ddd;
            padding: 8px 12px;
            border-radius: 4px;
            margin-right: 10px;
        }

        .coupon-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .checkout-btn {
            width: 100%;
            background: #000;
            color: white;
            border: none;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 15px;
        }

        .checkout-btn:hover {
            background: #333;
        }

        .shipping-info {
            background: #e7f5e7;
            color: #28a745;
            padding: 10px;
            border-radius: 4px;
            font-size: 12px;
            margin-top: 10px;
            display: flex;
            align-items: center;
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .continue-shopping {
            background: #007bff;
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .cart-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .item-image {
                width: 60px;
                height: 60px;
                margin-bottom: 10px;
            }

            .item-details {
                margin-right: 0;
                margin-bottom: 10px;
            }

            .cart-item-actions {
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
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

    <!-- Floating alerts (appears under the header, not inside page flow) -->
    <div id="floatingAlertContainer" aria-live="polite" aria-atomic="true"></div>

    <!-- Cart Content -->
    <div class="container-fluid py-5">
        <div class="cart-container">
            <!-- Cart Header -->
            <div class="cart-header d-flex justify-content-between align-items-center">
                <h2 style="color: black;" class="mb-0">Your Cart (<span id="cartItemCount">0</span> items)</h2>
                <div class="form-check m-0 select-all-container">
                    <input class="form-check-input" type="checkbox" id="selectAll" checked>
                    <label class="form-check-label" for="selectAll">Select all</label>
                </div>
            </div>

            <!-- Cart Items -->
            <div class="cart-items" id="cartItemsSection">
                <!-- Items will be loaded here by JavaScript -->
            </div>

            <!-- Cart Summary -->
            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="cartSubtotal">₱0.00</span>
                </div>
                <div class="summary-row">
                    <span>Sales Tax:</span>
                    <span id="cartTax">₱0.00</span>
                </div>

                <!-- <div class="coupon-section">
                    <label for="couponCode" style="display: block; margin-bottom: 5px; font-size: 14px;">Coupon Code:</label>
                    <div class="d-flex">
                        <input type="text" id="couponCode" class="coupon-input flex-grow-1" placeholder="Enter coupon code">
                        <button class="coupon-btn" onclick="applyCoupon()">Add Coupon</button>
                    </div>
                </div> -->

                <div class="summary-row total">
                    <span>Grand Total:</span>
                    <span id="cartGrandTotal">₱0.00</span>
                </div>

                <!-- <div class="shipping-info">
                    <i class="fas fa-truck me-2"></i>
                    <span>Congrats, you're eligible for <strong>Free Shipping</strong></span>
                </div> -->

                <button class="checkout-btn" onclick="proceedToCheckout()">
                    Check out
                </button>
            </div>
        </div>
    </div>

    <!-- Empty Cart Template (Hidden) -->
    <div class="empty-cart d-none" id="emptyCartTemplate">
        <i class="fas fa-shopping-cart"></i>
        <h4>Your cart is empty</h4>
        <p class="text-muted">Looks like you haven't added anything to your cart yet.</p>
    <a href="SHOP.php" class="continue-shopping">Continue Shopping</a>
    </div>

        <!-- Footer -->
        <?php include 'components/footer.php'; ?>
        <?php include 'components/feedback-modal.php'; ?>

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
    <script src="js/cart.js"></script>
    <script src="js/feedback.js"></script>

    <!-- Load confirmation modal AFTER Bootstrap JS so it can initialize properly -->
    <?php include 'components/confirmation-modal.php'; ?>

    <script>
        // Cart page specific functionality
        class CartPage {
            constructor() {
                this.taxRate = 0.10; // 10% tax rate
                this.cartItems = [];
                this.isLoading = false;
                this.selectedIds = new Set();
                this.init();
            }

            async init() {
                await this.loadCartFromDatabase();
                this.bindEvents();
            }

            async loadCartFromDatabase() {
                if (this.isLoading) return;
                
                try {
                    this.isLoading = true;
                    const response = await fetch('ajax/cart_operations.php?action=get_cart');
                    const data = await response.json();
                    
                    if (data.success) {
                        this.cartItems = data.cart_items || [];
                        this.initializeSelection();
                        this.renderCartItems();
                        this.updateSummary();
                    } else {
                        console.error('Failed to load cart:', data.error);
                        this.showEmptyCart();
                    }
                } catch (error) {
                    console.error('Error loading cart:', error);
                    this.showEmptyCart();
                } finally {
                    this.isLoading = false;
                }
            }

            bindEvents() {
                // Delegate clicks to support icon inside buttons
                document.addEventListener('click', async (e) => {
                    const removeBtn = e.target.closest('.remove-item');
                    if (removeBtn) {
                        e.preventDefault();
                        const cartId = removeBtn.dataset.cartId;
                        await this.removeFromCart(cartId);
                        return;
                    }

                    // Quantity buttons
                    const incBtn = e.target.closest('.quantity-increase');
                    if (incBtn) {
                        e.preventDefault();
                        const cartId = incBtn.dataset.cartId;
                        const currentQty = parseInt(incBtn.closest('.item-quantity').querySelector('.quantity-display').textContent);
                        await this.updateQuantity(cartId, currentQty + 1);
                        return;
                    }

                    const decBtn = e.target.closest('.quantity-decrease');
                    if (decBtn) {
                        e.preventDefault();
                        const cartId = decBtn.dataset.cartId;
                        const currentQty = parseInt(decBtn.closest('.item-quantity').querySelector('.quantity-display').textContent);
                        if (currentQty > 1) {
                            await this.updateQuantity(cartId, currentQty - 1);
                        }
                    }
                });

                // Handle selection changes (per-item and select-all)
                document.addEventListener('change', (e) => {
                    const itemCheckbox = e.target.closest('.select-item');
                    if (itemCheckbox) {
                        const cartId = String(itemCheckbox.dataset.cartId);
                        if (itemCheckbox.checked) {
                            this.selectedIds.add(cartId);
                        } else {
                            this.selectedIds.delete(cartId);
                        }
                        this.updateSelectAllState();
                        this.updateSummary();
                        return;
                    }

                    if (e.target && e.target.id === 'selectAll') {
                        const checked = e.target.checked;
                        if (checked) {
                            this.cartItems.forEach(i => this.selectedIds.add(String(i.cart_id)));
                        } else {
                            this.selectedIds.clear();
                        }
                        // Reflect to visible checkboxes without full re-render
                        document.querySelectorAll('.select-item').forEach(cb => cb.checked = checked);
                        this.updateSelectAllState();
                        this.updateSummary();
                    }
                });
            }

            renderCartItems() {
                const cartSection = document.getElementById('cartItemsSection');
                const itemCount = document.getElementById('cartItemCount');

                if (this.cartItems.length === 0) {
                    this.showEmptyCart();
                    return;
                }

                // Update item count
                const totalItems = this.cartItems.reduce((sum, item) => sum + parseInt(item.quantity), 0);
                itemCount.textContent = totalItems;

                // Also update header cart elements
                this.updateHeaderCart(totalItems);

                // Handle image paths (JSON or string)
                const getMainImage = (imagePath) => {
                    try {
                        const images = JSON.parse(imagePath);
                        return Array.isArray(images) ? images[0] : imagePath;
                    } catch {
                        return imagePath || 'IMG2/default-product.svg';
                    }
                };

                // Generate cart items HTML
                cartSection.innerHTML = this.cartItems.map(item => {
                    const mainImage = getMainImage(item.image_path);
                    const unitPrice = parseFloat((item.unit_price !== undefined && item.unit_price !== null) ? item.unit_price : item.price);
                    const itemTotal = parseFloat(item.item_total || (unitPrice * item.quantity));
                    
                    return `
                        <div class="cart-item" data-cart-id="${item.cart_id}">
                            <div class="item-select form-check">
                                <input class="form-check-input select-item" type="checkbox" data-cart-id="${item.cart_id}" ${this.selectedIds.has(String(item.cart_id)) ? 'checked' : ''} />
                            </div>
                            <img src="${mainImage}" alt="${this.escapeHtml(item.name)}" class="item-image" 
                                 onerror="this.onerror=null; this.src='IMG2/default-product.svg';" 
                                 onload="this.style.opacity='1';" 
                                 style="opacity:0; transition: opacity 0.3s ease;">
                            <div class="item-details">
                                <div class="item-name">${this.escapeHtml(item.name)}</div>
                                ${item.variant ? `<div class="item-info text-muted">Variant: ${this.escapeHtml(item.variant)}</div>` : ''}
                                ${item.category ? `<div class="item-info text-muted">Category: ${this.escapeHtml(item.category)}</div>` : ''}
                                <div class="item-status">Ready to ship</div>
                            </div>
                            <div class="item-price">₱${unitPrice.toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                            <div class="item-quantity">
                                <button class="quantity-btn quantity-decrease" data-cart-id="${item.cart_id}" ${item.quantity <= 1 ? 'disabled' : ''}>-</button>
                                <span class="quantity-display">${item.quantity}</span>
                                <button class="quantity-btn quantity-increase" data-cart-id="${item.cart_id}">+</button>
                            </div>
                            <div class="item-total">₱${itemTotal.toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                            <button class="remove-btn remove-item" data-cart-id="${item.cart_id}" title="Remove item">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                }).join('');

                // Show summary section
                document.querySelector('.cart-summary').style.display = 'block';
                this.updateSelectAllState();
            }

            updateHeaderCart(totalItems = null, totalAmount = null) {
                // Update header cart badge
                const cartBadge = document.querySelector('.cart-badge');
                if (cartBadge) {
                    if (totalItems === null) {
                        totalItems = this.cartItems.reduce((sum, item) => sum + parseInt(item.quantity), 0);
                    }
                    
                    if (totalItems > 0) {
                        cartBadge.textContent = totalItems;
                        cartBadge.classList.add('show');
                        cartBadge.style.display = 'flex';
                    } else {
                        cartBadge.classList.remove('show');
                        cartBadge.style.display = 'none';
                    }
                }

                // Update header cart count in dropdown
                const headerCartCount = document.querySelector('#headerCartItemCount');
                if (headerCartCount) {
                    headerCartCount.textContent = totalItems || 0;
                }

                // Update header cart total
                const headerCartTotal = document.querySelector('#cartTotal');
                if (headerCartTotal) {
                    if (totalAmount === null) {
                        totalAmount = this.cartItems.reduce((sum, item) => {
                            const unitPrice = parseFloat((item.unit_price !== undefined && item.unit_price !== null) ? item.unit_price : item.price);
                            return sum + parseFloat(item.item_total || (unitPrice * item.quantity));
                        }, 0);
                    }
                    headerCartTotal.textContent = `₱${totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                }
            }

            updateSummary() {
                // Calculate only for selected items
                const selectedItems = this.getSelectedItems();
                let subtotal = 0;
                if (selectedItems.length > 0) {
                    subtotal = selectedItems.reduce((sum, item) => {
                        const unitPrice = parseFloat((item.unit_price !== undefined && item.unit_price !== null) ? item.unit_price : item.price);
                        return sum + parseFloat(item.item_total || (unitPrice * item.quantity));
                    }, 0);
                }
                const tax = subtotal * this.taxRate;
                const grandTotal = subtotal + tax;

                document.getElementById('cartSubtotal').textContent = `₱${subtotal.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                document.getElementById('cartTax').textContent = `₱${tax.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                document.getElementById('cartGrandTotal').textContent = `₱${grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2})}`;

                // Disable checkout if nothing selected
                const checkoutBtn = document.querySelector('.checkout-btn');
                if (checkoutBtn) {
                    checkoutBtn.disabled = selectedItems.length === 0;
                }
            }

            async updateQuantity(cartId, newQuantity) {
                if (this.isLoading || newQuantity < 1) return;

                try {
                    this.isLoading = true;
                    
                    const formData = new FormData();
                    formData.append('action', 'update_quantity');
                    formData.append('cart_id', cartId);
                    formData.append('quantity', newQuantity);

                    const response = await fetch('ajax/cart_operations.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        // Update local data (respect variant-aware unit price)
                        const item = this.cartItems.find(item => item.cart_id == cartId);
                        if (item) {
                            item.quantity = newQuantity;
                            const unitPrice = parseFloat((item.unit_price !== undefined && item.unit_price !== null) ? item.unit_price : item.price);
                            item.item_total = unitPrice * newQuantity;
                        }
                        
                        // Re-render
                        this.renderCartItems();
                        this.updateSummary();
                        
                        // Update header cart if available
                        if (window.cart) {
                            await window.cart.loadCartFromServer();
                            window.cart.updateCartUI();
                        }
                    } else {
                        throw new Error(data.error || 'Failed to update quantity');
                    }
                } catch (error) {
                    console.error('Error updating quantity:', error);
                } finally {
                    this.isLoading = false;
                }
            }

            async removeFromCart(cartId) {
                // Use a proper confirmation modal instead of native alert/confirm
                if (typeof window.showConfirmation === 'function') {
                    window.showConfirmation({
                        title: 'Remove item',
                        message: 'Are you sure you want to remove this item from your cart?',
                        subtext: 'This action cannot be undone.',
                        confirmText: 'Remove',
                        confirmClass: 'btn-danger',
                        icon: 'fas fa-trash-alt text-danger',
                        onConfirm: async () => {
                            try {
                                this.isLoading = true;

                                const formData = new FormData();
                                formData.append('action', 'remove_from_cart');
                                formData.append('cart_id', cartId);

                                const response = await fetch('ajax/cart_operations.php', {
                                    method: 'POST',
                                    body: formData
                                });

                                const data = await response.json();

                                if (data.success) {
                                    // Remove from local data
                                    this.cartItems = this.cartItems.filter(item => item.cart_id != cartId);
                                    this.selectedIds.delete(String(cartId));

                                    // Re-render
                                    if (this.cartItems.length === 0) {
                                        this.showEmptyCart();
                                    } else {
                                        this.renderCartItems();
                                        this.updateSummary();
                                    }

                                    // Update header cart if available
                                    if (window.cart) {
                                        await window.cart.loadCartFromServer();
                                        window.cart.updateCartUI();
                                    }

                                    this.showToast('Item removed from cart', 'success');
                                } else {
                                    throw new Error(data.error || 'Failed to remove item');
                                }
                            } catch (error) {
                                console.error('Error removing item:', error);
                                this.showToast('Failed to remove item', 'error');
                            } finally {
                                this.isLoading = false;
                            }
                        }
                    });
                } else {
                    // Fallback to confirm if modal isn't available for some reason
                    if (!confirm('Are you sure you want to remove this item from your cart?')) return;
                    try {
                        this.isLoading = true;
                        const formData = new FormData();
                        formData.append('action', 'remove_from_cart');
                        formData.append('cart_id', cartId);
                        const response = await fetch('ajax/cart_operations.php', { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) {
                            this.cartItems = this.cartItems.filter(item => item.cart_id != cartId);
                            this.selectedIds.delete(String(cartId));
                            if (this.cartItems.length === 0) { this.showEmptyCart(); } else { this.renderCartItems(); this.updateSummary(); }
                            if (window.cart) { await window.cart.loadCartFromServer(); window.cart.updateCartUI(); }
                            this.showToast('Item removed from cart', 'success');
                        } else {
                            throw new Error(data.error || 'Failed to remove item');
                        }
                    } catch (error) {
                        console.error('Error removing item:', error);
                        this.showToast('Failed to remove item', 'error');
                    } finally {
                        this.isLoading = false;
                    }
                }
            }

            showEmptyCart() {
                const cartSection = document.getElementById('cartItemsSection');
                const emptyTemplate = document.getElementById('emptyCartTemplate');
                cartSection.innerHTML = emptyTemplate.innerHTML;
                
                // Hide summary section
                document.querySelector('.cart-summary').style.display = 'none';
                document.getElementById('cartItemCount').textContent = '0';
                
                // Update header cart to show empty state
                this.updateHeaderCart(0, 0);
                this.selectedIds.clear();
            }

            showToast(message, type = 'info') {
                const container = document.getElementById('floatingAlertContainer');
                if (!container) return;

                const typeClass = type === 'error' ? 'danger' : type; // map error -> danger
                const icon = type === 'success' ? 'fa-check-circle' :
                             type === 'error' ? 'fa-exclamation-circle' :
                             'fa-info-circle';

                const alert = document.createElement('div');
                alert.className = `alert alert-${typeClass} alert-dismissible fade`;
                alert.setAttribute('role', 'alert');
                alert.innerHTML = `
                    <i class="fas ${icon} me-2"></i>
                    <span>${message}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                `;

                container.style.display = 'block';
                container.appendChild(alert);

                // Trigger fade-in
                requestAnimationFrame(() => alert.classList.add('show'));

                // Auto-dismiss after 2 seconds
                setTimeout(() => {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                    setTimeout(() => {
                        if (!container.querySelector('.alert')) {
                            container.style.display = 'none';
                        }
                    }, 300);
                }, 2000);
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text || '';
                return div.innerHTML;
            }

            // Selection helpers
            initializeSelection() {
                const currentIds = new Set((this.cartItems || []).map(i => String(i.cart_id)));
                if (this.selectedIds.size === 0) {
                    currentIds.forEach(id => this.selectedIds.add(id));
                } else {
                    // Drop selections that no longer exist
                    Array.from(this.selectedIds).forEach(id => {
                        if (!currentIds.has(id)) this.selectedIds.delete(id);
                    });
                    // Auto-select any brand new items
                    currentIds.forEach(id => { if (!this.selectedIds.has(id)) this.selectedIds.add(id); });
                }
                this.updateSelectAllState();
            }

            getSelectedItems() {
                return (this.cartItems || []).filter(i => this.selectedIds.has(String(i.cart_id)));
            }

            updateSelectAllState() {
                const selectAll = document.getElementById('selectAll');
                if (!selectAll) return;
                const total = this.cartItems.length;
                const selected = this.selectedIds.size;
                if (total === 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                    return;
                }
                if (selected === 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                } else if (selected === total) {
                    selectAll.checked = true;
                    selectAll.indeterminate = false;
                } else {
                    selectAll.checked = false;
                    selectAll.indeterminate = true;
                }
            }
        }

        // Global functions
        function applyCoupon() {
            const couponCode = document.getElementById('couponCode').value.trim();
            if (couponCode) {
                // Simulate coupon application
                alert(`Coupon "${couponCode}" applied! (This is a demo)`);
            } else {
                alert('Please enter a coupon code');
            }
        }

        function proceedToCheckout() {
            if (!window.cartPage) return;

            const selectedItems = window.cartPage.getSelectedItems();
            if (selectedItems.length === 0) {
                alert('Please select at least one item to proceed to checkout.');
                return;
            }

            const taxRate = window.cartPage.taxRate;
            const subtotal = selectedItems.reduce((sum, item) => {
                const unitPrice = parseFloat((item.unit_price !== undefined && item.unit_price !== null) ? item.unit_price : item.price);
                return sum + parseFloat(item.item_total || (unitPrice * item.quantity));
            }, 0);
            const tax = subtotal * taxRate;
            const grandTotal = subtotal + tax;

            // Store checkout data in sessionStorage for payment page (selected items only)
            sessionStorage.setItem('checkoutTotals', JSON.stringify({
                subtotal,
                tax,
                taxRate,
                grandTotal,
                timestamp: Date.now(),
                items: selectedItems
            }));

            window.location.href = 'payment.php';
        }

        // Initialize cart page when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Position floating alerts directly under the header (sticky or static)
            const positionAlerts = () => {
                const header = document.querySelector('nav.navbar');
                const container = document.getElementById('floatingAlertContainer');
                if (header && container) {
                    const height = header.getBoundingClientRect().height || 64;
                    container.style.top = (height + 8) + 'px';
                }
            };
            positionAlerts();
            window.addEventListener('resize', positionAlerts);

            window.cartPage = new CartPage();
        });
    </script>
</body>
</html>