<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["appointment_id"], $_POST["owner_action"])) {
    $appointment_id = (int)$_POST["appointment_id"];
    $action = $_POST["owner_action"];

    if ($action === "cancel_approved") {
        $stmt = $conn->prepare("UPDATE appointments SET status='Cancelled' WHERE appointment_id=? AND owner_id=? AND status='Approved'");
        $stmt->bind_param("ii", $appointment_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === "cancel_pending") {
        $stmt = $conn->prepare("UPDATE appointments SET status='Cancelled' WHERE appointment_id=? AND owner_id=? AND status='Pending'");
        $stmt->bind_param("ii", $appointment_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === "accept_change") {
        $stmt = $conn->prepare("UPDATE appointments SET status='Approved', notes='Owner confirmed the updated appointment.' WHERE appointment_id=? AND owner_id=? AND status='Pending' AND notes LIKE 'ADMIN_CHANGE:%'");
        $stmt->bind_param("ii", $appointment_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === "reject_change") {
        $stmt = $conn->prepare("UPDATE appointments SET status='Cancelled', notes='Owner declined the proposed change.' WHERE appointment_id=? AND owner_id=? AND status='Pending' AND notes LIKE 'ADMIN_CHANGE:%'");
        $stmt->bind_param("ii", $appointment_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: appointments.php");
    exit;
}

$appointments = [];
$stmt = $conn->prepare("
    SELECT a.*,
           p.pet_name,
           s.service_name,
           us.name AS staff_name,
           (SELECT COUNT(*) FROM reviews r WHERE r.appointment_id = a.appointment_id) AS has_review
    FROM appointments a
    JOIN pets p ON a.pet_id = p.pet_id
    JOIN services s ON a.service_id = s.service_id
    LEFT JOIN users us ON a.staff_id = us.user_id
    WHERE a.owner_id = ?
    ORDER BY
      CASE a.status
        WHEN 'Approved' THEN 1
        WHEN 'Pending' THEN 2
        WHEN 'Cancelled' THEN 3
        WHEN 'Completed' THEN 4
        ELSE 5
      END,
      a.appointment_date ASC,
      a.appointment_time ASC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $appointments[] = $row;
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Appointments - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh;margin:0;background:radial-gradient(circle at top left,#38bdf8,#0f172a);font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;}
.wrapper{width:95%;max-width:1100px;}
.card-box{border-radius:1.5rem;background:rgba(15,23,42,.96);padding:2rem;color:#e5e7eb;box-shadow:0 22px 60px rgba(15,23,42,.9);}
.table thead{background:#020617;}
.table td,.table th{vertical-align:middle;font-size:.85rem;}
.badge-status{padding:.15rem .6rem;border-radius:999px;font-size:.7rem;}
.badge-pending{background:#f97316;color:#0f172a;}
.badge-approved{background:#22c55e;color:#022c22;}
.badge-completed{background:#0ea5e9;color:#0f172a;}
.badge-cancelled{background:#ef4444;color:#f9fafb;}
.btn-soft{background:rgba(15,23,42,.1);border-radius:999px;color:#e5e7eb;border:1px solid rgba(148,163,184,.4);}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between mb-3">
<h3 class="mb-0">My Appointments</h3>
<div>
<a href="dashboard.php" class="btn btn-soft btn-sm">Dashboard</a>
<a href="book_appointment.php" class="btn btn-primary btn-sm ms-1">Book New</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>ID</th>
<th>Pet</th>
<th>Service</th>
<th>Date</th>
<th>Time</th>
<th>Status</th>
<th>Staff</th>
<th>Notes</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach($appointments as $a): ?>
<?php
$status = $a["status"];
$badge = "badge-pending";
if ($status === "Approved") $badge = "badge-approved";
elseif ($status === "Completed") $badge = "badge-completed";
elseif ($status === "Cancelled") $badge = "badge-cancelled";
$isAdminChange = ($status === "Pending" && !empty($a["notes"]) && strpos($a["notes"], "ADMIN_CHANGE:") === 0);
$displayNotes = $isAdminChange ? trim(substr($a["notes"], strlen("ADMIN_CHANGE:"))) : ($a["notes"] ?? "");
?>
<tr>
<td><?= (int)$a["appointment_id"] ?></td>
<td><?= htmlspecialchars($a["pet_name"]) ?></td>
<td><?= htmlspecialchars($a["service_name"]) ?></td>
<td><?= htmlspecialchars($a["appointment_date"]) ?></td>
<td><?= htmlspecialchars(substr($a["appointment_time"],0,5)) ?></td>
<td><span class="badge-status <?= $badge ?>"><?= htmlspecialchars($status) ?></span></td>
<td><?= $a["staff_name"] ? htmlspecialchars($a["staff_name"]) : "Not assigned" ?></td>
<td>
<?php if ($isAdminChange): ?>
<span class="text-warning small fw-semibold">Admin change request:</span><br>
<span class="small"><?= htmlspecialchars($displayNotes) ?></span>
<?php elseif ($displayNotes !== ""): ?>
<span class="small text-secondary"><?= htmlspecialchars($displayNotes) ?></span>
<?php else: ?>
<span class="text-secondary small">–</span>
<?php endif; ?>
</td>
<td class="text-nowrap">
<?php if ($isAdminChange): ?>
<form method="post" class="d-inline">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<button name="owner_action" value="accept_change" class="btn btn-success btn-sm"
        onclick="return confirm('Confirm the updated appointment details?');">
Confirm Change
</button>
</form>
<form method="post" class="d-inline">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<button name="owner_action" value="reject_change" class="btn btn-danger btn-sm"
        onclick="return confirm('Decline this change and cancel the appointment?');">
Decline
</button>
</form>
<?php elseif ($status === "Pending"): ?>
<form method="post" class="d-inline">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<button name="owner_action" value="cancel_pending" class="btn btn-danger btn-sm"
        onclick="return confirm('Cancel this pending appointment?');">
Cancel
</button>
</form>
<?php elseif ($status === "Approved"): ?>
<form method="post" class="d-inline">
<input type="hidden" name="appointment_id" value="<?= (int)$a["appointment_id"] ?>">
<button name="owner_action" value="cancel_approved" class="btn btn-danger btn-sm"
        onclick="return confirm('Cancel this confirmed appointment?');">
Cancel
</button>
</form>
<?php elseif ($status === "Completed" && (int)$a["has_review"] === 0): ?>
<a class="btn btn-warning btn-sm" href="review.php?appointment_id=<?= (int)$a["appointment_id"] ?>">Review</a>
<?php elseif ($status === "Completed" && (int)$a["has_review"] > 0): ?>
<span class="text-secondary small">Reviewed</span>
<?php else: ?>
<span class="text-secondary small">–</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>

<?php if (empty($appointments)): ?>
<tr><td colspan="9" class="text-center text-secondary">No appointments yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</div>
</body>
</html>
