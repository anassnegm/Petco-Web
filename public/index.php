<?php
session_start();
require_once "../config/db.php";

$role_id = $_SESSION["role_id"] ?? null;

$services = [];
$products = [];
$reviews = [];

$res = $conn->query("SELECT service_id, service_name, description, price FROM services WHERE is_active=1 ORDER BY service_id DESC LIMIT 6");
if ($res) while ($row = $res->fetch_assoc()) $services[] = $row;

$res = $conn->query("SELECT product_id, name, description, price FROM products WHERE is_active=1 ORDER BY product_id DESC LIMIT 6");
if ($res) while ($row = $res->fetch_assoc()) $products[] = $row;

$res = $conn->query("
    SELECT r.rating, r.comment, r.created_at,
           u.name AS owner_name,
           p.pet_name, p.pet_image,
           s.service_name
    FROM reviews r
    JOIN users u ON r.owner_id = u.user_id
    JOIN pets p ON r.pet_id = p.pet_id
    JOIN services s ON r.service_id = s.service_id
    ORDER BY r.created_at DESC
    LIMIT 6
");
if ($res) while ($row = $res->fetch_assoc()) $reviews[] = $row;

function dash_link($role_id) {
    if ((int)$role_id === 1) return "../admin/dashboard.php";
    if ((int)$role_id === 2) return "../owner/dashboard.php";
    if ((int)$role_id === 3) return "../staff/dashboard.php";
    return null;
}
$dashboard = $role_id ? dash_link($role_id) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Petco - Pet Care Store</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root{
    --bg:#0b1222;
    --text:#e5e7eb;
    --brand:#38bdf8;
}
body{
    margin:0;
    min-height:100vh;
    font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
    color:var(--text);
    background:
        radial-gradient(1000px 700px at 10% 0%, rgba(56,189,248,.25), transparent 55%),
        radial-gradient(900px 650px at 90% 20%, rgba(34,197,94,.18), transparent 60%),
        radial-gradient(800px 600px at 40% 100%, rgba(168,85,247,.14), transparent 55%),
        var(--bg);
}
a{color:inherit}
.navbar{
    background:rgba(2,6,23,.55);
    border-bottom:1px solid rgba(148,163,184,.12);
    backdrop-filter: blur(10px);
}
.brand-badge{
    width:40px;height:40px;border-radius:12px;
    display:inline-flex;align-items:center;justify-content:center;
    background:rgba(56,189,248,.14);
    border:1px solid rgba(56,189,248,.35);
    margin-right:.6rem;
    box-shadow:0 14px 40px rgba(2,6,23,.5);
}
.nav-link{
    color:rgba(229,231,235,.78) !important;
    transition:all .25s ease;
}
.nav-link:hover{color:var(--brand) !important}
.btn-soft{
    background:rgba(15,23,42,.1);
    border-radius:999px;
    color:var(--text);
    border:1px solid rgba(148,163,184,.35);
    padding:.45rem 1rem;
    transition:all .25s ease;
}
.btn-soft:hover{
    background:var(--text);
    color:#0f172a;
    transform: translateY(-1px);
}
.btn-brand{
    background:var(--brand);
    color:#062033;
    border:none;
    border-radius:999px;
    padding:.5rem 1.05rem;
    font-weight:700;
    transition:all .25s ease;
}
.btn-brand:hover{filter:brightness(1.07); transform: translateY(-1px)}
.hero{padding: 5.2rem 0 3.2rem;}
.hero-card{
    border-radius: 1.9rem;
    background: linear-gradient(180deg, rgba(15,23,42,.92), rgba(15,23,42,.78));
    border: 1px solid rgba(148,163,184,.18);
    box-shadow: 0 26px 70px rgba(2,6,23,.65);
    overflow:hidden;
}
.hero-grid{display:grid;grid-template-columns: 1.15fr .85fr;gap:0;}
.hero-left{padding: 2.6rem 2.6rem 2.2rem;}
.hero-title{font-size: clamp(2.1rem, 4vw, 3rem);line-height:1.08;margin:0;letter-spacing:-.02em;}
.hero-sub{color: rgba(229,231,235,.72);margin:.9rem 0 1.4rem;font-size:1.02rem;}
.hero-pills{display:flex;flex-wrap:wrap;gap:.55rem;margin: 1.2rem 0 0;}
.pill{
    display:inline-flex;align-items:center;gap:.5rem;
    padding:.35rem .7rem;border-radius:999px;
    background:rgba(2,6,23,.55);
    border:1px solid rgba(148,163,184,.16);
    color:rgba(229,231,235,.74);
    font-size:.85rem;
}
.hero-right{
    position:relative;min-height: 360px;
    border-left:1px solid rgba(148,163,184,.12);
    background:
        radial-gradient(800px 520px at 70% 20%, rgba(56,189,248,.22), transparent 55%),
        radial-gradient(700px 520px at 30% 80%, rgba(34,197,94,.14), transparent 60%),
        rgba(2,6,23,.25);
}
.hero-img{
    position:absolute; inset:0;width:100%; height:100%;
    object-fit:cover;opacity:.9;
    transform: scale(1.02);
    filter: saturate(1.05) contrast(1.03);
}
.hero-overlay{position:absolute; inset:0;background: linear-gradient(90deg, rgba(15,23,42,.35), rgba(15,23,42,.55));}
.floating{
    position:absolute;left: 1.4rem; right: 1.4rem; bottom: 1.4rem;
    border-radius: 1.3rem;
    background: rgba(15,23,42,.92);
    border:1px solid rgba(148,163,184,.18);
    box-shadow: 0 20px 55px rgba(2,6,23,.7);
    padding: 1rem 1.05rem;
}
.floating h6{margin:0;font-weight:800}
.floating p{margin:.35rem 0 0;color:rgba(229,231,235,.72);font-size:.9rem}
.section{padding: 2.2rem 0;}
.section-head{display:flex;align-items:end;justify-content:space-between;gap:1rem;margin-bottom: 1rem;}
.section-title{margin:0;font-size:1.35rem;letter-spacing:-.01em;}
.section-desc{margin:0;color:rgba(229,231,235,.64);font-size:.95rem;}
.cardx{
    height:100%;
    border-radius: 1.35rem;
    background: rgba(15,23,42,.78);
    border: 1px solid rgba(148,163,184,.18);
    box-shadow: 0 18px 45px rgba(2,6,23,.55);
    transition: transform .25s ease, border-color .25s ease, background .25s ease;
    overflow:hidden;
}
.cardx:hover{
    transform: translateY(-4px);
    border-color: rgba(56,189,248,.55);
    background: radial-gradient(900px 420px at 20% 0%, rgba(56,189,248,.12), rgba(15,23,42,.82));
}
.cardx .topimg{
    width:100%;
    height: 150px;
    object-fit:cover;
    border-bottom:1px solid rgba(148,163,184,.12);
}
.cardx .body{padding: 1.05rem 1.05rem 1.15rem;}
.kicker{color: rgba(56,189,248,.95);font-weight:700;font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;}
.title2{margin:.35rem 0 .4rem;font-size:1.05rem;font-weight:800;}
.desc2{margin:0;color: rgba(229,231,235,.68);font-size:.92rem;min-height: 2.6em;}
.price{display:flex;align-items:center;justify-content:space-between;margin-top:.85rem;color: rgba(229,231,235,.82);font-weight:700;}
.mini{color: rgba(229,231,235,.62);font-weight:600;font-size:.86rem;}
.cta{
    margin-top: 2.2rem;
    border-radius: 1.8rem;
    padding: 1.6rem 1.6rem;
    background: linear-gradient(135deg, rgba(56,189,248,.16), rgba(15,23,42,.92));
    border: 1px solid rgba(56,189,248,.28);
    box-shadow: 0 22px 60px rgba(2,6,23,.6);
    overflow:hidden;
    position:relative;
}
.cta:before{
    content:"";
    position:absolute; inset:-2px;
    background: radial-gradient(700px 280px at 20% 10%, rgba(56,189,248,.24), transparent 55%);
    pointer-events:none;
}
.stars{display:flex;gap:3px;align-items:center;line-height:1;}
.star{
    width:12px;height:12px;
    display:inline-block;
    background: rgba(56,189,248,.25);
    border:1px solid rgba(56,189,248,.55);
    clip-path: polygon(50% 0%, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%);
}
.star.filled{background: rgba(56,189,248,.95); border-color: rgba(56,189,248,1);}
.pet-mini{display:flex;align-items:center;gap:8px;}
.pet-mini img{
    width:32px;height:32px;border-radius:50%;
    object-fit:cover;
    border:2px solid rgba(56,189,248,.6);
    background:#0f172a;
}
.footer{padding: 2.6rem 0 2.2rem;color: rgba(229,231,235,.62);}
.reveal{opacity:0;transform: translateY(16px);transition: all .65s ease;}
.reveal.show{opacity:1;transform: translateY(0);}
@media (max-width: 991px){
    .hero-grid{grid-template-columns: 1fr}
    .hero-right{border-left:none;border-top:1px solid rgba(148,163,184,.12);min-height:320px}
    .hero-left{padding: 2.1rem 1.6rem 1.8rem}
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="index.php">
      <span class="brand-badge">🐾</span>
      <span class="fw-bold">Petco</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navx">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navx">
      <ul class="navbar-nav ms-auto gap-lg-2 align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="#products">Products</a></li>
        <li class="nav-item"><a class="nav-link" href="#reviews">Reviews</a></li>

        <?php if (!$dashboard): ?>
          <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-soft btn-sm" href="login.php">Login</a></li>
          <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-brand btn-sm" href="register.php">Register</a></li>
        <?php else: ?>
          <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-brand btn-sm" href="<?= htmlspecialchars($dashboard) ?>">Dashboard</a></li>
          <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-soft btn-sm" href="logout.php">Logout</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<header class="hero">
  <div class="container">
    <div class="hero-card reveal" id="heroCard">
      <div class="hero-grid">
        <div class="hero-left">
          <div class="d-inline-flex align-items-center gap-2 mb-2">
            <span class="pill">✨ Modern Care</span>
            <span class="pill">🩺 Vet & Grooming</span>
            <span class="pill">🛍️ Store Products</span>
          </div>
          <h1 class="hero-title">Everything your pet needs — in one place.</h1>
          <p class="hero-sub">
            Book grooming and vet services, manage pet profiles, and explore products with a clean, fast dashboard experience.
          </p>
          <div class="d-flex flex-wrap gap-2">
            <?php if ($dashboard): ?>
              <a class="btn btn-brand" href="<?= htmlspecialchars($dashboard) ?>">Go to Dashboard</a>
            <?php else: ?>
              <a class="btn btn-brand" href="register.php">Create account</a>
              <a class="btn btn-soft" href="login.php">Login</a>
            <?php endif; ?>
            <a class="btn btn-soft" href="#services">Explore services</a>
          </div>

          <div class="hero-pills">
            <span class="pill">✅ Easy booking</span>
            <span class="pill">✅ Staff assignment</span>
            <span class="pill">✅ Profile photos</span>
            <span class="pill">✅ Secure login</span>
          </div>
        </div>

        <div class="hero-right">
          <img class="hero-img" alt="Vet with pet"
               src="https://images.pexels.com/photos/6235239/pexels-photo-6235239.jpeg?auto=compress&cs=tinysrgb&w=1400&h=900&dpr=1">
          <div class="hero-overlay"></div>
          <div class="floating">
            <h6>Trusted care • Petco</h6>
            <p class="mb-0">From checkups to grooming — manage appointments and pet records smoothly.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<section class="section" id="services">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <h2 class="section-title">Popular services</h2>
        <p class="section-desc">Clean, transparent pricing — book in seconds.</p>
      </div>
      <div class="d-none d-md-block">
        <?php if ($dashboard && (int)$role_id === 2): ?>
          <a class="btn btn-brand btn-sm" href="../owner/book_appointment.php">Book appointment</a>
        <?php else: ?>
          <a class="btn btn-soft btn-sm" href="login.php">Book appointment</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3">
      <?php
      $serviceImgs = [
        "https://images.pexels.com/photos/6235101/pexels-photo-6235101.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6816866/pexels-photo-6816866.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6568509/pexels-photo-6568509.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6816859/pexels-photo-6816859.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6816867/pexels-photo-6816867.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6816864/pexels-photo-6816864.jpeg?auto=compress&cs=tinysrgb&w=1200"
      ];
      ?>

      <?php if (empty($services)): ?>
        <div class="col-12">
          <div class="cta reveal">
            <div class="position-relative">
              <h3 class="mb-1">No services yet</h3>
              <p class="mb-0 text-secondary">Admin can add services from the admin dashboard.</p>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($services as $i => $s): ?>
          <div class="col-12 col-sm-6 col-lg-4 reveal">
            <div class="cardx">
              <img class="topimg" src="<?= htmlspecialchars($serviceImgs[$i % count($serviceImgs)]) ?>" alt="Service">
              <div class="body">
                <div class="kicker">service</div>
                <div class="title2"><?= htmlspecialchars($s["service_name"]) ?></div>
                <p class="desc2"><?= htmlspecialchars($s["description"] ?? "High-quality care for your pet.") ?></p>
                <div class="price">
                  <span class="mini">Price</span>
                  <span><?= number_format((float)$s["price"], 2) ?> EGP</span>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" id="products">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <h2 class="section-title">Featured products</h2>
        <p class="section-desc">Food, accessories, and essentials — ready for your pet.</p>
      </div>
    </div>

    <div class="row g-3">
      <?php
      $productImgs = [
        "https://images.pexels.com/photos/5732479/pexels-photo-5732479.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6568946/pexels-photo-6568946.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6568508/pexels-photo-6568508.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6568484/pexels-photo-6568484.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/5732480/pexels-photo-5732480.jpeg?auto=compress&cs=tinysrgb&w=1200",
        "https://images.pexels.com/photos/6568507/pexels-photo-6568507.jpeg?auto=compress&cs=tinysrgb&w=1200"
      ];
      ?>

      <?php if (empty($products)): ?>
        <div class="col-12">
          <div class="cta reveal">
            <div class="position-relative">
              <h3 class="mb-1">No products yet</h3>
              <p class="mb-0 text-secondary">Admin can add products from the admin dashboard.</p>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($products as $i => $p): ?>
          <div class="col-12 col-sm-6 col-lg-4 reveal">
            <div class="cardx">
              <img class="topimg" src="<?= htmlspecialchars($productImgs[$i % count($productImgs)]) ?>" alt="Product">
              <div class="body">
                <div class="kicker">product</div>
                <div class="title2"><?= htmlspecialchars($p["name"]) ?></div>
                <p class="desc2"><?= htmlspecialchars($p["description"] ?? "Premium quality item for daily comfort.") ?></p>
                <div class="price">
                  <span class="mini">Price</span>
                  <span><?= number_format((float)$p["price"], 2) ?> EGP</span>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" id="reviews">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <h2 class="section-title">Customer reviews</h2>
        <p class="section-desc">Real feedback from Petco owners.</p>
      </div>
    </div>

    <div class="row g-3">
      <?php if (empty($reviews)): ?>
        <div class="col-12">
          <div class="cta reveal">
            <div class="position-relative">
              <h3 class="mb-1">No reviews yet</h3>
              <p class="mb-0 text-secondary">Complete an appointment to leave the first review.</p>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($reviews as $rv): ?>
          <?php
            $petImg = !empty($rv["pet_image"]) ? $rv["pet_image"] : "https://via.placeholder.com/80?text=🐾";
          ?>
          <div class="col-12 col-md-6 col-lg-4 reveal">
            <div class="cardx">
              <div class="body">
                <div class="kicker">review</div>
                <div class="title2"><?= htmlspecialchars($rv["service_name"]) ?></div>
                <p class="desc2"><?= htmlspecialchars($rv["comment"] ?: "No comment.") ?></p>

                <div class="d-flex align-items-center justify-content-between mt-3">
                  <div class="stars" aria-label="rating">
                    <?php for($i=1;$i<=5;$i++): ?>
                      <span class="star <?= ($i <= (int)$rv["rating"]) ? "filled" : "" ?>"></span>
                    <?php endfor; ?>
                  </div>

                  <div class="pet-mini">
                    <img src="<?= htmlspecialchars($petImg) ?>" alt="Pet">
                    <span class="mini"><?= htmlspecialchars($rv["pet_name"]) ?></span>
                  </div>
                </div>

                <div class="small text-secondary mt-2">
                  by <?= htmlspecialchars($rv["owner_name"]) ?> • <?= htmlspecialchars(substr($rv["created_at"],0,10)) ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="cta reveal mt-4" id="contact">
      <div class="position-relative d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
          <h3 class="mb-1">Need help choosing the right service?</h3>
          <p class="mb-0 text-secondary">We’re here to help you book and take care of your pet with confidence.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <?php if ($dashboard && (int)$role_id === 2): ?>
            <a class="btn btn-brand" href="../owner/book_appointment.php">Book now</a>
          <?php else: ?>
            <a class="btn btn-brand" href="login.php">Book now</a>
          <?php endif; ?>
          <a class="btn btn-soft" href="register.php">Create account</a>
        </div>
      </div>
    </div>

  </div>
</section>

<footer class="footer">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
      <div>© <?= date("Y") ?> Petco. All rights reserved.</div>
      <div class="text-secondary">Made for your Web Programming project.</div>
    </div>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
  $('a.nav-link[href^="#"]').on("click", function (e) {
    const id = $(this).attr("href");
    const target = $(id);
    if (!target.length) return;
    e.preventDefault();
    $("html, body").animate({ scrollTop: target.offset().top - 260 }, 900);
  });
});

const reveal = () => {
  const els = document.querySelectorAll(".reveal");
  const y = window.innerHeight * 0.92;
  els.forEach(el => {
    const r = el.getBoundingClientRect();
    if (r.top < y) el.classList.add("show");
  });
};
document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("heroCard")?.classList.add("show");
  reveal();
});
window.addEventListener("scroll", reveal, {passive:true});
</script>
</body>
</html>
