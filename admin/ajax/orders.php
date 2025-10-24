<?php
// Admin Orders AJAX Controller
// Provides: list, detail, update_status, stats
header('Content-Type: application/json');

require_once __DIR__ . '/../auth.php'; // ensures admin session
require_once __DIR__ . '/../config/dbcon.php';

function respond($data, int $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit();
}

// Helper to bind params with dynamic count using references (mysqli requires refs)
function bind_params(mysqli_stmt $stmt, string $types, array $params): void {
    if ($types === '') return; // nothing to bind
    // build array: [$types, &p1, &p2, ...]
    $refs = [];
    $refs[] = $types;
    foreach ($params as $k => $v) {
        $refs[] = &$params[$k];
    }
    call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $refs));
}

// Only allow JSON or form requests
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            admin_orders_list();
            break;
        case 'detail':
            admin_orders_detail();
            break;
        case 'update_status':
            admin_orders_update_status();
            break;
        case 'stats':
            admin_orders_stats();
            break;
        case 'truncate':
            admin_orders_truncate();
            break;
        default:
            respond(['success' => false, 'error' => 'Invalid action'], 400);
    }
} catch (Throwable $e) {
    respond(['success' => false, 'error' => $e->getMessage()], 500);
}

function admin_orders_list() {
    global $con;

    $status = trim((string)($_GET['status'] ?? $_POST['status'] ?? ''));
    $q = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
    $date_from = trim((string)($_GET['date_from'] ?? $_POST['date_from'] ?? ''));
    $date_to = trim((string)($_GET['date_to'] ?? $_POST['date_to'] ?? ''));
    $limit = (int)($_GET['limit'] ?? $_POST['limit'] ?? 200);
    $offset = (int)($_GET['offset'] ?? $_POST['offset'] ?? 0);
    if ($limit <= 0 || $limit > 1000) $limit = 200;
    if ($offset < 0) $offset = 0;

    $where = [];
    $params = [];
    $types = '';

    // Status filter: allow special 'to-ship'
    if ($status !== '' && strtolower($status) !== 'all') {
        if (strtolower($status) === 'to-ship') {
            $where[] = "LOWER(status) IN ('pending','processing','paid')";
        } else {
            $where[] = 'LOWER(status) = ?';
            $params[] = strtolower($status);
            $types .= 's';
        }
    }

    if ($q !== '') {
        $where[] = '(CAST(id AS CHAR) LIKE ? OR LOWER(email) LIKE ? OR LOWER(first_name) LIKE ? OR LOWER(last_name) LIKE ? OR phone LIKE ?)';
        $qp = '%' . strtolower($q) . '%';
        $params = array_merge($params, [$qp, $qp, $qp, $qp, '%' . $q . '%']);
        $types .= 'sssss';
    }

    if ($date_from !== '') {
        $where[] = 'DATE(created_at) >= ?';
        $params[] = $date_from;
        $types .= 's';
    }
    if ($date_to !== '') {
        $where[] = 'DATE(created_at) <= ?';
        $params[] = $date_to;
        $types .= 's';
    }

    $sql = 'SELECT SQL_CALC_FOUND_ROWS * FROM orders';
    if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
    $sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
    $params[] = $limit; $params[] = $offset;
    $types .= 'ii';

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) throw new Exception('Query prepare failed');
    bind_params($stmt, $types, $params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $orders = [];
    while ($row = mysqli_fetch_assoc($res)) { $orders[] = $row; }

    // total count
    $countRes = mysqli_query($con, 'SELECT FOUND_ROWS() AS total');
    $total = (int)mysqli_fetch_assoc($countRes)['total'];

    respond(['success' => true, 'orders' => $orders, 'total' => $total, 'limit' => $limit, 'offset' => $offset]);
}

function admin_orders_detail() {
    global $con;
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if ($id <= 0) respond(['success' => false, 'error' => 'Invalid id'], 400);

    $stmt = mysqli_prepare($con, 'SELECT * FROM orders WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($res);
    if (!$order) respond(['success' => false, 'error' => 'Not found'], 404);

    $si = mysqli_prepare($con, 'SELECT * FROM order_items WHERE order_id = ?');
    mysqli_stmt_bind_param($si, 'i', $id);
    mysqli_stmt_execute($si);
    $ri = mysqli_stmt_get_result($si);
    $items = [];
    while ($r = mysqli_fetch_assoc($ri)) { $items[] = $r; }

    respond(['success' => true, 'order' => $order, 'items' => $items]);
}

function admin_orders_update_status() {
    global $con;
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? $_GET['status'] ?? ''));
    if ($id <= 0 || $status === '') respond(['success' => false, 'error' => 'Invalid input'], 400);

    // Normalize to capitalized as in schema values
    $allowed = ['Pending','Processing','Paid','Shipped','Delivered','Cancelled','Refunded'];
    $norm = ucfirst(strtolower($status));
    if (!in_array($norm, $allowed, true)) {
        respond(['success' => false, 'error' => 'Unsupported status'], 400);
    }

    $stmt = mysqli_prepare($con, 'UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'si', $norm, $id);
    mysqli_stmt_execute($stmt);
    $ok = mysqli_stmt_affected_rows($stmt) > 0;
    respond(['success' => $ok, 'id' => $id, 'status' => $norm]);
}

function admin_orders_stats() {
    global $con;
    $statuses = ['Pending','Processing','Paid','Shipped','Delivered','Cancelled','Refunded'];
    $counts = [];
    foreach ($statuses as $st) {
        $stmt = mysqli_prepare($con, 'SELECT COUNT(*) c FROM orders WHERE status = ?');
        mysqli_stmt_bind_param($stmt, 's', $st);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $counts[strtolower($st)] = (int)mysqli_fetch_assoc($res)['c'];
    }
    $toShip = $counts['pending'] + $counts['processing'] + $counts['paid'];
    $total = 0; foreach ($counts as $c) { $total += $c; }
    respond(['success' => true, 'counts' => $counts, 'to_ship' => $toShip, 'total' => $total]);
}

// DANGER: Truncate all order-related tables. Restricted to POST with explicit confirm token.
function admin_orders_truncate() {
    global $con;
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        respond(['success' => false, 'error' => 'Method not allowed'], 405);
    }
    $confirm = (string)($_POST['confirm'] ?? '');
    if ($confirm !== 'TRUNCATE') {
        respond(['success' => false, 'error' => 'Confirmation required: type TRUNCATE'], 400);
    }

    // Try to clear dependent tables first; disable FKs to be safe.
    try {
        mysqli_begin_transaction($con);
        mysqli_query($con, 'SET FOREIGN_KEY_CHECKS=0');
        // Truncate detail then header
        mysqli_query($con, 'TRUNCATE TABLE order_items');
        mysqli_query($con, 'TRUNCATE TABLE orders');
        mysqli_query($con, 'SET FOREIGN_KEY_CHECKS=1');
        mysqli_commit($con);
        respond(['success' => true]);
    } catch (Throwable $e) {
        @mysqli_rollback($con);
        respond(['success' => false, 'error' => 'Truncate failed: ' . $e->getMessage()], 500);
    }
}

?>
