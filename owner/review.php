<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

if (!isset($_GET["appointment_id"])) {
    header("Location: appointments.php");
    exit;
}

$appointment_id = (int)$_GET["appointment_id"];

$stmt = $conn->prepare("
    SELECT a.appointment_id, a.status, a.pet_id, a.service_id,
           p.pet_name, s.service_name
    FROM appointments a
    JOIN pets p ON a.pet_id = p.pet_id
    JOIN services s ON a.service_id = s.service_id
    WHERE a.appointment_id = ? AND a.owner_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
$appt = $res->fetch_assoc();
$stmt->close();

if (!$appt || $appt["status"] !== "Completed") {
    header("Location: appointments.php");
    exit;
}

$stmt = $conn->prepare("SELECT review_id FROM reviews WHERE appointment_id = ? LIMIT 1");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$stmt->store_result();
$already = $stmt->num_rows > 0;
$stmt->close();

if ($already) {
    header("Location: appointments.php");
    exit;
}

$errors = [];
$rating = 5;
$comment = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rating = (int)($_POST["rating"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");

    if ($rating < 1 || $rating > 5) $errors[] = "Rating must be between 1 and 5.";

    if (!$errors) {
        $stmt = $conn->prepare("
            INSERT INTO reviews (appointment_id, owner_id, pet_id, service_id, rating, comment)
            VALUES (?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "iiiiis",
            $appointment_id,
            $user_id,
            $appt["pet_id"],
            $appt["service_id"],
            $rating,
            $comment
        );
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
<title>Leave a Review - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
    font-family:system-ui,sans-serif;
    display:flex;align-items:center;justify-content:center;
}
.cardx{
    width:95%;max-width:650px;
    border-radius:1.6rem;
    background:rgba(15,23,42,.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,.9);
}
.form-control,.form-select{
    background:#0b1222;
    border:1px solid rgba(148,163,184,.25);
    color:#e5e7eb;
}
.form-control:focus,.form-select:focus{
    background:#0b1222;border-color:#38bdf8;box-shadow:none;color:#e5e7eb;
}
.btn-soft{
    background:rgba(15,23,42,.1);
    border-radius:999px;color:#e5e7eb;
    border:1px solid rgba(148,163,184,.4);
}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
</style>
</head>
<body>
<div class="cardx">
<div class="d-flex justify-content-between align-items-center mb-3">
<h3 class="mb-0">Leave a Review</h3>
<a href="appointments.php" class="btn btn-soft btn-sm">Back</a>
</div>

<div class="text-secondary mb-3">
<div><strong>Pet:</strong> <?= htmlspecialchars($appt["pet_name"]) ?></div>
<div><strong>Service:</strong> <?= htmlspecialchars($appt["service_name"]) ?></div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
</div>
<?php endif; ?>

<form method="post">
<label class="form-label">Rating</label>
<select name="rating" class="form-select mb-3" required>
<?php for($i=5;$i>=1;$i--): ?>
<option value="<?= $i ?>" <?= ($rating===$i ? "selected" : "") ?>><?= $i ?> / 5</option>
<?php endfor; ?>
</select>

<label class="form-label">Comment (optional)</label>
<textarea name="comment" class="form-control mb-3" rows="4" placeholder="Tell us about your experience..."><?= htmlspecialchars($comment) ?></textarea>

<button class="btn btn-primary w-100">Submit Review</button>
</form>
</div>
</body>
</html>
