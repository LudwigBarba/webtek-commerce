# Product Variant Selection Implementation

## Overview
This implementation adds variant selection functionality to the MERCH.php page, allowing customers to choose from different product options before adding items to their cart.

## Features Implemented

### 1. Variant Selection Modal
- **Modal Component**: Bootstrap 5 modal with product information and variant options
- **Responsive Design**: Works on desktop and mobile devices
- **Quantity Selection**: Adjustable quantity with increase/decrease buttons
- **Price Display**: Shows updated price based on selected variant
- **Error Handling**: Validates variant selection before adding to cart

### 2. Database Integration
- **Variant Storage**: Uses existing `option_text` field (pipe-separated values)
- **Price Mapping**: Uses existing `variant_prices` field (JSON format)
- **Cart Support**: Existing cart table already supports variant field

### 3. JavaScript Implementation
- **Variant Detection**: Automatically detects products with variants
- **Modal Management**: Handles modal display and interaction
- **Cart Integration**: Works with existing cart.js functionality
- **Fallback Support**: Direct add-to-cart for products without variants

## File Changes

### 1. MERCH.php
**Changes Made:**
- Added variant selection modal HTML structure
- Enhanced product card data attributes to include variant information
- Added CSS styles for variant selection interface
- Updated JavaScript to handle variant detection and modal display

**Key Additions:**
```php
// Enhanced add-to-cart button with variant data
<button class="action-btn cart-btn add-to-cart-btn" 
        data-product-id="product-<?= $item['id'] ?>" 
        data-product-name="<?= htmlspecialchars($item['name']) ?>"
        data-product-price="<?= $item['price'] ?>"
        data-product-image="<?= htmlspecialchars($main_image) ?>"
        data-product-description="<?= htmlspecialchars($item['description'] ?? '') ?>"
        data-variant-options="<?= htmlspecialchars($item['option_text'] ?? '') ?>"
        data-variant-prices="<?= htmlspecialchars($item['variant_prices'] ?? '') ?>"
        title="Add to Cart">
```

### 2. js/cart.js
**Changes Made:**
- Updated event binding to skip variant products
- Made cart instance globally accessible as `window.cart`
- Enhanced variant support in add-to-cart functionality

**Key Changes:**
```javascript
// Check for variants in add-to-cart event
const variantOptions = button.dataset.variantOptions;
if (variantOptions && variantOptions.trim() !== '') {
    // This will be handled by the variant modal
    return;
}
```

## How It Works

### 1. Product Display
1. Products are loaded from database with `option_text` and `variant_prices` fields
2. Product cards include variant data in data attributes
3. Add-to-cart buttons detect if variants exist

### 2. Variant Selection Flow
1. User clicks "Add to Cart" on product with variants
2. JavaScript detects variant data and prevents direct cart addition
3. Variant selection modal opens with:
   - Product image and information
   - List of available variants with prices
   - Quantity selector
   - Price display that updates based on selection
4. User selects variant and quantity
5. Clicking "Add to Cart" in modal adds product with selected variant

### 3. Direct Add-to-Cart Flow
1. Products without variants go directly to cart
2. Existing cart.js functionality handles the addition
3. No modal interruption for simple products

## Data Structure

### Database Fields
- `option_text`: Pipe-separated variant names (e.g., "2 Dome 2 Bullet | 1 Dome 1 Bullet")
- `variant_prices`: JSON object mapping variants to prices (e.g., `{"2 Dome 2 Bullet": 15000}`)

### JavaScript Objects
```javascript
const productData = {
    id: productId,
    name: productName,
    price: selectedPrice,
    image: productImage,
    quantity: selectedQuantity,
    variant: selectedVariant
};
```

## Testing

### Test Cases
1. **Products with variants**: Should open modal for variant selection
2. **Products without variants**: Should add directly to cart
3. **Variant price updates**: Price should change based on selection
4. **Quantity adjustment**: Should support quantity changes
5. **Error handling**: Should show error if no variant selected

### Manual Testing Steps
1. Navigate to MERCH.php
2. Find products with variants (check `option_text` field in database)
3. Click "Add to Cart" - modal should open
4. Select different variants - price should update
5. Adjust quantity - total should calculate correctly
6. Click "Add to Cart" in modal - product should be added to cart
7. Test products without variants - should add directly

## Styling

### CSS Classes Added
- `.variant-options`: Container for variant selection
- `.variant-option`: Individual variant choice
- `.variant-option.selected`: Selected variant styling
- `.quantity-selection`: Quantity input controls
- `.price-display`: Price information display

### Responsive Features
- Mobile-friendly modal layout
- Touch-friendly variant selection
- Responsive quantity controls

## Browser Compatibility
- Modern browsers supporting ES6+
- Bootstrap 5 compatible
- Mobile responsive design

## Error Handling
- Validates variant selection before cart addition
- Handles JSON parsing errors gracefully
- Provides user feedback through toast notifications
- Fallback support for missing variant data

## Future Enhancements
1. **Image variants**: Support different images per variant
2. **Stock management**: Show availability per variant
3. **Bulk pricing**: Support quantity-based pricing
4. **Variant categories**: Support multiple variant types (size, color, etc.)
5. **Quick selection**: Pre-select most popular variants

## Troubleshooting

### Common Issues
1. **Modal not opening**: Check if product has `option_text` data
2. **Price not updating**: Verify `variant_prices` JSON format
3. **Cart not updating**: Ensure cart.js is loaded and initialized
4. **Styling issues**: Check Bootstrap 5 CSS is properly loaded

### Debug Tips
1. Check browser console for JavaScript errors
2. Verify data attributes on add-to-cart buttons
3. Test with products that have known variants
4. Ensure database fields contain proper data format