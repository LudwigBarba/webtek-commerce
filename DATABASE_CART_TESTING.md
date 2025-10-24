# Database Cart Implementation - Testing Guide

## Overview
The cart and checkout system has been updated to use the database `cart` table instead of localStorage. This ensures cart persistence across sessions and devices for logged-in users.

## What Was Changed

### 1. Cart Page (cart.php)
- **CartPage Class**: Completely rewritten to use database operations
- **Data Loading**: Now uses `ajax/cart_operations.php?action=get_cart`
- **Updates**: Quantity changes and removals go through database API
- **Rendering**: Displays variant information and proper product details

### 2. Payment Page (payment.php)
- **loadCartItems()**: Updated to prioritize sessionStorage data from cart.php, with database fallback
- **Order Display**: Now shows variant information in checkout summary
- **Data Flow**: Receives structured cart data from database operations

### 3. Cart JavaScript (cart.js)
- **Integration**: Updated to work seamlessly with variant modal
- **Global Access**: Made `window.cart` available for variant modal usage
- **Database Sync**: All operations sync with database through existing API

## Database Operations Used

### Add to Cart
```javascript
// Handled by ajax/cart_operations.php
FormData: {
    action: 'add_to_cart',
    product_id: productId,
    quantity: quantity,
    variant: selectedVariant
}
```

### Get Cart
```javascript
// GET request to ajax/cart_operations.php?action=get_cart
Response: {
    success: true,
    cart_items: [...],
    summary: { total_items, total_amount }
}
```

### Update Quantity
```javascript
FormData: {
    action: 'update_quantity',
    cart_id: cartId,
    quantity: newQuantity
}
```

### Remove Item
```javascript
FormData: {
    action: 'remove_from_cart',
    cart_id: cartId
}
```

## Testing Checklist

### 1. Variant Products
- [ ] Products with `option_text` show variant modal
- [ ] Variant selection updates price display
- [ ] Variant gets saved to cart with proper data
- [ ] Cart displays variant information

### 2. Regular Products
- [ ] Products without variants add directly to cart
- [ ] No modal interruption for simple products

### 3. Cart Page
- [ ] Loads cart items from database on page load
- [ ] Shows product images, names, variants, and prices
- [ ] Quantity +/- buttons work and update database
- [ ] Remove button deletes from database
- [ ] Empty cart shows appropriate message
- [ ] Cart totals calculate correctly with tax

### 4. Payment Page
- [ ] Receives cart data from cart.php via sessionStorage
- [ ] Fallback loads from database if no session data
- [ ] Displays all products with variant information
- [ ] Calculates totals correctly
- [ ] Shows quantity and individual prices

### 5. Cross-Page Integration
- [ ] Add to cart from MERCH.php updates database
- [ ] Header cart badge updates after database operations
- [ ] Cart page reflects database state
- [ ] Payment page shows current cart state

### 6. Session Persistence
- [ ] Cart persists after browser refresh
- [ ] Cart persists after logout/login
- [ ] Cart is user-specific (different users see different carts)

## Manual Testing Steps

### Test 1: Basic Cart Flow
1. Go to MERCH.php
2. Find a product WITHOUT variants
3. Click "Add to Cart" - should add directly
4. Go to cart.php - should show the item
5. Update quantity - should update in database
6. Go to payment.php - should show updated quantity

### Test 2: Variant Cart Flow
1. Go to MERCH.php
2. Find a product WITH variants (check database `option_text` field)
3. Click "Add to Cart" - should show variant modal
4. Select a variant and quantity
5. Click "Add to Cart" in modal
6. Go to cart.php - should show item with variant
7. Go to payment.php - should show variant in order summary

### Test 3: Cross-Session Persistence
1. Add items to cart
2. Refresh browser - cart should remain
3. Close and reopen browser - cart should remain
4. Logout and login - cart should remain

### Test 4: Multi-User Testing
1. Add items to cart with User A
2. Logout and login as User B
3. Cart should be empty for User B
4. Add different items for User B
5. Switch back to User A - should see original cart

## Database Verification

### Check Cart Table
```sql
SELECT 
    c.id, 
    c.user_id, 
    c.product_id, 
    c.quantity, 
    c.variant, 
    p.name as product_name,
    p.price
FROM cart c 
JOIN products p ON c.product_id = p.id 
ORDER BY c.created_at DESC;
```

### Check Variant Storage
```sql
SELECT 
    name,
    option_text,
    variant_prices 
FROM products 
WHERE option_text IS NOT NULL 
AND option_text != '';
```

## Troubleshooting

### Common Issues

1. **Modal not opening for variant products**
   - Check if product has `option_text` data in database
   - Verify data attributes are properly set on add-to-cart button

2. **Cart not loading on cart.php**
   - Check browser console for JavaScript errors
   - Verify ajax/cart_operations.php is accessible
   - Check if user is logged in

3. **Quantities not updating**
   - Verify cart_id is being passed correctly
   - Check database permissions for UPDATE operations
   - Check server error logs

4. **Payment page showing empty cart**
   - Verify sessionStorage has checkoutTotals data
   - Check database fallback is working
   - Ensure cart_operations.php is returning proper data

### Debug Tools

1. **Browser Developer Tools**
   - Check Console for JavaScript errors
   - Monitor Network tab for API calls
   - Inspect sessionStorage and localStorage

2. **Database Queries**
   - Monitor cart table for changes
   - Check user_id associations
   - Verify product relationships

3. **Server Logs**
   - Check PHP error logs
   - Monitor ajax/cart_operations.php responses

## Success Criteria
✅ All cart operations work through database
✅ Variant selection is properly stored and displayed
✅ Cart persists across sessions for logged-in users
✅ Checkout displays accurate cart data
✅ No localStorage dependencies remain for critical cart data