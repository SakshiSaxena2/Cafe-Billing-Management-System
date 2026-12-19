<?php
// home.php
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Cafe — Home</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <!-- Prefer using project CSS files if present -->
  <link rel="stylesheet" href="assets/css/base.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
    /* Page-specific styles (overrides if you also use base/layout.css) */
    :root{
      --bg: #0f1724;
      --glass: rgba(255,255,255,0.06);
      --accent: #ff8c00;
      --primary: #2f8cff;
      --muted: #cbd5e1;
      --radius: 12px;
    }

    html,body{height:100%;margin:0;font-family: "Segoe UI", Roboto, Arial, sans-serif;color:#fff}
    a{color:inherit}

    /* NAV */
    .nav {
      position: fixed;
      top: 18px;
      left: 50%;
      transform: translateX(-50%);
      width: calc(100% - 40px);
      max-width: 1100px;
      z-index: 60;
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:10px 16px;
      background: linear-gradient(90deg, rgba(0,0,0,0.20), rgba(0,0,0,0.08));
      border-radius: 14px;
      box-shadow: 0 8px 24px rgba(2,6,23,0.5);
      backdrop-filter: blur(6px);
      gap:12px;
    }
    .nav .brand {display:flex;gap:12px;align-items:center}
    .brand img{width:52px;height:52px;border-radius:10px;object-fit:cover}
    .brand h1{font-size:18px;margin:0;letter-spacing:0.6px}
    .nav .links{display:flex;gap:12px;align-items:center}
    .nav .links a{padding:8px 12px;border-radius:8px;font-weight:600;color:var(--muted);text-decoration:none}
    .nav .links a.cta{background:var(--accent);color:#111}
    .nav .links a:hover{transform:translateY(-1px);filter:brightness(1.05)}

    /* HERO */
    .hero{
      height:100vh;
      min-height:600px;
      position:relative;
      display:flex;
      align-items:center;
      justify-content:center;
      overflow:hidden;
      color:#fff;
      margin-top:8px;
    }
    .hero img.bg {
      position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;filter:contrast(1.05) brightness(0.55);
    }
    .hero .overlay{
      position:absolute;inset:0;background:linear-gradient(180deg, rgba(12,16,23,0.25), rgba(2,6,23,0.65));z-index:1;
    }
    .hero .content{
      position:relative;z-index:3;max-width:1100px;padding:28px;display:flex;gap:28px;align-items:center;
      width:100%;box-sizing:border-box;
    }
    .hero .left{flex:1; color:#fff}
    .hero h2{font-size:48px;margin:0 0 12px;line-height:1.02;text-transform:uppercase;letter-spacing:2px}
    .hero p.lead{font-size:18px;color:rgba(255,255,255,0.9);max-width:680px}
    .hero .actions{margin-top:18px;display:flex;gap:12px;flex-wrap:wrap}
    .btn-cta{background:var(--accent);color:#111;padding:12px 20px;border-radius:10px;font-weight:800;text-decoration:none}
    .btn-ghost{background:transparent;border:1px solid rgba(255,255,255,0.12);padding:10px 16px;border-radius:10px;color:var(--muted)}
    .hero .right{width:420px;display:flex;flex-direction:column;gap:12px;align-items:flex-end}

    /* Category preview */
    .cats{
      margin-top:-60px;
      max-width:1100px;
      margin-left:auto;margin-right:auto;
      padding:0 16px;
      z-index:50;position:relative;
      display:grid;
      grid-template-columns:repeat(4,1fr);
      gap:14px;
    }
    .cat-card{
      background:rgba(255,255,255,0.04);
      border-radius:12px;overflow:hidden;padding:0;display:flex;flex-direction:column;align-items:stretch;
      box-shadow:0 10px 30px rgba(2,6,23,0.45);
      transition:transform .22s ease, box-shadow .22s;
    }
    .cat-card:hover{transform:translateY(-6px);box-shadow:0 16px 40px rgba(2,6,23,0.6)}
    .cat-card img{width:100%;height:120px;object-fit:cover;display:block}
    .cat-card .body{padding:12px}
    .cat-card h4{margin:0;font-size:16px}
    .cat-card p{margin:6px 0 0;color:var(--muted);font-size:13px}

    /* About / footer */
    .about{max-width:1100px;margin:30px auto;padding:26px;background:linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.02));border-radius:14px;display:flex;gap:20px;align-items:center}
    .about .left{flex:1}
    .about .right{width:240px}
    footer{max-width:1100px;margin:26px auto;color:var(--muted);font-size:14px;padding:16px;text-align:center}

    /* Responsive */
    @media (max-width:1000px){
      .hero h2{font-size:40px}
      .cats{grid-template-columns:repeat(2,1fr)}
      .hero .right{display:none}
    }
    @media (max-width:600px){
      .nav{left:12px;right:12px;transform:none;width:calc(100% - 24px)}
      .hero{min-height:520px}
      .hero h2{font-size:26px}
      .hero p.lead{font-size:15px}
      .cats{grid-template-columns:1fr}
      .about{flex-direction:column;align-items:flex-start}
    }
  </style>
</head>
<body>

  <!-- NAV -->
  <nav class="nav" role="navigation" aria-label="Main site navigation">
    <div class="brand">
      <img src="images/homephoto.jpg" alt="logo" style="width:48px;height:48px;object-fit:cover;border-radius:10px;box-shadow:0 8px 20px rgba(0,0,0,0.4)">
      <div>
        <h1 style="font-size:16px;margin:0">Cafe Management</h1>
        <div style="font-size:12px;color:var(--muted)">Fresh • Warm • Friendly</div>
      </div>
    </div>

    <div class="links">
      <a href="index.php">Home</a>
      <a href="categories.php">Categories</a>
      <a href="cart.php">Cart</a>
      <a href="admin/">Admin</a>
      <!-- local video path (you uploaded) -->
      <a href="/mnt/data/cafevedio.mp4" class="cta" title="Layout video">Layout Video</a>
    </div>
  </nav>

  <!-- HERO -->
  <section class="hero" role="banner" aria-label="Hero section">
    <img class="bg" src="images/homephoto.jpg" alt="Cafe background">
    <div class="overlay" aria-hidden="true"></div>

    <div class="content">
      <div class="left">
        <h2>Warm coffee. Sweet moments.</h2>
        <p class="lead">Handcrafted beverages, freshly baked desserts and thoughtfully curated combos — made with love. Choose your category, pick items, and get a printer-ready bill in one click.</p>

        <div class="actions">
          <a href="categories.php" class="btn-cta">View All Categories</a>
          <a href="products.php?category_id=1" class="btn-ghost">Order Coffee</a>
          <a href="products.php?category_id=4" class="btn-ghost">See Combos</a>
        </div>

        <div style="margin-top:14px;color:var(--muted);font-size:13px">Open layout video for staff: <a href="/mnt/data/cafevedio.mp4" style="color:var(--primary)">layout reference</a></div>
      </div>

      <div class="right">
        <!-- small promo cards -->
        <div style="background:linear-gradient(90deg,#111,rgba(255,255,255,0.02));padding:12px;border-radius:12px;width:100%;text-align:right">
          <div style="font-size:13px;color:var(--muted)">Special Today</div>
          <div style="font-weight:800;font-size:18px;margin-top:6px">Party Combo — ₹1200</div>
          <div style="margin-top:8px;color:var(--muted)">Perfect for gatherings — 4 drinks, 4 snacks, 2 desserts.</div>
          <a href="products.php?category_id=4" class="btn-cta" style="margin-top:12px;display:inline-block">Order Now</a>
        </div>
      </div>
    </div>
  </section>

  <!-- CATEGORY PREVIEW -->
  <section class="cats" aria-label="Categories preview">
    <a class="cat-card card" href="products.php?category_id=1" title="Coffee">
      <img src="images/categoriesphoto/coffee.jpg" alt="Coffee">
      <div class="body">
        <h4>Coffee</h4>
        <p>Latte • Cappuccino • Macchiato • Cold Coffee</p>
      </div>
    </a>

    <a class="cat-card card" href="products.php?category_id=2" title="Tea">
      <img src="images/categoriesphoto/tea.jpg" alt="Tea">
      <div class="body">
        <h4>Tea</h4>
        <p>Hot Tea • Iced Tea • Masala • Green • Jasmine</p>
      </div>
    </a>

    <a class="cat-card card" href="products.php?category_id=3" title="Dessert">
      <img src="images/categoriesphoto/dessert.jpg" alt="Dessert">
      <div class="body">
        <h4>Dessert</h4>
        <p>Brownie • Cheesecake • Muffin • Pancake • Ice-cream</p>
      </div>
    </a>

    <a class="cat-card card" href="products.php?category_id=4" title="Special Combo">
      <img src="images/categoriesphoto/special-combo.jpg" alt="Special Combo">
      <div class="body">
        <h4>Special Combo</h4>
        <p>Breakfast • Evening • Couple • Party Combos</p>
      </div>
    </a>
  </section>

  <!-- ABOUT -->
  <section class="about" aria-label="About our cafe">
    <div class="left">
      <h3>Why customers love us</h3>
      <p style="color:var(--muted)">We focus on fresh ingredients, quick service and clear receipts — making it easy for staff to serve and customers to enjoy. The ordering flow is simple: pick a category, add items to cart, and print the bill.</p>
      <ul style="color:var(--muted);margin-top:8px">
        <li>Fast ordering with an on-page cart</li>
        <li>Admin panel to manage products (no login required by default)</li>
        <li>Printable bills optimized for A4 or thermal printers</li>
      </ul>
    </div>
    <div class="right">
      <div style="background:rgba(255,255,255,0.03);padding:12px;border-radius:10px;text-align:center">
        <div style="font-size:14px;color:var(--muted)">Contact</div>
        <div style="font-weight:800;margin-top:6px">+91 99999 99999</div>
        <div style="color:var(--muted);margin-top:6px">Open: 8:00 AM — 10:00 PM</div>
        <a href="contact.php" class="btn-ghost" style="margin-top:10px;display:inline-block">Get in touch</a>
      </div>
    </div>
  </section>

  <footer>
    © <?php echo date('Y'); ?> Cafe Management · Made with ☕ · <a href="admin/">Admin</a> · <a href="index.php">Menu</a>
  </footer>

</body>
</html>
