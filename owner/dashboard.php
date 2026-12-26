<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$name = $_SESSION["name"];

$profile_image = null;
$stmt = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($profile_image);
$stmt->fetch();
$stmt->close();

$imgSrc = "";
if ($profile_image && $profile_image !== "") {
    $imgSrc = "../public/" . $profile_image;
} else {
    $imgSrc = "https://via.placeholder.com/300x300?text=Owner";
}

$total_pets = 0;
$total_upcoming = 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM pets WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) { $total_pets = (int)$row["c"]; }
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM appointments WHERE owner_id = ? AND appointment_date >= CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) { $total_upcoming = (int)$row["c"]; }
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Owner Dashboard - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    min-height: 100vh;
    margin: 0;
    background: radial-gradient(circle at top left, #38bdf8, #0f172a);
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
}
.dashboard-wrapper {
    width: 100%;
    max-width: 1100px;
    padding: 1.5rem;
}
.dashboard-card {
    border-radius: 1.75rem;
    background: rgba(15,23,42,0.95);
    box-shadow: 0 22px 60px rgba(15,23,42,0.9);
    padding: 2.25rem 2.5rem;
    color: #e5e7eb;
    opacity: 0;
    transform: translateY(24px);
    transition: all 0.6s ease;
}
.dashboard-card.show {
    opacity: 1;
    transform: translateY(0);
}
.badge-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.8rem;
    border-radius: 999px;
    background: rgba(15,23,42,0.9);
    font-size: 0.75rem;
    color: #9ca3af;
}
.badge-pill span {
    margin-right: 0.4rem;
}
.card-stat {
    border-radius: 1.25rem;
    background: linear-gradient(145deg, #0f172a, #020617);
    border: 1px solid rgba(148,163,184,0.25);
    padding: 1.4rem 1.6rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
}
.card-stat h3 {
    font-size: 2rem;
    margin: 0;
}
.card-stat span {
    font-size: 0.85rem;
    color: #9ca3af;
}
.quick-link {
    border-radius: 1.25rem;
    background: rgba(15,23,42,0.9);
    border: 1px solid rgba(148,163,184,0.25);
    padding: 1.3rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.25s ease;
}
.quick-link:hover {
    border-color: #38bdf8;
    background: radial-gradient(circle at top left, rgba(56,189,248,0.13), rgba(15,23,42,0.95));
    transform: translateY(-3px);
}
.quick-link-title {
    font-weight: 600;
}
.btn-light-soft {
    background: rgba(15,23,42,0.1);
    border-radius: 999px;
    color: #e5e7eb;
    border: 1px solid rgba(148,163,184,0.4);
    padding-inline: 1.3rem;
}
.btn-light-soft:hover {
    background: #e5e7eb;
    color: #0f172a;
}
.top-bar a {
    color: #9ca3af;
    text-decoration: none;
    font-size: 0.9rem;
}
.top-bar a:hover {
    color: #38bdf8;
}
.profile-frame {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid #38bdf8;
    box-shadow: 0 0 20px rgba(56,189,248,0.6);
    background: #0f172a;
    flex: 0 0 auto;
}
.profile-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
@media (max-width: 768px) {
    .dashboard-card {
        padding: 1.75rem 1.5rem;
    }
    .top-section {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 1rem;
    }
}
</style>
</head>
<body>
<div class="dashboard-wrapper">
<div class="dashboard-card" id="dashCard">

<div class="d-flex justify-content-between align-items-center mb-3 top-bar top-section">
<div class="d-flex align-items-center" style="gap:1.5rem;">
<div class="profile-frame">
<img src="<?= htmlspecialchars($imgSrc) ?>" alt="Owner">
</div>
<div>
<div class="badge-pill mb-2">
<span>🐾</span>
<span>Petco Owner Panel</span>
</div>
<h2 class="mb-0">Hi, <?= htmlspecialchars($name) ?></h2>
<p class="mb-0 text-secondary">Manage your pets and upcoming appointments.</p>
<a href="update_profile_image.php" class="btn btn-light-soft btn-sm mt-2">Change Photo</a>
</div>
</div>

<div class="text-end">
<a href="../public/index.php">Back to home</a><br>
<a href="../public/logout.php">Logout</a>
</div>
</div>

<div class="row g-3 my-4">
<div class="col-md-4">
<div class="card-stat">
<div>
<span>Total pets</span>
<h3><?= $total_pets ?></h3>
</div>
<div class="small text-secondary mt-2">Add all your pets to keep their records in one place.</div>
</div>
</div>

<div class="col-md-4">
<div class="card-stat">
<div>
<span>Upcoming visits</span>
<h3><?= $total_upcoming ?></h3>
</div>
<div class="small text-secondary mt-2">Track your booked grooming and vet appointments.</div>
</div>
</div>

<div class="col-md-4">
<div class="card-stat">
<div>
<span>Quick actions</span>
<h3>⋯</h3>
</div>
<div class="small text-secondary mt-2">Jump into pets or appointments with one click.</div>
</div>
</div>
</div>

<div class="row g-3">
<div class="col-md-6">
<div class="quick-link">
<div>
<div class="quick-link-title">My pets</div>
<div class="small text-secondary">View, add, and manage your pets’ details.</div>
</div>
<a href="pets.php" class="btn btn-light-soft btn-sm">Open</a>
</div>
</div>

<div class="col-md-6">
<div class="quick-link">
<div>
<div class="quick-link-title">My appointments</div>
<div class="small text-secondary">Book, confirm changes, and track your visits.</div>
</div>
<a href="appointments.php" class="btn btn-light-soft btn-sm">Open</a>
</div>
</div>
</div>

</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("dashCard").classList.add("show");
});
</script>

</body>
</html>
