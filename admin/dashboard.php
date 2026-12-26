<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 1) {
    header("Location: ../public/login.php");
    exit;
}

$admin_id = (int)$_SESSION["user_id"];
$admin_name = $_SESSION["name"];

$profile_image = null;
$stmt = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$stmt->bind_result($profile_image);
$stmt->fetch();
$stmt->close();

$imgSrc = $profile_image ? ("../public/" . $profile_image) : "https://via.placeholder.com/300x300?text=Admin";

$total_users = 0;
$total_owners = 0;
$total_staff = 0;
$total_services = 0;
$total_products = 0;
$total_pending = 0;

$res = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($row = $res->fetch_assoc()) $total_users = (int)$row["c"];

$res = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role_id = 2");
if ($row = $res->fetch_assoc()) $total_owners = (int)$row["c"];

$res = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role_id = 3");
if ($row = $res->fetch_assoc()) $total_staff = (int)$row["c"];

$res = $conn->query("SELECT COUNT(*) AS c FROM services");
if ($row = $res->fetch_assoc()) $total_services = (int)$row["c"];

$res = $conn->query("SELECT COUNT(*) AS c FROM products");
if ($row = $res->fetch_assoc()) $total_products = (int)$row["c"];

$res = $conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status='Pending'");
if ($row = $res->fetch_assoc()) $total_pending = (int)$row["c"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;
    background: radial-gradient(circle at top left, #38bdf8, #0f172a);
    font-family: system-ui, sans-serif;
    display:flex;align-items:center;justify-content:center;
}
.wrapper{width:95%;max-width:1100px;padding:1.5rem;}
.panel{
    border-radius:1.75rem;
    background:rgba(15,23,42,0.95);
    box-shadow:0 22px 60px rgba(15,23,42,0.9);
    padding:2.25rem 2.5rem;
    color:#e5e7eb;
    opacity:0;
    transform: translateY(24px);
    transition: all .6s ease;
}
.panel.show{opacity:1;transform: translateY(0);}
.badge-pill{
    display:inline-flex;align-items:center;
    padding:.25rem .8rem;border-radius:999px;
    background:rgba(15,23,42,0.9);
    font-size:.75rem;color:#9ca3af;
}
.profile-frame{
    width:140px;height:140px;border-radius:50%;
    overflow:hidden;border:4px solid #38bdf8;
    box-shadow:0 0 20px rgba(56,189,248,0.6);
    background:#0f172a;flex:0 0 auto;
}
.profile-frame img{
    width:100%;height:100%;
    object-fit:cover;display:block;
}
.card-stat{
    border-radius:1.25rem;
    background: linear-gradient(145deg,#0f172a,#020617);
    border:1px solid rgba(148,163,184,0.25);
    padding:1.4rem 1.6rem;height:100%;
}
.card-stat h3{font-size:2rem;margin:0;}
.card-stat .label{color:#9ca3af;font-size:.85rem;}
.quick{
    border-radius:1.25rem;
    background: rgba(15,23,42,0.9);
    border:1px solid rgba(148,163,184,0.25);
    padding:1.25rem 1.4rem;
    display:flex;justify-content:space-between;align-items:center;
    transition: all .25s ease;
}
.quick:hover{
    border-color:#38bdf8;
    background: radial-gradient(circle at top left, rgba(56,189,248,0.13), rgba(15,23,42,0.95));
    transform: translateY(-3px);
}
.btn-soft{
    background:rgba(15,23,42,0.1);
    border-radius:999px;color:#e5e7eb;
    border:1px solid rgba(148,163,184,0.4);
    padding-inline:1.2rem;
}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
.top-links a{color:#9ca3af;text-decoration:none;font-size:.9rem;}
.top-links a:hover{color:#38bdf8;}
@media (max-width: 768px){
    .top-row{flex-direction:column;align-items:flex-start!important;gap:1rem;}
}
</style>
</head>
<body>
<div class="wrapper">
<div class="panel" id="panel">

<div class="d-flex justify-content-between align-items-center mb-3 top-row">
<div class="d-flex align-items-center" style="gap:1.4rem;">
<div class="profile-frame"><img src="<?= htmlspecialchars($imgSrc) ?>" alt="Admin"></div>
<div>
<div class="badge-pill mb-2">🛠️ Admin Panel</div>
<h2 class="mb-0">Hi, <?= htmlspecialchars($admin_name) ?></h2>
<p class="mb-0 text-secondary">Manage users, services, products, and appointments.</p>
</div>
</div>
<div class="text-end top-links">
<a href="../public/index.php">Back to home</a><br>
<a href="../public/logout.php">Logout</a>
</div>
</div>

<div class="row g-3 my-4">
<div class="col-md-4">
<div class="card-stat">
<div class="label">All users</div>
<h3><?= (int)$total_users ?></h3>
<div class="small text-secondary mt-2">Owners: <?= (int)$total_owners ?> • Staff: <?= (int)$total_staff ?></div>
</div>
</div>
<div class="col-md-4">
<div class="card-stat">
<div class="label">Pending appointments</div>
<h3><?= (int)$total_pending ?></h3>
<div class="small text-secondary mt-2">Review and assign staff quickly.</div>
</div>
</div>
<div class="col-md-4">
<div class="card-stat">
<div class="label">Catalog</div>
<h3><?= (int)$total_products ?></h3>
<div class="small text-secondary mt-2">Services: <?= (int)$total_services ?> • Products: <?= (int)$total_products ?></div>
</div>
</div>
</div>

<div class="row g-3">
<div class="col-md-6">
<div class="quick">
<div>
<div class="fw-semibold">Appointments</div>
<div class="small text-secondary">Confirm, change date/time, assign staff.</div>
</div>
<a href="appointments.php" class="btn btn-soft btn-sm">Open</a>
</div>
</div>

<div class="col-md-6">
<div class="quick">
<div>
<div class="fw-semibold">Users</div>
<div class="small text-secondary">View & edit owners/staff/admin accounts.</div>
</div>
<a href="users.php" class="btn btn-soft btn-sm">Open</a>
</div>
</div>

<div class="col-md-6">
<div class="quick">
<div>
<div class="fw-semibold">Services</div>
<div class="small text-secondary">Add / edit / delete services and prices.</div>
</div>
<a href="services.php" class="btn btn-soft btn-sm">Open</a>
</div>
</div>

<div class="col-md-6">
<div class="quick">
<div>
<div class="fw-semibold">Products</div>
<div class="small text-secondary">Add / edit / delete products and prices.</div>
</div>
<a href="products.php" class="btn btn-soft btn-sm">Open</a>
</div>
</div>
</div>

</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("panel").classList.add("show");
});
</script>
</body>
</html>
