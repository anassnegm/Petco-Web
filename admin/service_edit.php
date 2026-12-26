<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

if (!isset($_GET["id"])) {
    header("Location: services.php");
    exit;
}

$id = (int)$_GET["id"];
$service_name = "";
$description = "";
$price = "";
$duration = "";
$errors = [];

$stmt = $conn->prepare("SELECT * FROM services WHERE service_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $service_name = $row["service_name"];
    $description = $row["description"];
    $price = $row["price"];
    $duration = $row["duration_minutes"];
} else {
    $stmt->close();
    header("Location: services.php");
    exit;
}
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $service_name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $duration = trim($_POST["duration"] ?? "");

    if ($service_name === "" || $price === "" || $duration === "") {
        $errors[] = "Name, price and duration are required.";
    }
    if ($price !== "" && !is_numeric($price)) {
        $errors[] = "Price must be a number.";
    }
    if ($duration !== "" && !ctype_digit($duration)) {
        $errors[] = "Duration must be a whole number of minutes.";
    }

    if (empty($errors)) {
        $p = (float)$price;
        $d = (int)$duration;
        $stmt = $conn->prepare("UPDATE services SET service_name = ?, description = ?, price = ?, duration_minutes = ? WHERE service_id = ?");
        $stmt->bind_param("ssdii", $service_name, $description, $p, $d, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: services.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Service - Admin</title>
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
    max-width:600px;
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
<h3 class="mb-0">Edit Service</h3>
<div>
<a href="services.php" class="btn btn-soft btn-sm">Back to Services</a>
</div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
</div>
<?php endif; ?>

<form method="post" class="row g-3">
<div class="col-12">
<label class="form-label mb-1">Name</label>
<input type="text" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($service_name) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Price</label>
<input type="text" name="price" class="form-control form-control-sm" value="<?= htmlspecialchars($price) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Duration (minutes)</label>
<input type="text" name="duration" class="form-control form-control-sm" value="<?= htmlspecialchars($duration) ?>" required>
</div>
<div class="col-12">
<label class="form-label mb-1">Description</label>
<input type="text" name="description" class="form-control form-control-sm" value="<?= htmlspecialchars($description) ?>">
</div>
<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Save Changes</button>
<a href="services.php" class="btn btn-secondary btn-sm ms-1">Cancel</a>
</div>
</form>

</div>
</div>
</body>
</html>
