<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 3) {
    header("Location: ../public/login.php");
    exit;
}

$staff_id = (int)$_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["appointment_id"], $_POST["action"])) {
    $appointment_id = (int)$_POST["appointment_id"];
    $action = $_POST["action"];

    if ($action === "complete") {
        $stmt = $conn->prepare("UPDATE appointments SET status='Completed' WHERE appointment_id=? AND staff_id=? AND status='Approved'");
        $stmt->bind_param("ii", $appointment_id, $staff_id);
        $stmt->execute();
        $stmt->close();
    }

    if ($action === "add_note") {
        $note = trim($_POST["note"] ?? "");
        $stmt = $conn->prepare("UPDATE appointments SET notes=? WHERE appointment_id=? AND staff_id=?");
        $stmt->bind_param("sii", $note, $appointment_id, $staff_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: appointments.php");
    exit;
}

$appointments = [];
$stmt = $conn->prepare("
    SELECT a.*,
           p.pet_name, p.species, p.breed, p.age, p.gender,
           s.service_name,
           uo.name AS owner_name, uo.phone AS owner_phone
    FROM appointments a
    JOIN pets p ON a.pet_id = p.pet_id
    JOIN services s ON a.service_id = s.service_id
    JOIN users uo ON a.owner_id = uo.user_id
    WHERE a.staff_id = ?
    ORDER BY
      CASE a.status
        WHEN 'Approved' THEN 1
        WHEN 'Pending' THEN 2
        WHEN 'Cancelled' THEN 3
        ELSE 4
      END,
      a.appointment_date ASC,
      a.appointment_time ASC
");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $appointments[] = $row;
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Appointments - Staff</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
    font-family: system-ui, sans-serif;
    display:flex;align-items:center;justify-content:center;
}
.wrapper{width:95%;max-width:1200px;}
.card-box{
    border-radius:1.5rem;
    background:rgba(15,23,42,0.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,0.9);
}
.table thead{background:#020617;}
.table td,.table th{vertical-align:middle;font-size:.85rem;}
.btn-soft{
    background:rgba(15,23,42,0.1);
    border-radius:999px;color:#e5e7eb;
    border:1px solid rgba(148,163,184,0.4);
}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
.badge-status{padding:.15rem .6rem;border-radius:999px;font-size:.7rem;}
.badge-approved{background:#22c55e;color:#022c22;}
.badge-pending{background:#f97316;color:#0f172a;}
.badge-cancelled{background:#ef4444;color:#f9fafb;}
.badge-completed{background:#0ea5e9;color:#0f172a;}
.badge-other{background:#a855f7;color:#0f172a;}
.note-input{
    background:#0b1222;border:1px solid rgba(148,163,184,0.25);
    color:#e5e7eb;border-radius:.6rem;
}
.note-input:focus{border-color:#38bdf8;outline:none;}
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between mb-3">
<h3 class="mb-0">My Assigned Appointments</h3>
<div>
<a href="dashboard.php" class="btn btn-soft btn-sm">Dashboard</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>ID</th>
<th>Date</th>
<th>Time</th>
<th>Status</th>
<th>Owner</th>
<th>Pet</th>
<th>Service</th>
<th>Details</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($appointments as $a): ?>
<?php
$status = $a["status"];
$badge = "badge-other";
if ($status === "Approved") $badge = "badge-approved";
elseif ($status === "Pending") $badge = "badge-pending";
elseif ($status === "Cancelled") $badge = "badge-cancelled";
elseif ($status === "Completed") $badge = "badge-completed";
?>
<tr>
<td><?= (int)$a["appointment_id"] ?></td>
<td><?= htmlspecialchars($a["appointment_date"]) ?></td>
<td><?= htmlspecialchars(substr($a["appointment_time"],0,5)) ?></td>
<td><span class="badge-status <?= $badge ?>"><?= htmlspecialchars($status) ?></span></td>
<td>
<?= htmlspecialchars($a["owner_name"]) ?><br>
<span class="text-secondary small"><?= htmlspecialchars($a["owner_phone"] ?? "") ?></span>
</td>
<td><?= htmlspecialchars($a["pet_name"]) ?></td>
<td><?= htmlspecialchars($a["service_name"]) ?></td>
<td class="text-secondary small">
<?= htmlspecialchars($a["species"] ?? "") ?> • <?= htmlspecialchars($a["breed"] ?? "") ?><br>
Age: <?= htmlspecialchars((string)($a["age"] ?? "")) ?> • <?= htmlspecialchars($a["gender"] ?? "") ?>
</td>
<td style="min-width:260px;">
<?php if ($status === "Approved"): ?>
<form method="post" class="d-inline">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<input type="hidden" name="action" value="complete">
<button class="btn btn-success btn-sm" onclick="return confirm('Mark as completed?');">Complete</button>
</form>
<?php endif; ?>

<form method="post" class="mt-2">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<input type="hidden" name="action" value="add_note">
<input type="text" name="note" class="w-100 note-input px-2 py-1 mb-1" value="<?= htmlspecialchars($a["notes"] ?? "") ?>" placeholder="Add/update note">
<button class="btn btn-primary btn-sm w-100">Save Note</button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php if (empty($appointments)): ?>
<tr><td colspan="9" class="text-center text-secondary">No appointments assigned to you yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</div>
</body>
</html>
