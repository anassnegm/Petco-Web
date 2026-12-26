<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

if (!isset($_GET["id"])) {
    header("Location: appointments.php");
    exit;
}

$id = (int)$_GET["id"];

$stmt = $conn->prepare("SELECT a.*, p.pet_name, s.service_name, u.name AS owner_name
                        FROM appointments a
                        JOIN pets p ON a.pet_id = p.pet_id
                        JOIN services s ON a.service_id = s.service_id
                        JOIN users u ON a.owner_id = u.user_id
                        WHERE a.appointment_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if (!($appointment = $res->fetch_assoc())) {
    $stmt->close();
    header("Location: appointments.php");
    exit;
}
$stmt->close();

$services = [];
$res2 = $conn->query("SELECT service_id, service_name FROM services WHERE is_active = 1 ORDER BY service_name");
while ($row = $res2->fetch_assoc()) $services[] = $row;

$appointment_date = $appointment["appointment_date"];
$appointment_time = substr($appointment["appointment_time"],0,5);
$service_id = $appointment["service_id"];
$message_to_owner = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $appointment_date = trim($_POST["appointment_date"] ?? "");
    $appointment_time = trim($_POST["appointment_time"] ?? "");
    $service_id = (int)($_POST["service_id"] ?? 0);
    $message_to_owner = trim($_POST["message_to_owner"] ?? "");

    if ($appointment_date === "" || $appointment_time === "" || $service_id <= 0) {
        $errors[] = "Date, time, and service are required.";
    }

    if (empty($errors)) {
        $notesText = $message_to_owner !== "" ? $message_to_owner : "Your appointment details were changed, please confirm.";
        $notes = "ADMIN_CHANGE: " . $notesText;
        $stmt = $conn->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, service_id = ?, status = 'Pending', notes = ? WHERE appointment_id = ?");
        $stmt->bind_param("ssisi", $appointment_date, $appointment_time, $service_id, $notes, $id);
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
<title>Change Appointment - Admin</title>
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
<h3 class="mb-0">Change Appointment #<?= $appointment["appointment_id"] ?></h3>
<div>
<a href="appointments.php" class="btn btn-soft btn-sm">Back to Appointments</a>
</div>
</div>

<p class="small mb-2">
Owner: <strong><?= htmlspecialchars($appointment["owner_name"]) ?></strong><br>
Pet: <strong><?= htmlspecialchars($appointment["pet_name"]) ?></strong>
</p>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e)."<br>"; ?>
</div>
<?php endif; ?>

<form method="post" class="row g-3">
<div class="col-12">
<label class="form-label mb-1">Service</label>
<select name="service_id" class="form-select form-select-sm" required>
<?php foreach($services as $s): ?>
<option value="<?= $s["service_id"] ?>" <?= $service_id == $s["service_id"] ? "selected" : "" ?>>
<?= htmlspecialchars($s["service_name"]) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-6">
<label class="form-label mb-1">Date</label>
<input type="date" name="appointment_date" class="form-control form-control-sm" value="<?= htmlspecialchars($appointment_date) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Time</label>
<input type="time" name="appointment_time" class="form-control form-control-sm" value="<?= htmlspecialchars($appointment_time) ?>" required>
</div>

<div class="col-12">
<label class="form-label mb-1">Message to owner</label>
<textarea name="message_to_owner" class="form-control form-control-sm" rows="2" placeholder="Explain what changed and why."><?= htmlspecialchars($message_to_owner) ?></textarea>
</div>

<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Save Change & Ask Owner</button>
<a href="appointments.php" class="btn btn-secondary btn-sm ms-1">Cancel</a>
</div>
</form>

</div>
</div>
</body>
</html>
