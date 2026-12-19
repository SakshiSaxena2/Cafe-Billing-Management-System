<?php
// place_order.php
// POST (JSON): place order and order items. Returns JSON { success: true, order_id }
// Keeps previous behavior but stores payment_mode (offline|online) in orders table.

header('Content-Type: application/json; charset=utf-8');
require_once 'databasecon.php';

// read raw JSON
$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No input received']);
    exit;
}

$data = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

// Basic validation and normalization
$customer_name = isset($data['customer_name']) ? trim($data['customer_name']) : 'Walk-in';
if (mb_strlen($customer_name) > 150) $customer_name = mb_substr($customer_name, 0, 150);

$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
$total_amount = isset($data['total_amount']) ? floatval($data['total_amount']) : null;
$paid_amount = isset($data['paid_amount']) ? floatval($data['paid_amount']) : $total_amount;

// payment_mode: accept only 'online' or 'offline' (default offline)
$payment_mode = 'offline';
if (isset($data['payment_mode']) && strtolower($data['payment_mode']) === 'online') {
    $payment_mode = 'online';
}

if (empty($items) || $total_amount === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing items or total_amount']);
    exit;
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Insert order (now includes payment_mode)
    // Ensure your `orders` table has a column `payment_mode` (ENUM or VARCHAR)
    $order_stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_name, total_amount, paid_amount, payment_mode) VALUES (?, ?, ?, ?)");
    if (!$order_stmt) throw new Exception('Prepare failed (orders): ' . mysqli_error($conn));

    mysqli_stmt_bind_param($order_stmt, "sdds", $customer_name, $total_amount, $paid_amount, $payment_mode);
    if (!mysqli_stmt_execute($order_stmt)) {
        throw new Exception('Execute failed (orders): ' . mysqli_stmt_error($order_stmt));
    }
    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($order_stmt);

    // Prepare insert for order_items
    // If your order_items table does not exist, create it with fields used here.
    $item_stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$item_stmt) throw new Exception('Prepare failed (order_items): ' . mysqli_error($conn));

    foreach ($items as $it) {
        $product_id = isset($it['product_id']) ? (int)$it['product_id'] : 0;
        $product_name = isset($it['product_name']) ? trim($it['product_name']) : '';
        if (mb_strlen($product_name) > 200) $product_name = mb_substr($product_name, 0, 200);
        $unit_price = isset($it['unit_price']) ? floatval($it['unit_price']) : 0.00;
        $quantity = isset($it['quantity']) ? (int)$it['quantity'] : 1;
        $line_total = isset($it['line_total']) ? floatval($it['line_total']) : round($unit_price * $quantity, 2);

        mysqli_stmt_bind_param($item_stmt, "iisdid", $order_id, $product_id, $product_name, $unit_price, $quantity, $line_total);
        if (!mysqli_stmt_execute($item_stmt)) {
            throw new Exception('Execute failed (order_items): ' . mysqli_stmt_error($item_stmt));
        }
    }
    mysqli_stmt_close($item_stmt);

    // Commit transaction
    mysqli_commit($conn);

    echo json_encode(['success' => true, 'order_id' => $order_id]);
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    // For production you might hide $e->getMessage(); but during development it's fine.
    echo json_encode(['success' => false, 'message' => 'Failed to place order: ' . $e->getMessage()]);
    exit;
}
