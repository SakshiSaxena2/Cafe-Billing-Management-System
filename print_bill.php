<?php
// print_bill.php
// Usage: print_bill.php?order_id=123 [&autoprint=1]

require_once 'databasecon.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$auto_print = isset($_GET['autoprint']) && $_GET['autoprint'] == '1';

if ($order_id <= 0) {
    echo "Invalid order id.";
    exit;
}

// Get settings (site name, currency)
$site_name = 'Cafe Management';
$currency = '₹';
$sres = mysqli_query($conn, "SELECT site_name, currency_symbol FROM settings LIMIT 1");
if ($sres && mysqli_num_rows($sres) > 0) {
    $s = mysqli_fetch_assoc($sres);
    if (!empty($s['site_name'])) $site_name = $s['site_name'];
    if (!empty($s['currency_symbol'])) $currency = $s['currency_symbol'];
    mysqli_free_result($sres);
}

// Fetch order header (including payment_mode)
$stmt = mysqli_prepare($conn, "SELECT order_id, customer_name, total_amount, paid_amount, payment_mode, created_at FROM orders WHERE order_id = ?");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_res = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_res);
mysqli_stmt_close($stmt);

if (!$order) {
    echo "Order not found.";
    exit;
}

// Fetch order items with product info if available
$item_sql = "SELECT oi.item_id, oi.product_id, oi.product_name, oi.unit_price, oi.quantity, oi.line_total, p.photo, p.slug, p.category_id
             FROM order_items oi
             LEFT JOIN products p ON p.product_id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.item_id ASC";
$stmt = mysqli_prepare($conn, $item_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$item_res = mysqli_stmt_get_result($stmt);

$items = [];
if ($item_res) {
    while ($r = mysqli_fetch_assoc($item_res)) $items[] = $r;
    mysqli_free_result($item_res);
}
mysqli_stmt_close($stmt);

// Helper: resolve product image path
function resolve_product_image($photo, $slug, $category_id) {
    $base_folders = [
        1 => 'images/coffees/',
        2 => 'images/tea/',
        3 => 'images/dessertes/',
        4 => 'images/comboes/',
    ];
    $extensions = ['.jpg', '.jpeg', '.png', '.webp'];
    $folders = [];
    if (isset($base_folders[$category_id])) $folders[] = $base_folders[$category_id];
    $folders[] = 'images/';
    $folders[] = 'assets/uploads/';

    if (!empty($photo)) {
        foreach ($folders as $f) {
            $path = $f . $photo;
            if (file_exists($path)) return $path;
            $info = pathinfo($photo);
            if (!isset($info['extension'])) {
                foreach ($extensions as $ext) {
                    $p2 = $f . $photo . $ext;
                    if (file_exists($p2)) return $p2;
                }
            }
        }
    }

    $slug_clean = strtolower(trim($slug));
    $slug_clean = str_replace(' ', '_', $slug_clean);
    $slug_clean = preg_replace('/[^a-z0-9_\-]/', '', $slug_clean);

    foreach ($folders as $f) {
        foreach ($extensions as $ext) {
            $p = $f . $slug_clean . $ext;
            if (file_exists($p)) return $p;
            $p2 = $f . str_replace(['-','_'], '', $slug_clean) . $ext;
            if (file_exists($p2)) return $p2;
        }
    }

    if (file_exists('images/default-product.jpg')) return 'images/default-product.jpg';
    return '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Receipt — Order #<?php echo (int)$order['order_id']; ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;padding:20px;background:#f4f4f6}
    .receipt{max-width:720px;margin:0 auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 8px 30px rgba(0,0,0,0.06)}
    .header{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
    .brand{font-size:20px;font-weight:800}
    .meta{text-align:right;color:#555}
    .meta div{margin-bottom:4px}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{padding:8px;border-bottom:1px dashed #e6e6e6;text-align:left}
    th{background:#fafafa;text-align:left}
    .td-right{text-align:right}
    .img-thumb{width:64px;height:48px;object-fit:cover;border-radius:6px}
    .totals{margin-top:12px;display:flex;justify-content:flex-end}
    .totals .box{width:320px;background:#fafafa;padding:12px;border-radius:6px}
    .big{font-size:18px;font-weight:800}
    .small{color:#666;font-size:13px}
    .print-note{text-align:center;margin-top:12px;color:#666;font-size:13px}
    .btn-print{display:inline-block;padding:8px 12px;background:#2f8cff;color:#fff;border-radius:6px;text-decoration:none;margin-top:8px}
    .btn-back{display:inline-block;padding:8px 12px;background:#777;color:#fff;border-radius:6px;text-decoration:none;margin-top:8px;margin-left:8px}
    @media print {
      body{background:transparent}
      .btn-print, .print-note, .btn-back { display:none; }
      .receipt{box-shadow:none;border-radius:0;padding:0}
    }
  </style>
</head>
<body>
  <div class="receipt">
    <div class="header">
      <div>
        <div class="brand"><?php echo htmlspecialchars($site_name); ?></div>
        <div class="small">Thank you for your order!</div>
      </div>
      <div class="meta">
        <div>Order #: <strong><?php echo (int)$order['order_id']; ?></strong></div>
        <div>Date: <?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></div>
        <div>Customer: <?php echo htmlspecialchars($order['customer_name']); ?></div>
        <div>Payment: <strong><?php echo htmlspecialchars(ucfirst($order['payment_mode'] ?? 'offline')); ?></strong></div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width:6%"></th>
          <th>Item</th>
          <th style="width:12%">Unit</th>
          <th style="width:10%">Qty</th>
          <th style="width:12%" class="td-right">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it):
            $img = resolve_product_image($it['photo'], $it['slug'], (int)$it['category_id']);
        ?>
        <tr>
          <td>
            <?php if ($img): ?>
              <img src="<?php echo htmlspecialchars($img); ?>" class="img-thumb" alt="">
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:700"><?php echo htmlspecialchars($it['product_name']); ?></div>
            <?php if (!empty($it['product_id'])): ?>
              <div class="small">PID: <?php echo (int)$it['product_id']; ?></div>
            <?php endif; ?>
          </td>
          <td><?php echo $currency; ?> <?php echo number_format((float)$it['unit_price'], 2); ?></td>
          <td><?php echo (int)$it['quantity']; ?></td>
          <td class="td-right"><?php echo $currency; ?> <?php echo number_format((float)$it['line_total'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="totals">
      <div class="box">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
          <div class="small">Subtotal</div>
          <div class="small"><?php
            $subtotal = 0;
            foreach ($items as $it) $subtotal += (float)$it['line_total'];
            echo $currency . ' ' . number_format($subtotal, 2);
          ?></div>
        </div>

        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
          <div class="small">Paid</div>
          <div class="small"><?php echo $currency . ' ' . number_format((float)$order['paid_amount'], 2); ?></div>
        </div>

        <div style="display:flex;justify-content:space-between;margin-top:8px">
          <div class="big">Total</div>
          <div class="big"><?php echo $currency . ' ' . number_format((float)$order['total_amount'], 2); ?></div>
        </div>
      </div>
    </div>

    <div style="text-align:center;margin-top:14px">
      <a class="btn-print" href="#" onclick="window.print();return false">Print Receipt</a>
      <a class="btn-back" href="index.php">Back to Categories</a>
      <div class="print-note">Layout reference video: <a href="/mnt/data/cafevedio.mp4">layout video</a></div>
    </div>
  </div>

  <script>
    // Auto-trigger print dialog when autoprint=1
    const autoPrint = <?php echo $auto_print ? 'true' : 'false'; ?>;
    if (autoPrint) {
      window.addEventListener('load', function(){
        setTimeout(function(){ window.print(); }, 400);
      });
    }
  </script>
</body>
</html>
