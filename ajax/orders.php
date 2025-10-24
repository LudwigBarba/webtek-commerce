<?php
session_start();
header('Content-Type: application/json');
require_once '../admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$user_id = (int)$_SESSION['user_id'];

try {
    switch ($action) {
        case 'create':
            createOrder($user_id);
            break;
        case 'list':
            listOrders($user_id);
            break;
        case 'detail':
            orderDetail($user_id);
            break;
        case 'cancel':
            cancelOrder($user_id);
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function createOrder(int $user_id)
{
    global $con;

    $payload = json_decode(file_get_contents('php://input'), true);
    if (!$payload) { $payload = $_POST; }

    $shipping = $payload['shipping'] ?? [];
    $payment_method = $payload['payment_method'] ?? 'card';
    $shipping_method = $payload['shipping_method'] ?? 'standard';
    $items = $payload['items'] ?? [];
    $totals = $payload['totals'] ?? [];

    if (empty($items)) {
        throw new Exception('No items to order');
    }

    mysqli_begin_transaction($con);
    try {
    // Presentation: assume payment successful on placement -> status 'Paid'
    $stmt = mysqli_prepare($con, "INSERT INTO orders (user_id, status, payment_method, shipping_method, subtotal, tax, shipping_fee, total, first_name, last_name, email, phone, country, street, apartment, city, province, postal, notes) VALUES (?, 'Paid', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $subtotal = (float)($totals['subtotal'] ?? 0);
        $tax = (float)($totals['tax'] ?? 0);
        $shipping_fee = (float)($totals['shipping'] ?? 0);
        $total = (float)($totals['total'] ?? 0);
        $first = $shipping['firstName'] ?? null;
        $last = $shipping['lastName'] ?? null;
        $email = $shipping['email'] ?? null;
        $phone = $shipping['phone'] ?? null;
        $country = $shipping['country'] ?? null;
        $street = $shipping['street'] ?? null;
        $apartment = $shipping['apartment'] ?? null;
        $city = $shipping['city'] ?? null;
        $province = $shipping['province'] ?? null;
        $postal = $shipping['postal'] ?? null;
        $notes = $shipping['notes'] ?? null;
        mysqli_stmt_bind_param($stmt, 'issddddsssssssssss', $user_id, $payment_method, $shipping_method, $subtotal, $tax, $shipping_fee, $total, $first, $last, $email, $phone, $country, $street, $apartment, $city, $province, $postal, $notes);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($con);

        $itemStmt = mysqli_prepare($con, "INSERT INTO order_items (order_id, product_id, name, variant, unit_price, quantity, total_price, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $pid = (int)$it['id'];
            $name = (string)($it['name'] ?? '');
            $variant = isset($it['variant']) && $it['variant'] !== '' ? (string)$it['variant'] : null;
            $unit = (float)$it['price'];
            $qty = (int)$it['quantity'];
            $total_price = $unit * $qty;
            $img = $it['image'] ?? null;
            mysqli_stmt_bind_param($itemStmt, 'iissdiis', $order_id, $pid, $name, $variant, $unit, $qty, $total_price, $img);
            mysqli_stmt_execute($itemStmt);
        }

        // Clear the user's cart after order creation
        $clear = mysqli_prepare($con, "DELETE FROM cart WHERE user_id = ?");
        mysqli_stmt_bind_param($clear, 'i', $user_id);
        mysqli_stmt_execute($clear);

        mysqli_commit($con);
        echo json_encode(['success' => true, 'order_id' => $order_id]);
    } catch (Throwable $e) {
        mysqli_rollback($con);
        throw $e;
    }
}

function listOrders(int $user_id)
{
    global $con;
    $orders = [];
    $q = mysqli_prepare($con, "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($q, 'i', $user_id);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($res)) { $orders[] = $row; }
    echo json_encode(['success' => true, 'orders' => $orders]);
}

function orderDetail(int $user_id)
{
    global $con;
    $id = (int)($_GET['id'] ?? 0);
    $order = null; $items = [];
    $q = mysqli_prepare($con, "SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($q, 'ii', $id, $user_id);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    $order = mysqli_fetch_assoc($res);
    if ($order) {
        $qi = mysqli_prepare($con, "SELECT * FROM order_items WHERE order_id = ?");
        mysqli_stmt_bind_param($qi, 'i', $id);
        mysqli_stmt_execute($qi);
        $ri = mysqli_stmt_get_result($qi);
        while ($r = mysqli_fetch_assoc($ri)) { $items[] = $r; }
    }
    echo json_encode(['success' => (bool)$order, 'order' => $order, 'items' => $items]);
}

function cancelOrder(int $user_id)
{
    global $con;
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        throw new Exception('Invalid order id');
    }
    // Allow cancellation only if not yet shipped/delivered/cancelled/refunded
    $sql = "UPDATE orders SET status='Cancelled', updated_at=NOW() WHERE id=? AND user_id=? AND status IN ('Pending','Processing','Paid')";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    echo json_encode([ 'success' => $affected > 0, 'affected' => $affected ]);
}
