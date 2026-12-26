<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

$name = "";
$description = "";
$price = "";
$stock = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_product"])) {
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
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, is_active) VALUES (?,?,?,?,1)");
        $stmt->bind_param("ssdi", $name, $description, $p, $st);
        $stmt->execute();
        $stmt->close();
        header("Location: products.php");
        exit;
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: products.php");
    exit;
}

$products = [];
$res = $conn->query("SELECT * FROM products ORDER BY product_id DESC");
while ($row = $res->fetch_assoc()) $products[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Products - Admin</title>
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
<h3 class="mb-0">Manage Products</h3>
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
<input type="hidden" name="add_product" value="1">
<div class="col-md-3">
<input type="text" name="name" class="form-control form-control-sm" placeholder="Product name" value="<?= htmlspecialchars($name) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="price" class="form-control form-control-sm" placeholder="Price" value="<?= htmlspecialchars($price) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="stock" class="form-control form-control-sm" placeholder="Stock" value="<?= htmlspecialchars($stock) ?>" required>
</div>
<div class="col-md-3">
<input type="text" name="description" class="form-control form-control-sm" placeholder="Description" value="<?= htmlspecialchars($description) ?>">
</div>
<div class="col-12 mt-2">
<button class="btn btn-primary btn-sm">Add Product</button>
</div>
</form>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Stock</th>
<th>Description</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($products as $p): ?>
<tr>
<td><?= $p["product_id"] ?></td>
<td><?= htmlspecialchars($p["name"]) ?></td>
<td><?= number_format($p["price"],2) ?></td>
<td><?= $p["stock"] ?></td>
<td><?= htmlspecialchars($p["description"]) ?></td>
<td>
<a href="product_edit.php?id=<?= $p["product_id"] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="products.php?delete=<?= $p["product_id"] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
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
