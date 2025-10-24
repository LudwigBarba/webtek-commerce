// Enhanced Dynamic Shopping Cart Functionality
class ShoppingCart {
    constructor() {
        this.items = [];
        this.isLoading = false;
        this.cartSummary = { total_items: 0, total_amount: 0 };
        this.init();
    }

    async init() {
        await this.loadCartFromServer();
        this.bindEvents();
        this.updateCartUI();
        // Ensure the header badge is synced even if another op is in progress
        this.refreshCartBadge().catch(()=>{});
        // Render mini-cart if present in header
        this.renderMiniCart();
    }

    bindEvents() {
        // Add to cart buttons (bubble phase)
        const bubbleHandler = async (e) => {
            const btn = e.target.closest && e.target.closest('.add-to-cart-btn');
            if (!btn) return;
            // allow other handlers to run but prevent default navigation when appropriate
            e.preventDefault();
            // Delegate to common processor
            await this._processAddToCartClick(btn, e);
        };
        document.addEventListener('click', bubbleHandler);

        // Also add a capture-phase listener to catch clicks before Bootstrap may stop propagation
        const captureHandler = async (e) => {
            const btn = e.target.closest && e.target.closest('.add-to-cart-btn');
            if (!btn) return;
            // If bubble handler will handle it, don't duplicate — we use a data flag on the element
            if (btn.__cartHandlerProcessing) return;
            // Prevent navigation/other default actions
            try {
                e.preventDefault();
            } catch (err) {}
            await this._processAddToCartClick(btn, e);
        };
        document.addEventListener('click', captureHandler, true);

        // Pointerdown capture fallback (runs even earlier than click)
        const pointerCapture = async (e) => {
            const btn = e.target.closest && e.target.closest('.add-to-cart-btn');
            if (!btn) return;
            if (btn.__cartHandlerProcessing) return;
            try { e.preventDefault(); } catch(_){}
            await this._processAddToCartClick(btn, e);
        };
        document.addEventListener('pointerdown', pointerCapture, true);
        this._cartPointerCapture = pointerCapture;

        // Expose handlers so they can be removed in future if needed
        this._cartBubbleHandler = bubbleHandler;
        this._cartCaptureHandler = captureHandler;

        // Guard against duplicate rapid clicks (2s throttle per button)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest && e.target.closest('.add-to-cart-btn');
            if (!btn) return;
            const now = Date.now();
            const last = btn.__lastClickTs || 0;
            if (now - last < 600) {
                e.preventDefault();
                e.stopPropagation?.();
                if (window.__WEBTEK__?.debugCart) console.debug('[cart] Throttled double click');
            } else {
                btn.__lastClickTs = now;
            }
        }, true);

        // Clear cart button (only if it exists on cart page)
        const clearCartBtn = document.getElementById('clearCartBtn');
        if (clearCartBtn) {
            clearCartBtn.addEventListener('click', async () => {
                if (confirm('Are you sure you want to clear your cart?')) {
                    await this.clearCart();
                }
            });
        }

        // Live update mini-cart on open
        const cartToggle = document.getElementById('cartToggle');
        const cartDropdown = document.getElementById('cartDropdown');
        if (cartToggle && cartDropdown) {
            cartToggle.addEventListener('click', async () => {
                await this.loadCartFromServer(true);
                this.renderMiniCart();
            });
        }
    }

    // Shared logic to process an add-to-cart click. Uses an element flag to avoid double-processing.
    async _processAddToCartClick(button, event) {
        // Avoid double-processing the same element
        if (button.__cartHandlerProcessing) return;
        button.__cartHandlerProcessing = true;
        try {
            // Check if this is from the variant modal or direct add
            if (button.id === 'addToCartFromModal') {
                return;
            }

            // Check for variants
            const variantOptions = button.dataset.variantOptions;
            if (variantOptions && variantOptions.trim() !== '') {
                // Will be handled by modal logic in page script
                return;
            }

            // Direct add to cart for products without variants
            const productData = this.getProductDataFromButton(button);
            await this.addToCart(productData, button);
        } catch (err) {
            console.error('Error processing add-to-cart click:', err);
        } finally {
            // allow a short cooldown before clearing the flag to avoid accidental double clicks
            setTimeout(() => { try { delete button.__cartHandlerProcessing; } catch(e){} }, 300);
        }
    }

    async loadCartFromServer(force = false) {
        if (this.isLoading && !force) return;
        
        try {
            this.isLoading = true;
            const base = window.__BASE_PATH__ || '';
            const response = await fetch(`${base}ajax/cart_operations.php?action=get_cart&ts=${Date.now()}` , { cache: 'no-store' });
            const data = await response.json();
            
            if (data.success) {
                this.items = data.cart_items || [];
                this.cartSummary = data.summary || { total_items: 0, total_amount: 0 };
                if (window.__WEBTEK__?.debugCart) console.debug('[cart] Loaded items:', this.items, this.cartSummary);
            } else {
                console.error('Failed to load cart:', data.error);
                this.items = [];
                this.cartSummary = { total_items: 0, total_amount: 0 };
            }
        } catch (error) {
            console.error('Error loading cart:', error);
            this.items = [];
            this.cartSummary = { total_items: 0, total_amount: 0 };
        } finally {
            this.isLoading = false;
        }
    }

    // Render the mini-cart dropdown if the container exists
    renderMiniCart() {
        const listEl = document.getElementById('minicartItems');
        const totalEl = document.getElementById('minicartTotal');
        if (!listEl || !totalEl) return;

        const items = this.items || [];
        if (items.length === 0) {
            listEl.innerHTML = '<div class="p-3 text-muted small">Your cart is empty.</div>';
            totalEl.textContent = '₱0.00';
            return;
        }

        const escape = (s) => this.escapeHtml(String(s ?? ''));
        const base = window.__BASE_PATH__ || '';
        const resolveImage = (raw) => {
            let p = raw;
            if (!p) return `${base}IMG2/default-product.svg`;
            if (Array.isArray(p)) {
                p = p[0] || '';
            } else if (typeof p === 'string') {
                // Try to parse JSON string like '["path1","path2"]'
                const trimmed = p.trim();
                if ((trimmed.startsWith('[') && trimmed.endsWith(']')) || (trimmed.startsWith('{') && trimmed.endsWith('}'))) {
                    try {
                        const parsed = JSON.parse(trimmed);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            p = parsed[0];
                        } else if (parsed && typeof parsed === 'object' && parsed.main) {
                            p = parsed.main;
                        }
                    } catch(_) { /* keep original string */ }
                }
            }
            // Prefix base for relative paths
            const isAbsolute = /^https?:\/\//i.test(p) || p.startsWith('data:') || p.startsWith('blob:') || p.startsWith('/');
            return isAbsolute ? p : `${base}${p}`;
        };

        // Optional: skip re-render if nothing changed (avoid flicker)
        try {
            const key = JSON.stringify(items.map(i => ({ id: i.cart_id, q: i.quantity, v: i.variant, p: i.unit_price })));
            if (listEl.__lastKey === key) {
                // Only update total if needed
                const total = this.cartSummary?.formatted_total || (`₱${Number(this.cartSummary?.total_amount||0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`);
                totalEl.textContent = total;
                return;
            }
            listEl.__lastKey = key;
        } catch(_) {}

        listEl.innerHTML = items.map(it => {
            const img = resolveImage(it.image_path);
            const qty = parseInt(it.quantity) || 1;
            const price = it.formatted_unit_price || (`₱${Number(it.unit_price||0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`);
            const title = `${escape(it.name)}${it.variant ? ' ('+escape(it.variant)+')' : ''}`;
            return `
                <div class="minicart-item" data-cart-id="${escape(it.cart_id)}">
                    <img class="minicart-thumb" src="${escape(img)}" onerror="this.onerror=null; this.src='${base}IMG2/default-product.svg'" alt="${escape(it.name)}" />
                    <div class="minicart-body">
                        <p class="minicart-title">${title}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="minicart-meta">x${qty}</span>
                            <span class="minicart-price">${price}</span>
                        </div>
                    </div>
                    <button class="minicart-remove" title="Remove" aria-label="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }).join('');

        const total = this.cartSummary?.formatted_total || (`₱${Number(this.cartSummary?.total_amount||0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`);
        totalEl.textContent = total;

        // Wire up remove buttons
        listEl.querySelectorAll('.minicart-remove').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const parent = e.currentTarget.closest('.minicart-item');
                const id = parent?.getAttribute('data-cart-id');
                if (!id) return;
                e.preventDefault();
                e.stopPropagation();
                await this.removeFromCart(id);
                this.renderMiniCart();
            });
        });
    }

    // Lightweight badge-only refresh that avoids full cart load
    async refreshCartBadge() {
        try {
            const base = window.__BASE_PATH__ || '';
            const res = await fetch(`${base}ajax/cart_operations.php?action=get_cart_count&ts=${Date.now()}`, { cache: 'no-store' });
            const data = await res.json();
            if (data && data.success) {
                const cartBadge = document.querySelector('.cart-badge');
                const totalItems = parseInt(data.total_quantity) || 0;
                if (cartBadge) {
                    if (totalItems > 0) {
                        cartBadge.textContent = totalItems;
                        cartBadge.classList.add('show');
                    } else {
                        cartBadge.textContent = '';
                        cartBadge.classList.remove('show');
                    }
                }
            }
        } catch (_) {
            // Non-fatal; ignore
        }
    }

    getProductDataFromButton(button) {
        // Check if product data is passed directly (from MERCH.php button click)
        if (button.dataset.productId && button.dataset.productName) {
            return {
                id: button.dataset.productId.replace('product-', ''),
                name: button.dataset.productName,
                price: parseFloat(button.dataset.productPrice) || 0,
                image: button.dataset.productImage || 'IMG2/default-product.svg',
                description: button.dataset.productDescription || '',
                quantity: 1,
                variant: null
            };
        }
        
        // Fallback to card extraction method (for other pages)
        const card = button.closest('.card, .wishlist-card, .product-card');
        const imgElement = card.querySelector('img');
        
        let imageUrl = 'IMG2/default-product.svg';
        if (imgElement && imgElement.src && !imgElement.src.includes('default-product')) {
            imageUrl = imgElement.src;
        }
        
        return {
            id: button.dataset.productId?.replace('product-', '') || Math.random().toString(36).substr(2, 9),
            name: card.querySelector('.card-title, .product-title')?.textContent?.trim() || 'Unknown Product',
            price: this.extractPrice(card.querySelector('.text-primary, .product-price, .current-price')?.textContent || '₱0'),
            image: imageUrl,
            quantity: 1,
            variant: null
        };
    }

    extractPrice(priceText) {
        return parseInt(priceText.replace(/[^\d]/g, '')) || 0;
    }

    async addToCart(product, button) {
        if (this.isLoading) return;
        
        try {
            this.isLoading = true;
            
            // If product is not provided or is a button, extract product data from button
            if (!product || typeof product !== 'object' || !product.id) {
                product = this.getProductDataFromButton(button || product);
            }
            
            // Show loading state on button
            if (button) {
                button.classList.add('loading');
                const icon = button.querySelector('i');
                if (icon) {
                    icon.classList.add('fa-spinner', 'fa-spin');
                    icon.classList.remove('fa-shopping-cart');
                }
            }
            
            // Check if item already exists in cart and increment
            const existingItem = this.items.find(item => 
                String(item.product_id) === String(product.id) && 
                ((!item.variant && !product.variant) || item.variant === product.variant)
            );
            
            if (existingItem) {
                // Item exists, increment quantity
                const formData = new FormData();
                // Use correct backend action to update quantity
                formData.append('action', 'update_quantity');
                formData.append('cart_id', existingItem.cart_id);
                formData.append('quantity', parseInt(existingItem.quantity) + (product.quantity || 1));
                
                const base = window.__BASE_PATH__ || '';
                const response = await fetch(`${base}ajax/cart_operations.php`, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Optimistic UI: bump by the added amount
                    this.bumpBadge(product.quantity || 1);
                    await this.loadCartFromServer(true);
                    this.updateCartUI();
                    // Force-sync badge in case of any concurrency/caching
                    this.refreshCartBadge();
                    this.showToast(`Quantity increased! ${product.name} now has ${parseInt(existingItem.quantity) + (product.quantity || 1)} in cart.`, 'success');
                    this.showAddToCartAnimation(product);
                } else {
                    throw new Error(data.error || 'Failed to update cart quantity');
                }
            } else {
                // Add new item to cart
                const formData = new FormData();
                formData.append('action', 'add_to_cart');
                formData.append('product_id', product.id);
                formData.append('quantity', product.quantity || 1);
                if (product.variant) {
                    formData.append('variant', product.variant);
                }
                
                const base = window.__BASE_PATH__ || '';
                const response = await fetch(`${base}ajax/cart_operations.php`, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    // Optimistic UI: bump by the added amount
                    this.bumpBadge(product.quantity || 1);
                    await this.loadCartFromServer(true);
                    this.updateCartUI();
                    // Force-sync badge in case of any concurrency/caching
                    this.refreshCartBadge();
                    this.showToast(data.message || 'Added to cart successfully!', 'success');
                    this.showAddToCartAnimation(product);
                } else {
                    throw new Error(data.error || 'Failed to add product to cart');
                }
            }
            
        } catch (error) {
            console.error('Error adding to cart:', error);
            this.showToast('Failed to add product to cart', 'error');
        } finally {
            this.isLoading = false;
            
            // Remove loading state from button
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

    async removeFromCart(cartId) {
        if (this.isLoading) return;
        
        try {
            this.isLoading = true;
            
            const formData = new FormData();
            formData.append('action', 'remove_from_cart');
            formData.append('cart_id', cartId);
            
            const base = window.__BASE_PATH__ || '';
            const response = await fetch(`${base}ajax/cart_operations.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await this.loadCartFromServer(true);
                this.updateCartUI();
                this.refreshCartBadge();
                this.showToast(data.message, 'info');
            } else {
                throw new Error(data.error || 'Failed to remove product from cart');
            }
            
        } catch (error) {
            console.error('Error removing from cart:', error);
            this.showToast('Failed to remove product from cart', 'error');
        } finally {
            this.isLoading = false;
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
            
            const base = window.__BASE_PATH__ || '';
            const response = await fetch(`${base}ajax/cart_operations.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await this.loadCartFromServer(true);
                this.updateCartUI();
                this.refreshCartBadge();
            } else {
                throw new Error(data.error || 'Failed to update quantity');
            }
            
        } catch (error) {
            console.error('Error updating quantity:', error);
            this.showToast('Failed to update quantity', 'error');
        } finally {
            this.isLoading = false;
        }
    }

    async clearCart() {
        if (this.isLoading) return;
        
        try {
            this.isLoading = true;
            
            const formData = new FormData();
            formData.append('action', 'clear_cart');
            
            const base = window.__BASE_PATH__ || '';
            const response = await fetch(`${base}ajax/cart_operations.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.items = [];
                this.cartSummary = { total_items: 0, total_amount: 0 };
                this.updateCartUI();
                this.showToast(data.message, 'success');
            } else {
                throw new Error(data.error || 'Failed to clear cart');
            }
            
        } catch (error) {
            console.error('Error clearing cart:', error);
            this.showToast('Failed to clear cart', 'error');
        } finally {
            this.isLoading = false;
        }
    }

    updateCartUI() {
        const cartBadge = document.querySelector('.cart-badge') || document.getElementById('cartBadge');

        // Compute reliable fallbacks from current items in memory
        const computedItems = (this.items || []).reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);

        // Prefer server summary when valid; otherwise, use computed values
        let totalItems = (this.cartSummary && Number.isFinite(this.cartSummary.total_items)) ? this.cartSummary.total_items : computedItems;

        // Guard against stale/mismatched summary (e.g., shows 0 while items exist)
        if ((totalItems === 0 && computedItems > 0) || !Number.isFinite(totalItems)) {
            totalItems = computedItems;
        }

        // Update badge
        if (cartBadge) {
            if (totalItems > 0) {
                cartBadge.textContent = totalItems;
                cartBadge.classList.add('show');
                try { cartBadge.style.display = 'inline-flex'; } catch(_){}
            } else {
                cartBadge.textContent = '';
                cartBadge.classList.remove('show');
                try { cartBadge.style.display = ''; } catch(_){}
            }
        }
    }

    // Optimistically bump the badge count without waiting for a full reload
    bumpBadge(delta) {
        const cartBadge = document.querySelector('.cart-badge') || document.getElementById('cartBadge');
        if (!cartBadge) return;
        const current = parseInt(cartBadge.textContent || '0') || 0;
        const next = Math.max(0, current + (parseInt(delta) || 0));
        if (next > 0) {
            cartBadge.textContent = next;
            cartBadge.classList.add('show');
            try { cartBadge.style.display = 'inline-flex'; } catch(_){}
        } else {
            cartBadge.textContent = '';
            cartBadge.classList.remove('show');
            try { cartBadge.style.display = ''; } catch(_){}
        }
    }

    showAddToCartAnimation(product) {
        this.showToast(`Added to Cart! ${product.name}`, 'success');
    }

    showToast(message, type) {
        type = type || 'info';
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
        
        const icon = type === 'success' ? 'fa-check-circle' : 
                    type === 'error' ? 'fa-exclamation-circle' : 
                    'fa-info-circle';
        
        toast.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas ${icon} me-2"></i>
                <div>${message}</div>
                <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.style.opacity = '1';
        }, 100);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 300);
        }, 3000);
    }

    viewCart() {
        window.location.href = 'cart.php';
    }

    checkout() {
        if (!this.items || this.items.length === 0) {
            this.showToast('Your cart is empty!', 'error');
            return;
        }

        const totalAmount = this.cartSummary?.total_amount || 0;
        
        if (totalAmount <= 0) {
            this.showToast('Invalid cart total!', 'error');
            return;
        }

        sessionStorage.setItem('checkoutTotals', JSON.stringify({
            subtotal: totalAmount,
            tax: totalAmount * 0.10,
            taxRate: 0.10,
            grandTotal: totalAmount * 1.10,
            timestamp: Date.now(),
            items: this.items
        }));

        window.location.href = 'payment.php';
    }

    getCartItems() {
        return [...(this.items || [])];
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async validateImage(src) {
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => resolve(src);
            img.onerror = () => resolve('IMG2/default-product.svg');
            img.src = src;
        });
    }

    handleImageError(imgElement) {
        if (imgElement.src.includes('default-product.svg')) {
            return;
        }
        imgElement.onerror = null;
        imgElement.src = 'IMG2/default-product.svg';
        imgElement.style.opacity = '1';
    }
}

// Initialize cart when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.cart = new ShoppingCart();
    window.shoppingCart = window.cart; // Keep backwards compatibility
});

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ShoppingCart;
}