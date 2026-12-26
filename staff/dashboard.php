<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 3) {
    header("Location: ../public/login.php");
    exit;
}

$staff_id = (int)$_SESSION["user_id"];
$name = $_SESSION["name"];

$profile_image = null;
$stmt = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($profile_image);
$stmt->fetch();
$stmt->close();

$imgSrc = $profile_image ? ("../public/" . $profile_image) : "https://via.placeholder.com/300x300?text=Staff";

$total_assigned = 0;
$total_today = 0;
$total_upcoming = 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE staff_id = ? AND status IN ('Approved','Pending')");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($total_assigned);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE staff_id = ? AND appointment_date = CURDATE() AND status IN ('Approved','Pending')");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($total_today);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE staff_id = ? AND appointment_date >= CURDATE() AND status IN ('Approved','Pending')");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($total_upcoming);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Dashboard - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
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
<div class="profile-frame"><img src="<?= htmlspecialchars($imgSrc) ?>" alt="Staff"></div>
<div>
<div class="badge-pill mb-2">👩‍⚕️ Staff Panel</div>
<h2 class="mb-0">Hi, <?= htmlspecialchars($name) ?></h2>
<p class="mb-0 text-secondary">Manage your assigned appointments.</p>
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
<div class="label">Assigned (active)</div>
<h3><?= (int)$total_assigned ?></h3>
<div class="small text-secondary mt-2">Pending/Approved assigned to you.</div>
</div>
</div>
<div class="col-md-4">
<div class="card-stat">
<div class="label">Today</div>
<h3><?= (int)$total_today ?></h3>
<div class="small text-secondary mt-2">Appointments scheduled for today.</div>
</div>
</div>
<div class="col-md-4">
<div class="card-stat">
<div class="label">Upcoming</div>
<h3><?= (int)$total_upcoming ?></h3>
<div class="small text-secondary mt-2">Everything from today onward.</div>
</div>
</div>
</div>

<div class="row g-3">
<div class="col-md-12">
<div class="quick">
<div>
<div class="fw-semibold">My appointments</div>
<div class="small text-secondary">View assigned appointments and mark completed.</div>
</div>
<a href="appointments.php" class="btn btn-soft btn-sm">Open</a>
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
