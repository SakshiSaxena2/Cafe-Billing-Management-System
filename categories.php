<?php
// index.php
// Show all categories using images from images/categoriesphoto/

require_once 'databasecon.php';

// fetch categories
$sql = "SELECT category_id, name, slug, description FROM categories ORDER BY name ASC";
$res = mysqli_query($conn, $sql);

$categories = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $categories[] = $row;
    }
    mysqli_free_result($res);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Cafe — Categories</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <!-- Project CSS (optional, but recommended) -->
  <link rel="stylesheet" href="assets/css/base.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
    :root{
      --bg: #0b1220;
      --card: #0f1724;
      --muted: #9aa6b2;
      --accent: #ff8c00;
      --primary: #2f8cff;
      --glass: rgba(255,255,255,0.03);
      --radius: 12px;
    }

    html,body{height:100%;margin:0;font-family:Inter, "Segoe UI", Roboto, Arial, sans-serif;background:linear-gradient(180deg,#071022,#0d1624);color:#fff}
    a{color:inherit}
    .wrap{max-width:1100px;margin:26px auto;padding:16px}

    /* NAV */
    .nav {
      position:sticky; top:12px; z-index:80;
      display:flex;align-items:center;justify-content:space-between;
      gap:12px;padding:10px 16px;margin-bottom:20px;
      background:linear-gradient(90deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-radius:14px;box-shadow:0 10px 30px rgba(2,6,23,0.6);backdrop-filter:blur(6px);
    }
    .brand{display:flex;gap:12px;align-items:center}
    .brand img{width:46px;height:46px;border-radius:10px;object-fit:cover}
    .brand .title{font-weight:800;font-size:16px}
    .nav .links{display:flex;gap:10px;align-items:center}
    .nav .links a{padding:8px 12px;border-radius:10px;font-weight:700;color:var(--muted);text-decoration:none}
    .nav .links a.cta{background:var(--accent);color:#111}
    .nav .links a:focus{outline:3px solid rgba(47,140,255,0.12)}

    /* header area */
    .topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
    .search {
      display:flex;align-items:center;gap:8px;background:var(--glass);padding:8px;border-radius:10px;width:100%;max-width:560px;
    }
    .search input{border:0;background:transparent;color:#fff;padding:8px;outline:none;font-size:15px;width:100%}
    .cart-link{display:flex;align-items:center;gap:8px}

    /* grid */
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
    .card{
      background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-radius:12px;overflow:hidden;box-shadow:0 10px 30px rgba(2,6,23,0.6);
      transform:translateY(0);transition:transform .22s ease,box-shadow .22s ease;
      cursor:pointer;border:1px solid rgba(255,255,255,0.02);
    }
    .card:focus-within, .card:hover{transform:translateY(-8px);box-shadow:0 20px 50px rgba(2,6,23,0.7)}
    .card .image{height:140px;overflow:hidden}
    .card .image img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s ease}
    .card:hover .image img{transform:scale(1.04)}
    .card .body{padding:12px}
    .card h3{margin:0;font-size:18px}
    .card p{margin:6px 0 10px;color:var(--muted);font-size:14px}
    .card .btn-row{display:flex;justify-content:center;padding-bottom:12px}
    .card a.btn{display:inline-block;background:var(--primary);color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none;font-weight:700}

    .note{color:var(--muted);font-size:14px;text-align:center;margin-top:10px}

    /* empty */
    .empty{background:var(--glass);padding:24px;border-radius:10px;text-align:center;color:var(--muted)}

    /* small cart badge */
    .cart-badge{background:#ff3b30;color:#fff;padding:6px 8px;border-radius:18px;font-weight:800}

    /* responsive */
    @media (max-width:760px){ .grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr))} .nav{flex-direction:column;align-items:flex-start} }
    @media (max-width:420px){ .nav .links{flex-wrap:wrap} .search{max-width:100%} .card .image{height:120px} }
  </style>
</head>

<body>
  <div class="wrap" role="main">
    <nav class="nav" role="navigation" aria-label="Main navigation">
      <div class="brand" title="Cafe Management">
        <a href="home.php" style="display:flex;gap:10px;align-items:center;text-decoration:none;color:inherit">
          <img src="images/homephoto.jpg" alt="logo">
          <div>
            <div class="title">Cafe Management</div>
            <div style="font-size:12px;color:var(--muted);margin-top:3px">Fresh • Warm • Friendly</div>
          </div>
        </a>
      </div>

      <div style="display:flex;align-items:center;gap:12px">
        <div class="links" role="menu" aria-label="Main links">
          <a href="index.php" role="menuitem">Home</a>
          <a href="categories.php" role="menuitem" aria-current="page">Categories</a>
          <a href="cart.php" role="menuitem">Cart <span id="cartCount" class="cart-badge">0</span></a>
          <a href="admin/" role="menuitem">Admin</a>
          <a href="/mnt/data/cafevedio.mp4" role="menuitem" class="cta">Layout Video</a>
        </div>
      </div>
    </nav>

    <div class="topbar" role="region" aria-label="Category tools">
      <div>
        <h1 style="margin:0;font-size:22px">Categories</h1>
        <div style="color:var(--muted);margin-top:6px">Choose a category to view products and add items to cart.</div>
      </div>

      <div style="display:flex;align-items:center;gap:12px">
        <div class="search" role="search" aria-label="Search categories">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" style="opacity:.8" aria-hidden="true"><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          <input id="searchInput" type="search" placeholder="Search categories..." aria-label="Search categories">
        </div>
      </div>
    </div>

    <?php if (empty($categories)): ?>
      <div class="empty">No categories found in database. Add categories from the Admin panel.</div>
    <?php else: ?>
      <div id="grid" class="grid" aria-live="polite">
        <?php foreach($categories as $cat):
            $slug = strtolower(trim($cat['slug']));
            $image_path = "images/categoriesphoto/" . $slug . ".jpg";
            if (!file_exists($image_path)) $image_path = "images/categoriesphoto/default.jpg";
        ?>
        <article class="card" tabindex="0" data-name="<?php echo htmlspecialchars(strtolower($cat['name'])); ?>">
          <a class="image" href="products.php?category_id=<?php echo (int)$cat['category_id']; ?>" title="View <?php echo htmlspecialchars($cat['name']); ?>">
            <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>">
          </a>
          <div class="body">
            <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
            <p><?php echo nl2br(htmlspecialchars($cat['description'])); ?></p>
          </div>
          <div class="btn-row">
            <a class="btn" href="products.php?category_id=<?php echo (int)$cat['category_id']; ?>">View Items</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div style="margin-top:20px;text-align:center;color:var(--muted)" class="note">
      Tip: Use the search box to quickly filter categories.
    </div>
  </div>

<script>
  // live search for categories
  const search = document.getElementById('searchInput');
  const grid = document.getElementById('grid');

  if (search && grid) {
    search.addEventListener('input', (e) => {
      const q = e.target.value.trim().toLowerCase();
      const cards = grid.querySelectorAll('.card');
      let visible = 0;
      cards.forEach(c => {
        const name = c.getAttribute('data-name') || '';
        if (name.indexOf(q) !== -1) {
          c.style.display = '';
          visible++;
        } else {
          c.style.display = 'none';
        }
      });
      // optional: announce if nothing found
      if (visible === 0) grid.setAttribute('aria-label', 'No categories match your search');
      else grid.setAttribute('aria-label', 'Categories');
    });
  }

  // cart count from localStorage (same key used elsewhere)
  const CART_KEY = 'cafecart_v1';
  function getCart() {
    try {
      return JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    } catch (e) {
      return [];
    }
  }
  function updateCartCount() {
    const countEl = document.getElementById('cartCount');
    const cart = getCart();
    const totalQty = cart.reduce((s, it) => s + (it.quantity || 0), 0);
    if (countEl) countEl.textContent = totalQty;
  }
  updateCartCount();

  // keyboard accessibility: press Enter on focused card to open products
  document.querySelectorAll('.card').forEach(card => {
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        const link = card.querySelector('.image');
        if (link) {
          window.location = link.getAttribute('href');
        }
      }
    });
  });
</script>
</body>
</html>
index.php