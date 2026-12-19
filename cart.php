<?php
// cart.php - Stylish cart page (uses localStorage cart 'cafecart_v1')

// include DB connection so we can fetch settings (currency symbol)
require_once 'databasecon.php';

// fetch currency symbol from settings table (fallback to ₹)
$currency = '₹';
$res = mysqli_query($conn, "SELECT currency_symbol FROM settings LIMIT 1");
if ($res && mysqli_num_rows($res) > 0) {
    $r = mysqli_fetch_assoc($res);
    if (!empty($r['currency_symbol'])) $currency = $r['currency_symbol'];
    mysqli_free_result($res);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Cart — Cafe</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="assets/css/base.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
    :root{
      --bg: #0b1220;
      --card: #0f1724;
      --muted: #9aa6b2;
      --accent: #ff8c00;
      --primary: #2f8cff;
      --danger: #ff3b30;
      --glass: rgba(255,255,255,0.03);
      --radius: 12px;
      --max-width: 1100px;
    }
    html,body{height:100%;margin:0;font-family:Inter, "Segoe UI", Roboto, Arial, sans-serif;background:linear-gradient(180deg,#071022,#0d1624);color:#fff}
    a{color:inherit}
    .wrap{max-width:var(--max-width);margin:28px auto;padding:18px;box-sizing:border-box}

    .nav{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
    .brand{display:flex;gap:12px;align-items:center}
    .brand img{width:48px;height:48px;border-radius:10px;object-fit:cover}
    .brand h1{font-size:18px;margin:0}
    .nav-links{display:flex;gap:10px;align-items:center}
    .nav-links a{padding:8px 12px;border-radius:10px;color:var(--muted);text-decoration:none;font-weight:700}
    .nav-links a.cta{background:var(--accent);color:#111}

    .layout{display:grid;grid-template-columns: 1fr 360px; gap:18px; align-items:start}
    .main-card, .summary-card{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01)); padding:16px;border-radius:14px;box-shadow:0 18px 60px rgba(2,6,23,0.6)}
    .main-card h2{margin:0 0 8px}
    .muted{color:var(--muted);font-size:13px}

    /* Table (desktop) */
    .table-wrap{overflow:auto;border-radius:10px;margin-top:12px}
    table.cart-table{width:100%;border-collapse:collapse}
    .cart-table th, .cart-table td{padding:12px 10px;border-bottom:1px dashed rgba(255,255,255,0.03);vertical-align:middle;text-align:left;color:#fff}
    .cart-table th{color:var(--muted);font-weight:700;background:transparent}
    .product-img{width:76px;height:56px;object-fit:cover;border-radius:8px}
    .qty-input{width:80px;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:#fff}
    .btn{display:inline-block;padding:8px 12px;border-radius:10px;border:0;cursor:pointer;font-weight:800}
    .btn-danger{background:var(--danger);color:#fff}
    .btn-primary{background:var(--primary);color:#fff}
    .btn-ghost{background:transparent;color:var(--muted);border:1px solid rgba(255,255,255,0.04)}

    /* Mobile card list */
    .card-list{display:none;gap:12px;flex-direction:column}
    .card-item{display:flex;gap:12px;align-items:center;background:var(--glass);padding:12px;border-radius:12px}
    .card-item .info{flex:1}

    /* Summary */
    .summary-card{position:sticky;top:20px}
    .summary-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0}
    .summary-total{font-size:20px;font-weight:900}
    .summary-actions{display:flex;gap:10px;flex-direction:column}
    .summary-actions .btn{width:100%}

    /* Toast */
    .toast{
      position:fixed;right:20px;bottom:20px;background:#111;padding:12px 16px;border-radius:10px;color:#fff;box-shadow:0 10px 30px rgba(0,0,0,0.6);display:none;z-index:200;
    }

    /* Modal */
    .modal-backdrop{position:fixed;inset:0;background:rgba(2,6,23,0.7);display:none;align-items:center;justify-content:center;z-index:220}
    .modal{background:var(--card);width:520px;max-width:94%;padding:16px;border-radius:12px;color:#fff}
    .modal h3{margin-top:0}
    .modal .actions{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}

    /* Empty */
    .empty{padding:40px;text-align:center;background:var(--glass);border-radius:12px;color:var(--muted)}

    /* Responsive */
    @media (max-width:980px){
      .layout{grid-template-columns:1fr}
      .summary-card{position:relative;top:0}
    }
    @media (max-width:760px){
      .cart-table{display:none}
      .card-list{display:flex}
      .nav-links{flex-wrap:wrap}
    }
  </style>
</head>
<body>
  <div class="wrap">
    <nav class="nav" role="navigation" aria-label="Main navigation">
      <div class="brand">
        <a href="index.php" style="display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit">
          <img src="images/homephoto.jpg" alt="Cafe logo">
          <div>
            <h1>Cafe Management</h1>
            <div class="muted" style="font-size:13px">Cart & Checkout</div>
          </div>
        </a>
      </div>

      <div class="nav-links">
        <a href="categories.php">Menu</a>
        <a href="products.php" class="btn-ghost">Continue shopping</a>
        <a href="/mnt/data/cafevedio.mp4" class="cta">Layout Video</a>
      </div>
    </nav>

    <div class="layout">
      <main class="main-card" aria-live="polite">
        <h2>Cart</h2>
        <div class="muted">Review items, change quantity or remove items. When ready — place the order.</div>

        <div class="table-wrap" id="tableWrap" aria-hidden="false">
          <table class="cart-table" role="table" aria-label="Cart items">
            <thead>
              <tr>
                <th>Item</th>
                <th style="width:110px">Unit</th>
                <th style="width:120px">Qty</th>
                <th style="width:110px" class="right">Line</th>
                <th style="width:90px"></th>
              </tr>
            </thead>
            <tbody id="cartTbody">
              <!-- rendered by JS -->
            </tbody>
          </table>
        </div>

        <!-- mobile card list -->
        <div class="card-list" id="cardList" aria-hidden="true">
          <!-- JS will populate mobile card view -->
        </div>

        <div id="emptyArea" style="margin-top:12px"></div>
      </main>

      <aside class="summary-card" aria-label="Order summary">
        <h3 style="margin:0 0 8px">Order summary</h3>
        <div class="muted">Items in cart</div>
        <div style="margin-top:12px">
          <div class="summary-row"><div>Subtotal</div><div id="subtotalText"><?php echo $currency ?> 0.00</div></div>
          <div class="summary-row" style="display:none" id="taxRow"><div>Tax</div><div id="taxText"><?php echo $currency ?> 0.00</div></div>
          <div style="border-top:1px dashed rgba(255,255,255,0.04);margin-top:12px;padding-top:12px">
            <div class="summary-row"><div class="summary-total">Total</div><div class="summary-total" id="totalText"><?php echo $currency ?> 0.00</div></div>
          </div>
        </div>

        <div class="summary-actions" style="margin-top:14px">
          <button id="clearCartBtn" class="btn btn-danger">Clear Cart</button>
          <button id="placeOrderBtn" class="btn btn-primary">Place Order</button>
          <a href="categories.php" class="btn btn-ghost" style="text-align:center">Back to Menu</a>
        </div>

        <div style="margin-top:12px;color:var(--muted);font-size:13px;text-align:center">
          Layout video: <a href="/mnt/data/cafevedio.mp4" style="color:var(--primary)">Open</a>
        </div>
      </aside>
    </div>
  </div>

  <!-- Toast -->
  <div id="toast" class="toast" role="status" aria-live="polite"></div>

  <!-- Confirm Place Order Modal (updated to include payment mode) -->
  <div id="modal" class="modal-backdrop" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-label="Place order confirmation">
      <h3>Place order</h3>
      <p class="muted" id="modalSummary">You're about to place an order.</p>

      <label style="display:block;margin-top:8px">Customer name (optional)
        <input id="customerName" type="text" placeholder="Walk-in" style="width:100%;padding:8px;margin-top:6px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:#fff">
      </label>

      <!-- Payment mode selector -->
      <div style="margin-top:10px">
        <div class="muted" style="margin-bottom:6px">Payment mode</div>
        <label style="margin-right:12px"><input type="radio" name="paymentMode" value="offline" id="payOffline" checked> Offline (Cash)</label>
        <label><input type="radio" name="paymentMode" value="online" id="payOnline"> Online (Card/UPI)</label>
      </div>

      <div class="actions" style="margin-top:14px">
        <button id="modalCancel" class="btn btn-ghost">Cancel</button>
        <button id="modalConfirm" class="btn btn-primary">Confirm & Place</button>
      </div>
    </div>
  </div>

<script>
/*
  Cart logic
  - Uses localStorage key 'cafecart_v1'
  - Cart item: { product_id, name, unit_price, quantity, photo, line_total }
*/

const CART_KEY = 'cafecart_v1';
const currency = <?php echo json_encode($currency); ?>;

// DOM
const cartTbody = document.getElementById('cartTbody');
const cardList = document.getElementById('cardList');
const subtotalText = document.getElementById('subtotalText');
const totalText = document.getElementById('totalText');
const emptyArea = document.getElementById('emptyArea');
const tableWrap = document.getElementById('tableWrap');
const toast = document.getElementById('toast');
const modal = document.getElementById('modal');
const modalSummary = document.getElementById('modalSummary');
const customerNameInput = document.getElementById('customerName');
const modalCancel = document.getElementById('modalCancel');
const modalConfirm = document.getElementById('modalConfirm');

function getCart(){
  try {
    return JSON.parse(localStorage.getItem(CART_KEY) || '[]');
  } catch (e) { return []; }
}
function saveCart(cart){
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  renderCart();
  updateCartCount(); // update header counts if needed
}
function setToast(msg, time=1800){
  toast.textContent = msg;
  toast.style.display = 'block';
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(()=> toast.style.display = 'none', time);
}
function formatMoney(v){
  return Number(v).toFixed(2);
}

function computeTotals(cart){
  let subtotal = 0;
  cart.forEach(it => subtotal += Number(it.unit_price) * Number(it.quantity));
  // If you want to add tax/service: compute here
  const total = Number(subtotal.toFixed(2));
  return { subtotal: total, total: total };
}

function renderCart(){
  const cart = getCart();
  // desktop table
  cartTbody.innerHTML = '';
  cardList.innerHTML = '';
  if (!cart || cart.length === 0){
    tableWrap.style.display = 'none';
    cardList.style.display = 'none';
    emptyArea.innerHTML = '<div class="empty"><strong>Your cart is empty</strong><div class="muted" style="margin-top:6px">Add items from the menu to create an order.</div></div>';
    subtotalText.textContent = currency + ' 0.00';
    totalText.textContent = currency + ' 0.00';
    return;
  }
  emptyArea.innerHTML = '';
  tableWrap.style.display = '';
  // build rows
  cart.forEach((it, idx) => {
    const up = Number(it.unit_price);
    const qty = Number(it.quantity);
    const line = Number((up * qty).toFixed(2));
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td style="display:flex;gap:12px;align-items:center">
        <img src="${escapeHtml(it.photo || 'images/default-product.jpg')}" alt="" class="product-img">
        <div>
          <div style="font-weight:800">${escapeHtml(it.name)}</div>
          <div class="muted" style="font-size:12px">${it.product_id ? 'ID: ' + escapeHtml(it.product_id) : ''}</div>
        </div>
      </td>
      <td>${currency} ${formatMoney(up)}</td>
      <td>
        <input type="number" min="1" value="${qty}" data-idx="${idx}" class="qty-input" aria-label="Quantity for ${escapeHtml(it.name)}">
      </td>
      <td class="right">${currency} ${formatMoney(line)}</td>
      <td class="right"><button class="btn btn-danger btn-remove" data-idx="${idx}">Remove</button></td>
    `;
    cartTbody.appendChild(tr);

    // mobile card
    const card = document.createElement('div');
    card.className = 'card-item';
    card.innerHTML = `
      <img src="${escapeHtml(it.photo || 'images/default-product.jpg')}" alt="" class="product-img" style="flex-shrink:0">
      <div class="info">
        <div style="font-weight:800">${escapeHtml(it.name)}</div>
        <div class="muted" style="font-size:13px">${currency} ${formatMoney(up)} • Qty: <strong>${qty}</strong></div>
      </div>
      <div style="text-align:right">
        <div style="font-weight:800">${currency} ${formatMoney(line)}</div>
        <div style="margin-top:6px"><button class="btn btn-primary btn-remove-mobile" data-idx="${idx}">Remove</button></div>
      </div>
    `;
    cardList.appendChild(card);
  });

  // add listeners
  document.querySelectorAll('.qty-input').forEach(inp => {
    inp.addEventListener('change', (e) => {
      let val = parseInt(inp.value, 10) || 1;
      if (val < 1) val = 1;
      const idx = parseInt(inp.getAttribute('data-idx'), 10);
      const cart = getCart();
      if (cart[idx]) {
        cart[idx].quantity = val;
        cart[idx].line_total = Number((cart[idx].unit_price * cart[idx].quantity).toFixed(2));
        saveCart(cart);
      }
    });
  });

  document.querySelectorAll('.btn-remove').forEach(b => {
    b.addEventListener('click', (e) => {
      const idx = parseInt(b.getAttribute('data-idx'), 10);
      const cart = getCart();
      if (cart[idx]) {
        cart.splice(idx, 1);
        saveCart(cart);
        setToast('Item removed');
      }
    });
  });
  document.querySelectorAll('.btn-remove-mobile').forEach(b => {
    b.addEventListener('click', (e) => {
      const idx = parseInt(b.getAttribute('data-idx'), 10);
      const cart = getCart();
      if (cart[idx]) {
        cart.splice(idx, 1);
        saveCart(cart);
        setToast('Item removed');
      }
    });
  });

  // totals
  const totals = computeTotals(cart);
  subtotalText.textContent = currency + ' ' + formatMoney(totals.subtotal);
  totalText.textContent = currency + ' ' + formatMoney(totals.total);
  // mobile show card list
  // show card list only on narrow screens
  if (window.innerWidth <= 760) {
    cardList.style.display = 'flex';
    tableWrap.style.display = 'none';
  } else {
    cardList.style.display = 'none';
    tableWrap.style.display = '';
  }
}

function clearCart(){
  if (!confirm('Clear entire cart?')) return;
  localStorage.removeItem(CART_KEY);
  renderCart();
  setToast('Cart cleared');
}

// escape helper
function escapeHtml(s){
  if (!s) return '';
  return String(s).replace(/[&<>"'`=\/]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'}[c]; });
}

/* Buttons */
document.getElementById('clearCartBtn').addEventListener('click', clearCart);

document.getElementById('placeOrderBtn').addEventListener('click', () => {
  const cart = getCart();
  if (!cart || cart.length === 0) {
    setToast('Your cart is empty');
    return;
  }
  // Show modal summary
  const totals = computeTotals(cart);
  modalSummary.textContent = `You are placing an order for ${cart.length} item(s) — total ${currency} ${formatMoney(totals.total)}.`;
  customerNameInput.value = 'Walk-in';
  // default payment mode: offline (already checked in HTML)
  modal.style.display = 'flex';
  modal.setAttribute('aria-hidden', 'false');
});

// modal handlers
modalCancel.addEventListener('click', () => {
  modal.style.display = 'none';
  modal.setAttribute('aria-hidden', 'true');
});

modalConfirm.addEventListener('click', async () => {
  const cart = getCart();
  if (!cart || cart.length === 0) { modal.style.display='none'; return; }
  const items = cart.map(it => ({
    product_id: it.product_id || 0,
    product_name: it.name,
    unit_price: Number(it.unit_price),
    quantity: Number(it.quantity),
    line_total: Number((Number(it.unit_price) * Number(it.quantity)).toFixed(2))
  }));
  const totals = computeTotals(cart);

  // read payment mode (offline/online)
  let paymentMode = 'offline';
  const pmSel = document.querySelector('input[name="paymentMode"]:checked');
  if (pmSel) paymentMode = pmSel.value === 'online' ? 'online' : 'offline';

  const payload = {
    customer_name: (customerNameInput.value || 'Walk-in').trim() || 'Walk-in',
    items: items,
    total_amount: totals.total,
    paid_amount: totals.total,
    payment_mode: paymentMode
  };

  // UI feedback
  modalConfirm.disabled = true;
  modalConfirm.textContent = 'Placing...';
  try {
    const res = await fetch('place_order.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    if (!res.ok) throw new Error('Network error: ' + res.status);
    const data = await res.json();
    if (data && data.success && data.order_id) {
      // success
      localStorage.removeItem(CART_KEY);
      renderCart();
      setToast('Order placed. Opening receipt...');
      modal.style.display='none';
      modal.setAttribute('aria-hidden','true');
      // open print receipt in a new tab
      window.open('print_bill.php?order_id=' + encodeURIComponent(data.order_id), '_blank');
    } else {
      const msg = (data && data.message) ? data.message : 'Failed to place order';
      setToast(msg);
    }
  } catch (err) {
    console.error(err);
    setToast('Error: ' + err.message);
  } finally {
    modalConfirm.disabled = false;
    modalConfirm.textContent = 'Confirm & Place';
  }
});

/* init */
window.addEventListener('resize', renderCart);
renderCart();

// keep header cart count in sync (if other pages show cart)
function updateCartCount(){
  try {
    const count = getCart().reduce((s,i)=> s + Number(i.quantity||0), 0);
    // find any badge element
    const badge = document.querySelectorAll('.cart-badge');
    badge.forEach(b => b.textContent = count);
  } catch(e){}
}
updateCartCount();

</script>
</body>
</html>
