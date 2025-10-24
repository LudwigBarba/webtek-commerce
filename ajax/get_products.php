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
    // Get parameters
    $action = $_GET['action'] ?? 'get_all';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(50, intval($_GET['limit'] ?? 12))); // Max 50 items per page
    $offset = ($page - 1) * $limit;
    
    // Filtering parameters
    $search = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $minPrice = floatval($_GET['min_price'] ?? 0);
    $maxPrice = floatval($_GET['max_price'] ?? 999999);
    $sortBy = $_GET['sort_by'] ?? 'created_at';
    $sortOrder = strtoupper($_GET['sort_order'] ?? 'DESC');
    
    // Validate sort parameters
    $allowedSortFields = ['name', 'price', 'created_at', 'updated_at', 'category'];
    $allowedSortOrders = ['ASC', 'DESC'];
    
    if (!in_array($sortBy, $allowedSortFields)) $sortBy = 'created_at';
    if (!in_array($sortOrder, $allowedSortOrders)) $sortOrder = 'DESC';
    
    // Handle different actions
    switch ($action) {
        case 'get_updates':
            handleGetUpdates($_GET['last_update'] ?? '1970-01-01 00:00:00');
            break;
        case 'get_filtered':
            handleGetFiltered($search, $category, $minPrice, $maxPrice, $sortBy, $sortOrder, $page, $limit, $offset);
            break;
        case 'get_all':
        default:
            handleGetAll($search, $category, $minPrice, $maxPrice, $sortBy, $sortOrder, $page, $limit, $offset);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function handleGetUpdates($lastUpdate) {
    global $con;
    
    // Fetch products newer than last update
    $stmt = mysqli_prepare($con, "SELECT * FROM products WHERE (created_at > ? OR updated_at > ?) ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, "ss", $lastUpdate, $lastUpdate);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception("Database query failed: " . mysqli_error($con));
    }
    
    $newProducts = mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    // Get categories and price range
    $metadata = getMetadata();
    
    echo json_encode([
        'success' => true,
        'products' => $newProducts,
        'categories' => $metadata['categories'],
        'price_range' => $metadata['price_range'],
        'timestamp' => date('Y-m-d H:i:s'),
        'new_products_count' => count($newProducts)
    ]);
}

function handleGetFiltered($search, $category, $minPrice, $maxPrice, $sortBy, $sortOrder, $page, $limit, $offset) {
    global $con;
    
    // Build the WHERE clause
    $whereConditions = ["1=1"];
    $params = [];
    $types = "";
    
    if (!empty($search)) {
        $whereConditions[] = "(name LIKE ? OR description LIKE ? OR category LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
        $types .= "sss";
    }
    
    if (!empty($category) && $category !== 'all') {
        $whereConditions[] = "category = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if ($minPrice > 0) {
        $whereConditions[] = "price >= ?";
        $params[] = $minPrice;
        $types .= "d";
    }
    
    if ($maxPrice < 999999) {
        $whereConditions[] = "price <= ?";
        $params[] = $maxPrice;
        $types .= "d";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM products WHERE $whereClause";
    $countStmt = mysqli_prepare($con, $countQuery);
    if (!empty($params)) {
        mysqli_stmt_bind_param($countStmt, $types, ...$params);
    }
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $totalCount = mysqli_fetch_assoc($countResult)['total'];
    
    // Get filtered products
    $query = "SELECT * FROM products WHERE $whereClause ORDER BY $sortBy $sortOrder LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($con, $query);
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception("Database query failed: " . mysqli_error($con));
    }
    
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    // Calculate pagination info
    $totalPages = ceil($totalCount / $limit);
    $hasNextPage = $page < $totalPages;
    $hasPrevPage = $page > 1;
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => intval($totalCount),
            'items_per_page' => $limit,
            'has_next' => $hasNextPage,
            'has_prev' => $hasPrevPage,
            'from' => $offset + 1,
            'to' => min($offset + $limit, $totalCount)
        ],
        'filters_applied' => [
            'search' => $search,
            'category' => $category,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'sort_by' => $sortBy,
            'sort_order' => $sortOrder
        ]
    ]);
}

function handleGetAll($search, $category, $minPrice, $maxPrice, $sortBy, $sortOrder, $page, $limit, $offset) {
    // This is similar to handleGetFiltered but also includes metadata
    handleGetFiltered($search, $category, $minPrice, $maxPrice, $sortBy, $sortOrder, $page, $limit, $offset);
}

function getMetadata() {
    global $con;
    
    // Get unique categories
    $categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
    $categories_result = mysqli_query($con, $categories_query);
    $categories = [];
    if ($categories_result) {
        while ($row = mysqli_fetch_assoc($categories_result)) {
            $categories[] = $row['category'];
        }
    }
    
    // Get price range
    $price_query = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE price IS NOT NULL";
    $price_result = mysqli_query($con, $price_query);
    $price_range = mysqli_fetch_assoc($price_result);
    $min_price = $price_range['min_price'] ?? 0;
    $max_price = $price_range['max_price'] ?? 25077;
    
    return [
        'categories' => $categories,
        'price_range' => [
            'min' => $min_price,
            'max' => $max_price
        ]
    ];
}
?>