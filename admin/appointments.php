<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"], $_POST["appointment_id"])) {
    $appointment_id = (int)$_POST["appointment_id"];
    $action = $_POST["action"];

    if ($action === "assign_staff" && isset($_POST["staff_id"])) {
        $staff_id = $_POST["staff_id"] === "" ? null : (int)$_POST["staff_id"];
        if ($staff_id === null) {
            $stmt = $conn->prepare("UPDATE appointments SET staff_id = NULL WHERE appointment_id = ?");
            $stmt->bind_param("i", $appointment_id);
        } else {
            $stmt = $conn->prepare("UPDATE appointments SET staff_id = ? WHERE appointment_id = ?");
            $stmt->bind_param("ii", $staff_id, $appointment_id);
        }
        $stmt->execute();
        $stmt->close();
    } elseif ($action === "approve") {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'Approved' WHERE appointment_id = ?");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === "cancel") {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ?");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: appointments.php");
    exit;
}

$staff = [];
$res = $conn->query("SELECT user_id,name FROM users WHERE role_id = 3 ORDER BY name");
while ($row = $res->fetch_assoc()) $staff[] = $row;

$appointments = [];
$sql = "SELECT a.*, 
        p.pet_name,
        s.service_name,
        uo.name AS owner_name,
        us.name AS staff_name
        FROM appointments a
        JOIN pets p ON a.pet_id = p.pet_id
        JOIN services s ON a.service_id = s.service_id
        JOIN users uo ON a.owner_id = uo.user_id
        LEFT JOIN users us ON a.staff_id = us.user_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) $appointments[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Appointments & Staff - Admin</title>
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
    max-width:1100px;
}
.card-box {
    border-radius:1.5rem;
    background:rgba(15,23,42,0.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,0.9);
}
.table thead {
    background:#020617;
}
.table td, .table th {
    vertical-align:middle;
    font-size:0.85rem;
}
.staff-select {
    min-width:150px;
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
.badge-status {
    padding:0.15rem 0.6rem;
    border-radius:999px;
    font-size:0.7rem;
}
.badge-pending { background:#f97316; color:#0f172a; }
.badge-approved { background:#22c55e; color:#022c22; }
.badge-completed { background:#0ea5e9; color:#0f172a; }
.badge-cancelled { background:#ef4444; color:#f9fafb; }
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between mb-3">
<h3 class="mb-0">Appointments & Staff Assignment</h3>
<div>
<a href="dashboard.php" class="btn btn-soft btn-sm">Dashboard</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>ID</th>
<th>Pet</th>
<th>Owner</th>
<th>Service</th>
<th>Date</th>
<th>Time</th>
<th>Status</th>
<th>Staff</th>
<th>Notes</th>
<th>Assign</th>
<th>Admin Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($appointments as $a): ?>
<?php
$status = $a["status"];
$badgeClass = "badge-pending";
if ($status === "Approved") $badgeClass = "badge-approved";
elseif ($status === "Completed") $badgeClass = "badge-completed";
elseif ($status === "Cancelled") $badgeClass = "badge-cancelled";
$isChangeRequestAwaitingOwner = ($status === "Pending" && $a["notes"] !== null && strpos($a["notes"], "ADMIN_CHANGE:") === 0);
?>
<tr>
<td><?= $a["appointment_id"] ?></td>
<td><?= htmlspecialchars($a["pet_name"]) ?></td>
<td><?= htmlspecialchars($a["owner_name"]) ?></td>
<td><?= htmlspecialchars($a["service_name"]) ?></td>
<td><?= htmlspecialchars($a["appointment_date"]) ?></td>
<td><?= htmlspecialchars(substr($a["appointment_time"],0,5)) ?></td>
<td><span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span></td>
<td><?= $a["staff_name"] ? htmlspecialchars($a["staff_name"]) : "Unassigned" ?></td>
<td><?= htmlspecialchars($a["notes"] ?? "") ?></td>
<td>
<form method="post" class="d-flex align-items-center gap-1">
<input type="hidden" name="appointment_id" value="<?= $a["appointment_id"] ?>">
<input type="hidden" name="action" value="assign_staff">
<select name="staff_id" class="form-select form-select-sm staff-select">
<option value="">Unassigned</option>
<?php foreach($staff as $st): ?>
<option value="<?= $st["user_id"] ?>" <?= $a["staff_id"] == $st["user_id"] ? "selected" : "" ?>>
<?= htmlspecialchars($st["name"]) ?>
</option>
<?php endforeach; ?>
</select>
<button class="btn btn-primary btn-sm ms-1">Save</button>
</form>
</td>
<td class="text-nowrap">
<?php if ($status === "Pending" && !$isChangeRequestAwaitingOwner): ?>
<form method="post" style="display:inline-block;">
<input type="hidden" name="appointment_id" value="<?= $a["appointment_id"] ?>">
<input type="hidden" name="action" value="approve">
<button class="btn btn-success btn-sm mb-1">Approve</button>
</form>
<?php endif; ?>
<a href="edit_appointment.php?id=<?= $a["appointment_id"] ?>" class="btn btn-warning btn-sm mb-1">Change</a>
<form method="post" style="display:inline-block;">
<input type="hidden" name="appointment_id" value="<?= $a["appointment_id"] ?>">
<input type="hidden" name="action" value="cancel">
<button class="btn btn-danger btn-sm" onclick="return confirm('Cancel this appointment?')">Cancel</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</div>
</body>
</html>
