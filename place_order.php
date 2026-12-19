<?php
// place_order.php
// Supports:
// 1) JSON POST (AJAX) -> returns JSON { success, order_id }
// 2) Form POST (standard HTML) -> inserts order then redirects to print_bill.php?order_id=...&autoprint=1

require_once 'databasecon.php';

// helper: read JSON body if present
function get_json_body() {
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if (!$raw) return null;
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) return $data;
    }
    return null;
}

// Accept either JSON or form POST. Prefer JSON when Content-Type is application/json.
$data = get_json_body();
$is_json = ($data !== null);

if (!$is_json) {
    // collect from $_POST (form submit)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Not a POST - refuse
        http_response_code(405);
        echo "Method not allowed";
        exit;
    }
    // Build $data from POST inputs. Expect items[] arrays or item fields in POST.
    // We'll support two common form shapes:
    //  - items sent as items[index][product_id], items[index][product_name], ...
    //  - OR simple cart in a hidden JSON field 'cart_json'
    if (!empty($_POST['cart_json'])) {
        $body = json_decode($_POST['cart_json'], true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $data = $body;
        } else {
            $data = [];
            $data['items'] = [];
        }
    } else {
        $data = [];
        $data['customer_name'] = $_POST['customer_name'] ?? 'Walk-in';
        $data['payment_mode'] = $_POST['payment_mode'] ?? 'offline';
        $data['items'] = [];

        if (!empty($_POST['items']) && is_array($_POST['items'])) {
            // items posted as arrays
            foreach ($_POST['items'] as $it) {
                $pid = isset($it['product_id']) ? (int)$it['product_id'] : 0;
                $pname = $it['product_name'] ?? '';
                $up = isset($it['unit_price']) ? floatval($it['unit_price']) : 0.0;
                $qty = isset($it['quantity']) ? (int)$it['quantity'] : 1;
                $line = isset($it['line_total']) ? floatval($it['line_total']) : round($up * $qty, 2);
                $data['items'][] = [
                    'product_id' => $pid,
                    'product_name' => $pname,
                    'unit_price' => $up,
                    'quantity' => $qty,
                    'line_total' => $line
                ];
            }
        } else {
            // fallback: try reading qty[] and product_id[] sets
            if (!empty($_POST['product_id']) && is_array($_POST['product_id'])) {
                foreach ($_POST['product_id'] as $i => $pid) {
                    $pid = (int)$pid;
                    $pname = $_POST['product_name'][$i] ?? '';
                    $up = isset($_POST['unit_price'][$i]) ? floatval($_POST['unit_price'][$i]) : 0.0;
                    $qty = isset($_POST['qty'][$i]) ? (int)$_POST['qty'][$i] : 1;
                    $line = round($up * $qty, 2);
                    $data['items'][] = [
                        'product_id' => $pid,
                        'product_name' => $pname,
                        'unit_price' => $up,
                        'quantity' => $qty,
                        'line_total' => $line
                    ];
                }
            }
        }
        // totals if passed:
        $data['total_amount'] = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : null;
        $data['paid_amount']  = isset($_POST['paid_amount'])  ? floatval($_POST['paid_amount'])  : $data['total_amount'];
    }
}

// Normalize and validate
$customer_name = isset($data['customer_name']) ? trim($data['customer_name']) : 'Walk-in';
if (mb_strlen($customer_name) > 150) $customer_name = mb_substr($customer_name, 0, 150);

$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
$total_amount = isset($data['total_amount']) ? floatval($data['total_amount']) : null;
$paid_amount = isset($data['paid_amount']) ? floatval($data['paid_amount']) : $total_amount;

// payment mode safe normalization
$payment_mode = 'offline';
if (isset($data['payment_mode']) && strtolower($data['payment_mode']) === 'online') $payment_mode = 'online';

// Basic validation
if (empty($items) || $total_amount === null) {
    if ($is_json) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing items or total_amount']);
        exit;
    } else {
        // For form POST, redirect back with simple message (or show error)
        // We'll echo a simple message
        echo "Missing items or total amount. Please go back and try again.";
        exit;
    }
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Insert order (ensure orders table has payment_mode column)
    $order_stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_name, total_amount, paid_amount, payment_mode) VALUES (?, ?, ?, ?)");
    if (!$order_stmt) throw new Exception('Prepare failed (orders): ' . mysqli_error($conn));

    mysqli_stmt_bind_param($order_stmt, "sdds", $customer_name, $total_amount, $paid_amount, $payment_mode);
    if (!mysqli_stmt_execute($order_stmt)) {
        throw new Exception('Execute failed (orders): ' . mysqli_stmt_error($order_stmt));
    }
    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($order_stmt);

    // Insert order_items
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

    mysqli_commit($conn);

    // Success handling:
    if ($is_json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'order_id' => $order_id]);
        exit;
    } else {
        // For form POST: redirect to print page and auto-print
        // Clear possible session cart if you maintain one (optional)
        // Example: if you used session cart, you may clear it here:
        if (session_status() === PHP_SESSION_ACTIVE) {
            // unset($_SESSION['cart']);
        }
        header("Location: print_bill.php?order_id=" . urlencode($order_id) . "&autoprint=1");
        exit;
    }

} catch (Exception $e) {
    mysqli_rollback($conn);
    if ($is_json) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to place order: ' . $e->getMessage()]);
        exit;
    } else {
        // For form POST: show a concise error message
        echo "Failed to place order: " . htmlspecialchars($e->getMessage());
        exit;
    }
}
