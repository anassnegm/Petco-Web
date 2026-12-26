<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

$service_name = "";
$description = "";
$price = "";
$duration = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_service"])) {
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
        $stmt = $conn->prepare("INSERT INTO services (service_name, description, price, duration_minutes, is_active) VALUES (?,?,?,?,1)");
        $stmt->bind_param("ssdi", $service_name, $description, $p, $d);
        $stmt->execute();
        $stmt->close();
        header("Location: services.php");
        exit;
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM services WHERE service_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: services.php");
    exit;
}

$services = [];
$res = $conn->query("SELECT * FROM services ORDER BY service_id DESC");
while ($row = $res->fetch_assoc()) $services[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Services - Admin</title>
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
    font-size:0.9rem;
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
<h3 class="mb-0">Manage Services</h3>
<div>
<a href="dashboard.php" class="btn btn-soft btn-sm">Dashboard</a>
</div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
</div>
<?php endif; ?>

<form method="post" class="row g-2 mb-4">
<input type="hidden" name="add_service" value="1">
<div class="col-md-3">
<input type="text" name="name" class="form-control form-control-sm" placeholder="Service name" value="<?= htmlspecialchars($service_name) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="price" class="form-control form-control-sm" placeholder="Price" value="<?= htmlspecialchars($price) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="duration" class="form-control form-control-sm" placeholder="Duration (min)" value="<?= htmlspecialchars($duration) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="description" class="form-control form-control-sm" placeholder="Description" value="<?= htmlspecialchars($description) ?>">
</div>
<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Add Service</button>
</div>
</form>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Duration</th>
<th>Description</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($services as $s): ?>
<tr>
<td><?= $s["service_id"] ?></td>
<td><?= htmlspecialchars($s["service_name"]) ?></td>
<td><?= number_format($s["price"],2) ?></td>
<td><?= $s["duration_minutes"] ?> min</td>
<td><?= htmlspecialchars($s["description"]) ?></td>
<td>
<a href="service_edit.php?id=<?= $s["service_id"] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="services.php?delete=<?= $s["service_id"] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this service?')">Delete</a>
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
