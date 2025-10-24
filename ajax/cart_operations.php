<?php
session_start();
header('Content-Type: application/json');

// Include database connection
require_once '../admin/config/dbcon.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $userId = $_SESSION['user_id'];
    
    switch ($action) {
        case 'add_to_cart':
            handleAddToCart($userId);
            break;
        case 'remove_from_cart':
            handleRemoveFromCart($userId);
            break;
        case 'update_quantity':
            handleUpdateQuantity($userId);
            break;
        case 'get_cart':
            handleGetCart($userId);
            break;
        case 'clear_cart':
            handleClearCart($userId);
            break;
        case 'get_cart_count':
            handleGetCartCount($userId);
            break;
        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function handleAddToCart($userId) {
    global $con;
    
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    // Normalize variant: treat empty string as NULL for consistent comparisons
    $variant = isset($_POST['variant']) && $_POST['variant'] !== '' ? $_POST['variant'] : null;
    
    if (!$productId) {
        throw new Exception('Product ID is required');
    }
    
    // Check if product exists
    $checkProduct = mysqli_prepare($con, "SELECT id, name, price FROM products WHERE id = ?");
    mysqli_stmt_bind_param($checkProduct, "i", $productId);
    mysqli_stmt_execute($checkProduct);
    $result = mysqli_stmt_get_result($checkProduct);
    $product = mysqli_fetch_assoc($result);
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    
    // Check if item already exists in cart
    if ($variant === null) {
        $checkCart = mysqli_prepare($con, "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND variant IS NULL");
        mysqli_stmt_bind_param($checkCart, "ii", $userId, $productId);
    } else {
        $checkCart = mysqli_prepare($con, "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND variant = ?");
        mysqli_stmt_bind_param($checkCart, "iis", $userId, $productId, $variant);
    }
    mysqli_stmt_execute($checkCart);
    $cartResult = mysqli_stmt_get_result($checkCart);
    $existingCartItem = mysqli_fetch_assoc($cartResult);
    
    if ($existingCartItem) {
        // Update existing cart item
        $newQuantity = $existingCartItem['quantity'] + $quantity;
        $updateCart = mysqli_prepare($con, "UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($updateCart, "ii", $newQuantity, $existingCartItem['id']);
        mysqli_stmt_execute($updateCart);
        
        if (mysqli_stmt_affected_rows($updateCart) > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Product quantity updated in cart',
                'action' => 'updated',
                'new_quantity' => $newQuantity
            ]);
        } else {
            throw new Exception('Failed to update cart');
        }
    } else {
        // Add new cart item
    $addToCart = mysqli_prepare($con, "INSERT INTO cart (user_id, product_id, quantity, variant, created_at) VALUES (?, ?, ?, ?, NOW())");
    mysqli_stmt_bind_param($addToCart, "iiis", $userId, $productId, $quantity, $variant);
        mysqli_stmt_execute($addToCart);
        
        if (mysqli_stmt_affected_rows($addToCart) > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Product added to cart',
                'action' => 'added',
                'product_name' => $product['name']
            ]);
        } else {
            throw new Exception('Failed to add product to cart');
        }
    }
}

function handleRemoveFromCart($userId) {
    global $con;
    
    $cartId = intval($_POST['cart_id'] ?? 0);
    
    if (!$cartId) {
        throw new Exception('Cart ID is required');
    }
    
    $removeFromCart = mysqli_prepare($con, "DELETE FROM cart WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($removeFromCart, "ii", $cartId, $userId);
    mysqli_stmt_execute($removeFromCart);
    
    if (mysqli_stmt_affected_rows($removeFromCart) > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Product removed from cart'
        ]);
    } else {
        throw new Exception('Failed to remove product from cart');
    }
}

function handleUpdateQuantity($userId) {
    global $con;
    
    $cartId = intval($_POST['cart_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if (!$cartId || $quantity < 1) {
        throw new Exception('Invalid cart ID or quantity');
    }
    
    $updateQuantity = mysqli_prepare($con, "UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($updateQuantity, "iii", $quantity, $cartId, $userId);
    mysqli_stmt_execute($updateQuantity);
    
    if (mysqli_stmt_affected_rows($updateQuantity) > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Quantity updated',
            'new_quantity' => $quantity
        ]);
    } else {
        throw new Exception('Failed to update quantity');
    }
}

function handleGetCart($userId) {
    global $con;
    
    $query = "
        SELECT 
            c.id as cart_id,
            c.quantity,
            c.variant,
            c.created_at,
            p.id as product_id,
            p.name,
            p.price,
            p.variant_prices,
            p.image_path,
            p.category
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ";
    
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cartItems = [];
    $totalAmount = 0;
    $totalItems = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        // Resolve unit price: if variant selected and variant_prices present, use that
        $itemPrice = floatval($row['price']);
        if (!empty($row['variant']) && !empty($row['variant_prices'])) {
            $vpRaw = $row['variant_prices'];
            $vp = @json_decode($vpRaw, true);
            if (json_last_error() === JSON_ERROR_NONE && !empty($vp)) {
                $selectedVariant = trim((string)$row['variant']);

                // Support multiple shapes of variant_prices:
                // 1) { "Option A": 1000, "Option B": 1200 }
                // 2) [ {"name":"Option A","price":1000}, ... ]
                // 3) Values as strings with commas/currency

                $candidatePrice = null;

                if (array_keys($vp) === range(0, count($vp) - 1)) {
                    // Array - try to map name => price
                    foreach ($vp as $entry) {
                        if (is_array($entry)) {
                            $name = isset($entry['name']) ? trim((string)$entry['name']) : '';
                            if ($name !== '') {
                                $normName = strtolower($name);
                                $selNorm = strtolower($selectedVariant);
                                if ($normName === $selNorm) {
                                    $candidatePrice = isset($entry['price']) ? $entry['price'] : (isset($entry['value']) ? $entry['value'] : null);
                                    break;
                                }
                            }
                        }
                    }
                } else {
                    // Object map
                    if (isset($vp[$selectedVariant])) {
                        $candidatePrice = $vp[$selectedVariant];
                    } else {
                        // Normalize keys for case/space-insensitive match
                        $normalizedMap = [];
                        foreach ($vp as $k => $v) {
                            $normalizedMap[strtolower(trim((string)$k))] = $v;
                        }
                        $normKey = strtolower($selectedVariant);
                        if (isset($normalizedMap[$normKey])) {
                            $candidatePrice = $normalizedMap[$normKey];
                        }
                    }
                }

                if ($candidatePrice !== null) {
                    // Clean up string with currency/commas if needed
                    if (is_string($candidatePrice)) {
                        $candidatePrice = preg_replace('/[^0-9.]/', '', $candidatePrice);
                    }
                    $num = floatval($candidatePrice);
                    if ($num > 0) {
                        $itemPrice = $num;
                    }
                }
            }
        }
        $quantity = intval($row['quantity']);
        $itemTotal = $itemPrice * $quantity;
        
        // Add computed fields for frontend convenience
        $row['unit_price'] = $itemPrice;
        $row['item_total'] = $itemTotal;
        $row['formatted_unit_price'] = '₱' . number_format($itemPrice, 2);
        $row['formatted_item_total'] = '₱' . number_format($itemTotal, 2);
        // Do not expose raw variant_prices in item payload
        unset($row['variant_prices']);
        $cartItems[] = $row;
        
        $totalAmount += $itemTotal;
        $totalItems += $quantity;
    }
    
    echo json_encode([
        'success' => true,
        'cart_items' => $cartItems,
        'summary' => [
            'total_items' => $totalItems,
            'total_amount' => $totalAmount,
            'formatted_total' => '₱' . number_format($totalAmount, 2)
        ]
    ]);
}

function handleClearCart($userId) {
    global $con;
    
    $clearCart = mysqli_prepare($con, "DELETE FROM cart WHERE user_id = ?");
    mysqli_stmt_bind_param($clearCart, "i", $userId);
    mysqli_stmt_execute($clearCart);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cart cleared',
        'items_removed' => mysqli_stmt_affected_rows($clearCart)
    ]);
}

function handleGetCartCount($userId) {
    global $con;
    
    $query = "SELECT COUNT(*) as item_count, COALESCE(SUM(quantity), 0) as total_quantity FROM cart WHERE user_id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $count = mysqli_fetch_assoc($result);
    
    echo json_encode([
        'success' => true,
        'item_count' => intval($count['item_count']),
        'total_quantity' => intval($count['total_quantity'])
    ]);
}
?>