<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

if (!isset($_GET["id"])) {
    header("Location: products.php");
    exit;
}

$id = (int)$_GET["id"];
$name = "";
$description = "";
$price = "";
$stock = "";
$errors = [];

$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $name = $row["name"];
    $description = $row["description"];
    $price = $row["price"];
    $stock = $row["stock"];
} else {
    $stmt->close();
    header("Location: products.php");
    exit;
}
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $stock = trim($_POST["stock"] ?? "");

    if ($name === "" || $price === "" || $stock === "") {
        $errors[] = "Name, price and stock are required.";
    }
    if ($price !== "" && !is_numeric($price)) {
        $errors[] = "Price must be a number.";
    }
    if ($stock !== "" && !ctype_digit($stock)) {
        $errors[] = "Stock must be a whole number.";
    }

    if (empty($errors)) {
        $p = (float)$price;
        $st = (int)$stock;
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ? WHERE product_id = ?");
        $stmt->bind_param("ssdii", $name, $description, $p, $st, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: products.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Product - Admin</title>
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
<h3 class="mb-0">Edit Product</h3>
<div>
<a href="products.php" class="btn btn-soft btn-sm">Back to Products</a>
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
<input type="text" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($name) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Price</label>
<input type="text" name="price" class="form-control form-control-sm" value="<?= htmlspecialchars($price) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label mb-1">Stock</label>
<input type="text" name="stock" class="form-control form-control-sm" value="<?= htmlspecialchars($stock) ?>" required>
</div>
<div class="col-12">
<label class="form-label mb-1">Description</label>
<input type="text" name="description" class="form-control form-control-sm" value="<?= htmlspecialchars($description) ?>">
</div>
<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Save Changes</button>
<a href="products.php" class="btn btn-secondary btn-sm ms-1">Cancel</a>
</div>
</form>

</div>
</div>
</body>
</html>
