<?php
// products.php - stylish, responsive product listing with search, sort, preview modal and add-to-cart
require_once 'databasecon.php';

// get category id from query
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// fetch category info (if any)
$category = null;
if ($category_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT category_id, name, slug, description FROM categories WHERE category_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $category = mysqli_fetch_assoc($res);
    }
    mysqli_stmt_close($stmt);
}

// fetch products (either for this category or all if no category)
$products = [];
if ($category) {
    $stmt = mysqli_prepare($conn, "SELECT product_id, category_id, name, slug, price, photo, description, available FROM products WHERE category_id = ? AND available = 1 ORDER BY name ASC");
    mysqli_stmt_bind_param($stmt, "i", $category_id);
} else {
    $stmt = mysqli_prepare($conn, "SELECT product_id, category_id, name, slug, price, photo, description, available FROM products WHERE available = 1 ORDER BY category_id, name ASC");
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $products[] = $row;
    }
    mysqli_free_result($res);
}
mysqli_stmt_close($stmt);

/**
 * Determine image path for a product.
 * Looks into category-specific folders first, then falls back to default.
 */
function product_image_path($photo, $slug, $category_id) {
    $base_folders = [
        1 => 'images/coffees/',
        2 => 'images/tea/',
        3 => 'images/dessertes/',
        4 => 'images/comboes/',
    ];

    $slug_clean = strtolower(trim($slug));
    $slug_clean = str_replace(' ', '_', $slug_clean);
    $slug_clean = preg_replace('/[^a-z0-9_\-]/', '', $slug_clean);

    $extensions = ['.jpg', '.jpeg', '.png', '.webp'];
    $folder = isset($base_folders[$category_id]) ? $base_folders[$category_id] : 'images/';

    // explicit photo
    if (!empty($photo)) {
        $candidates = [
            $folder . $photo,
            'assets/uploads/' . $photo,
            'images/' . $photo
        ];
        foreach ($candidates as $c) if (file_exists($c)) return $c;
        $info = pathinfo($photo);
        if (!isset($info['extension'])) {
            foreach ($extensions as $ext) {
                $c = $folder . $photo . $ext;
                if (file_exists($c)) return $c;
                $c = 'assets/uploads/' . $photo . $ext;
                if (file_exists($c)) return $c;
            }
        }
    }

    // slug based
    foreach ($extensions as $ext) {
        $p = $folder . $slug_clean . $ext;
        if (file_exists($p)) return $p;
        $p2 = $folder . $slug . $ext;
        if (file_exists($p2)) return $p2;
    }
    // nodash
    $slug_nodash = str_replace(['-','_'],'', $slug_clean);
    foreach ($extensions as $ext) {
        $p = $folder . $slug_nodash . $ext;
        if (file_exists($p)) return $p;
    }
    // assets uploads try
    foreach ($extensions as $ext) {
        $p = 'assets/uploads/' . $slug_clean . $ext;
        if (file_exists($p)) return $p;
    }

    $default = 'images/default-product.jpg';
    if (file_exists($default)) return $default;

    return 'data:image/gif;base64,R0lGODlhAQABAAAAACw=';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title><?php echo $category ? htmlspecialchars($category['name']) . " — " : ""; ?>Products</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="assets/css/base.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
    /* page styles */
    :root{
      --bg:#0b1220; --card:#0f1724; --muted:#9aa6b2; --accent:#ff8c00; --primary:#2f8cff; --radius:12px;
    }
    html,body{height:100%;margin:0;font-family:Inter, "Segoe UI", Roboto, Arial, sans-serif;background:linear-gradient(180deg,#071022,#0d1624);color:#fff}
    a{color:inherit}
    .container{max-width:1100px;margin:28px auto;padding:18px}
    header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
    header h1{font-size:22px;margin:0}
    .note{color:var(--muted);font-size:14px}
    .controls{display:flex;gap:12px;align-items:center}
    .controls a{color:var(--muted);text-decoration:none;padding:8px 12px;border-radius:10px}
    .controls a.cta{background:var(--accent);color:#111;font-weight:800}

    .toolbar{display:flex;gap:12px;align-items:center;margin-bottom:14px;flex-wrap:wrap}
    .searchbox{display:flex;align-items:center;background:rgba(255,255,255,0.03);padding:8px 10px;border-radius:10px;min-width:220px}
    .searchbox input{background:transparent;border:0;color:#fff;outline:none;padding:6px;width:220px}
    .sort{background:rgba(255,255,255,0.03);padding:8px;border-radius:10px;color:var(--muted)}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px}

    .product{
      background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-radius:12px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.6);
      transition:transform .22s, box-shadow .22s;
      border:1px solid rgba(255,255,255,0.02);
    }
    .product:hover{transform:translateY(-8px);box-shadow:0 20px 50px rgba(0,0,0,0.8)}
    .product .image{height:170px;overflow:hidden}
    .product .image img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
    .product:hover .image img{transform:scale(1.04)}
    .product .body{padding:12px}
    .product h3{margin:0;font-size:16px}
    .product p.desc{color:var(--muted);font-size:13px;height:44px;overflow:hidden;margin:8px 0}
    .price-row{display:flex;align-items:center;justify-content:space-between;gap:8px}
    .price{font-weight:800;font-size:16px}
    .actions{display:flex;align-items:center;gap:8px;margin-top:10px}
    .qty{width:62px;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:#fff}
    .btn-add{background:var(--primary);color:#fff;padding:9px 12px;border-radius:8px;border:0;cursor:pointer;font-weight:800}
    .btn-preview{background:transparent;border:1px solid rgba(255,255,255,0.06);padding:8px;border-radius:8px;color:var(--muted)}
    .cart-badge{background:#ff3b30;color:#fff;padding:6px 8px;border-radius:18px;font-weight:800;margin-left:6px}

    /* modal */
    .modal-backdrop{position:fixed;inset:0;background:rgba(2,6,23,0.75);display:none;align-items:center;justify-content:center;z-index:120}
    .modal{background:var(--card);border-radius:12px;max-width:900px;width:96%;overflow:hidden;display:flex;gap:12px}
    .modal .left{width:48%;min-width:260px}
    .modal .left img{width:100%;height:100%;object-fit:cover;display:block}
    .modal .right{padding:18px;color:#fff}
    .close-btn{background:transparent;border:0;color:var(--muted);font-weight:700;cursor:pointer}

    /* toast */
    .toast{position:fixed;right:20px;bottom:20px;background:#111;padding:12px 16px;border-radius:10px;color:#fff;box-shadow:0 8px 30px rgba(0,0,0,0.6);display:none;z-index:150}

    @media (max-width:880px){ .modal{flex-direction:column} .modal .left{width:100%} .product .image{height:140px} }
    @media (max-width:480px){ .grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr))} .qty{width:56px} }
  </style>
</head>
<body>
  <div class="container" role="main">
    <header>
      <div>
        <h1><?php echo $category ? htmlspecialchars($category['name']) : "All Products"; ?></h1>
        <div class="note"><?php echo $category ? htmlspecialchars($category['description']) : "Choose items and add to cart"; ?></div>
      </div>

      <div class="controls" aria-hidden="false">
        <a href="categories.php" class="btn-sub">← Categories</a>
        <a href="cart.php" class="btn-sub">View Cart <span id="cartCount" class="cart-badge">0</span></a>
      </div>
    </header>

    <div class="toolbar" role="toolbar" aria-label="Filter and sort">
      <div class="searchbox" role="search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" style="opacity:.9" aria-hidden="true"><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input id="searchInput" type="search" placeholder="Search products..." aria-label="Search products">
      </div>
      <select id="sortSelect" class="sort" aria-label="Sort products">
        <option value="name_asc">Name: A → Z</option>
        <option value="name_desc">Name: Z → A</option>
        <option value="price_asc">Price: Low → High</option>
        <option value="price_desc">Price: High → Low</option>
      </select>
      <div style="margin-left:auto;color:var(--muted);font-size:14px">Layout video: <a href="/mnt/data/cafevedio.mp4" style="color:var(--primary)">open</a></div>
    </div>

    <?php if (empty($products)): ?>
      <p class="note">No products found in this category.</p>
    <?php else: ?>
      <section id="productsGrid" class="grid" aria-live="polite">
        <?php foreach ($products as $prod):
            $img = product_image_path($prod['photo'], $prod['slug'], (int)$prod['category_id']);
            // Resolve absolute path (relative URL) for front-end data-photo
            $img_url = htmlspecialchars($img);
        ?>
        <article class="product" data-name="<?php echo htmlspecialchars(strtolower($prod['name'])); ?>" data-price="<?php echo (float)$prod['price']; ?>" data-id="<?php echo (int)$prod['product_id']; ?>">
          <a class="image" href="javascript:void(0)" data-preview="<?php echo $img_url; ?>" data-name="<?php echo htmlspecialchars($prod['name'], ENT_QUOTES); ?>" data-desc="<?php echo htmlspecialchars($prod['description'], ENT_QUOTES); ?>" data-price="<?php echo (float)$prod['price']; ?>" aria-label="Preview <?php echo htmlspecialchars($prod['name']); ?>">
            <img src="<?php echo $img_url; ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>">
          </a>
          <div class="body">
            <h3><?php echo htmlspecialchars($prod['name']); ?></h3>
            <p class="desc"><?php echo htmlspecialchars($prod['description']); ?></p>

            <div class="price-row">
              <div class="price">₹ <?php echo number_format($prod['price'], 2); ?></div>
              <div style="display:flex;align-items:center;gap:8px">
                <input class="qty" type="number" min="1" value="1" aria-label="Quantity for <?php echo htmlspecialchars($prod['name']); ?>">
                <button class="btn-add" 
                        data-id="<?php echo (int)$prod['product_id']; ?>"
                        data-name="<?php echo htmlspecialchars($prod['name'], ENT_QUOTES); ?>"
                        data-price="<?php echo (float)$prod['price']; ?>"
                        data-photo="<?php echo $img_url; ?>">
                  Add
                </button>
              </div>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <footer style="margin-top:22px;text-align:center;color:var(--muted);font-size:13px">
      <small>If images are missing confirm filenames or update <code>products.photo</code> values in database.</small>
    </footer>
  </div>

  <!-- modal -->
  <div id="modalBackdrop" class="modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" role="document">
      <div class="left"><img id="modalImg" src="" alt=""></div>
      <div class="right">
        <button class="close-btn" id="modalClose">Close ✕</button>
        <h3 id="modalTitle"></h3>
        <p id="modalDesc" style="color:var(--muted)"></p>
        <div style="margin-top:12px;font-weight:800" id="modalPrice"></div>
        <div style="margin-top:14px">
          <a id="modalAdd" class="btn-add" href="javascript:void(0)">Add to cart</a>
        </div>
      </div>
    </div>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite"></div>

<script>
  // utilities
  const CART_KEY = 'cafecart_v1';
  function getCart(){ try { return JSON.parse(localStorage.getItem(CART_KEY)||'[]') } catch(e){ return [] } }
  function saveCart(c){ localStorage.setItem(CART_KEY, JSON.stringify(c)); updateCartCount(); }
  function updateCartCount(){ const el = document.getElementById('cartCount'); if(!el) return; const cart = getCart(); const tot = cart.reduce((s,i)=>s+ (i.quantity||0),0); el.textContent = tot; }

  // toast
  function showToast(msg, time=1600){
    const t = document.getElementById('toast'); t.textContent = msg; t.style.display='block';
    setTimeout(()=>{ t.style.display='none' }, time);
  }

  // Add to cart handler (delegation)
  document.addEventListener('click', function(e){
    const addBtn = e.target.closest('.btn-add');
    if (!addBtn) return;
    const id = addBtn.getAttribute('data-id');
    const name = addBtn.getAttribute('data-name');
    const price = parseFloat(addBtn.getAttribute('data-price')) || 0;
    const photo = addBtn.getAttribute('data-photo') || '';
    // try find qty in same product card
    const card = addBtn.closest('.product');
    const qtyInput = card ? card.querySelector('.qty') : null;
    let qty = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;
    if (qty < 1) qty = 1;

    let cart = getCart();
    const idx = cart.findIndex(i => i.product_id == id);
    if (idx > -1){
      cart[idx].quantity = (cart[idx].quantity || 0) + qty;
      cart[idx].line_total = parseFloat((cart[idx].unit_price * cart[idx].quantity).toFixed(2));
    } else {
      cart.push({ product_id: id, name: name, unit_price: parseFloat(price.toFixed(2)), quantity: qty, photo: photo, line_total: parseFloat((price*qty).toFixed(2)) });
    }
    saveCart(cart);

    // feedback
    addBtn.textContent = 'Added ✓';
    addBtn.disabled = true;
    setTimeout(()=>{ addBtn.textContent = 'Add'; addBtn.disabled = false }, 900);
    showToast(`${name} added to cart`);
  });

  // preview modal
  const modalBackdrop = document.getElementById('modalBackdrop');
  const modalImg = document.getElementById('modalImg');
  const modalTitle = document.getElementById('modalTitle');
  const modalDesc = document.getElementById('modalDesc');
  const modalPrice = document.getElementById('modalPrice');
  const modalAdd = document.getElementById('modalAdd');
  const modalClose = document.getElementById('modalClose');

  document.querySelectorAll('.image').forEach(imgEl => {
    imgEl.addEventListener('click', (e)=>{
      const src = imgEl.getAttribute('data-preview') || imgEl.querySelector('img').src;
      const name = imgEl.getAttribute('data-name') || '';
      const desc = imgEl.getAttribute('data-desc') || '';
      const price = imgEl.getAttribute('data-price') || '';
      modalImg.src = src;
      modalTitle.textContent = name;
      modalDesc.textContent = desc;
      modalPrice.textContent = price ? ('₹ ' + parseFloat(price).toFixed(2)) : '';
      modalAdd.dataset.id = imgEl.closest('.product').getAttribute('data-id');
      modalAdd.dataset.name = name;
      modalAdd.dataset.price = price;
      modalAdd.dataset.photo = src;
      modalBackdrop.style.display = 'flex';
      modalBackdrop.setAttribute('aria-hidden','false');
    });
  });

  modalClose.addEventListener('click', closeModal);
  modalBackdrop.addEventListener('click', function(e){
    if (e.target === modalBackdrop) closeModal();
  });
  function closeModal(){
    modalBackdrop.style.display='none';
    modalBackdrop.setAttribute('aria-hidden','true');
    modalImg.src = '';
  }

  // Add from modal
  modalAdd.addEventListener('click', function(e){
    const id = modalAdd.dataset.id;
    const name = modalAdd.dataset.name;
    const price = parseFloat(modalAdd.dataset.price) || 0;
    const photo = modalAdd.dataset.photo || '';
    let cart = getCart();
    const idx = cart.findIndex(i=>i.product_id==id);
    if (idx>-1){ cart[idx].quantity = (cart[idx].quantity||0) + 1; cart[idx].line_total = parseFloat((cart[idx].unit_price * cart[idx].quantity).toFixed(2)); }
    else cart.push({ product_id:id, name:name, unit_price:parseFloat(price.toFixed(2)), quantity:1, photo:photo, line_total:parseFloat(price.toFixed(2)) });
    saveCart(cart);
    showToast(`${name} added to cart`);
    closeModal();
  });

  // search + sort
  const searchInput = document.getElementById('searchInput');
  const sortSelect = document.getElementById('sortSelect');
  const productsGrid = document.getElementById('productsGrid');

  function filterAndSort(){
    const q = (searchInput.value || '').trim().toLowerCase();
    const sort = sortSelect.value;
    const cards = Array.from(productsGrid.querySelectorAll('.product'));
    // filter
    let visible = cards.filter(c => {
      const name = c.getAttribute('data-name') || '';
      return name.indexOf(q) !== -1;
    });
    // sort
    visible.sort((a,b)=>{
      if (sort === 'name_asc') return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
      if (sort === 'name_desc') return b.getAttribute('data-name').localeCompare(a.getAttribute('data-name'));
      const pa = parseFloat(a.getAttribute('data-price')||0), pb = parseFloat(b.getAttribute('data-price')||0);
      if (sort === 'price_asc') return pa - pb;
      if (sort === 'price_desc') return pb - pa;
      return 0;
    });
    // re-attach in order and hide/show others
    cards.forEach(c => c.style.display = 'none');
    visible.forEach(v => { v.style.display = ''; productsGrid.appendChild(v); });
  }

  searchInput.addEventListener('input', filterAndSort);
  sortSelect.addEventListener('change', filterAndSort);

  // keyboard: enter on product opens preview
  document.querySelectorAll('.product').forEach(p=>{
    p.addEventListener('keydown', e=>{
      if (e.key === 'Enter') {
        const imgLink = p.querySelector('.image');
        if (imgLink) imgLink.click();
      }
    });
  });

  // init
  updateCartCount();
  filterAndSort();
</script>
</body>
</html>