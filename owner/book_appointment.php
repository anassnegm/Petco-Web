<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$pets = [];
$stmt = $conn->prepare("SELECT pet_id, pet_name FROM pets WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $pets[] = $row;
$stmt->close();

$services = [];
$res = $conn->query("SELECT service_id, service_name, price FROM services WHERE is_active = 1 ORDER BY service_name");
while ($row = $res->fetch_assoc()) $services[] = $row;

$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pet_id = (int)($_POST["pet_id"] ?? 0);
    $service_id = (int)($_POST["service_id"] ?? 0);
    $appointment_date = trim($_POST["appointment_date"] ?? "");
    $appointment_time = trim($_POST["appointment_time"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    if ($pet_id <= 0 || $service_id <= 0 || $appointment_date === "" || $appointment_time === "") {
        $errors[] = "All fields are required.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO appointments (pet_id, service_id, owner_id, staff_id, appointment_date, appointment_time, status, notes) VALUES (?, ?, ?, NULL, ?, ?, 'Pending', ?)");
        $stmt->bind_param("iiisss", $pet_id, $service_id, $user_id, $appointment_date, $appointment_time, $notes);
        $stmt->execute();
        $stmt->close();
        header("Location: appointments.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Appointment - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    min-height: 100vh;
    margin: 0;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
    font-family: system-ui, sans-serif;
    display:flex;
    align-items:center;
    justify-content:center;
}
.wrapper {
    width:95%;
    max-width:650px;
}
.card-box {
    border-radius:1.5rem;
    background:rgba(15,23,42,0.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,0.9);
}
.btn-soft {
    background:rgba(15,23,42,0.1);
    border-radius:999px;
    color:#e5e7eb;
    border:1px solid rgba(148,163,184,0.4);
}
.btn-soft:hover {
    background:#e5e7eb;
    color:#0f172a;
}
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between mb-3">
<h3 class="mb-0">Book New Appointment</h3>
<div>
<a href="appointments.php" class="btn btn-soft btn-sm">My Appointments</a>
</div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e)."<br>"; ?>
</div>
<?php endif; ?>

<?php if (empty($pets)): ?>
<p>You have no pets yet. Please add a pet first.</p>
<a href="pets.php" class="btn btn-soft btn-sm mt-2">Go to My Pets</a>
<?php else: ?>
<form method="post" class="row g-3">
<div class="col-12">
<label class="form-label mb-1">Pet</label>
<select name="pet_id" class="form-select form-select-sm" required>
<option value="">Select pet</option>
<?php foreach($pets as $p): ?>
<option value="<?= $p["pet_id"] ?>"><?= htmlspecialchars($p["pet_name"]) ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="col-12">
<label class="form-label mb-1">Service</label>
<select name="service_id" class="form-select form-select-sm" required>
<option value="">Select service</option>
<?php foreach($services as $s): ?>
<option value="<?= $s["service_id"] ?>">
<?= htmlspecialchars($s["service_name"]) ?> (<?= number_format($s["price"],2) ?> EGP)
</option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-6">
<label class="form-label mb-1">Date</label>
<input type="date" name="appointment_date" class="form-control form-control-sm" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Time</label>
<input type="time" name="appointment_time" class="form-control form-control-sm" required>
</div>

<div class="col-12">
<label class="form-label mb-1">Notes (optional)</label>
<textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
</div>

<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Book Appointment</button>
</div>
</form>
<?php endif; ?>

</div>
</div>
</body>
</html>
