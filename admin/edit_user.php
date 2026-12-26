<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 1) {
    header("Location: ../public/login.php");
    exit;
}

if (!isset($_GET["id"])) {
    header("Location: users.php");
    exit;
}

$id = (int)$_GET["id"];

$roles = [];
$res = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_id");
while ($r = $res->fetch_assoc()) $roles[] = $r;

$stmt = $conn->prepare("SELECT user_id, name, email, phone, address, profile_image, role_id FROM users WHERE user_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: users.php");
    exit;
}

$errors = [];
$name = $user["name"];
$email = $user["email"];
$phone = $user["phone"] ?? "";
$address = $user["address"] ?? "";
$role_id = (int)$user["role_id"];
$current_image = $user["profile_image"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $role_id = (int)($_POST["role_id"] ?? 0);

    if ($name === "" || $email === "" || $role_id <= 0) $errors[] = "Name, email, role are required.";
    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ? LIMIT 1");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Email already used by another user.";
        $stmt->close();
    }

    $newImagePath = $current_image;

    if (empty($errors) && !empty($_FILES["profile_image"]["name"])) {
        $file = $_FILES["profile_image"];
        if ($file["error"] !== 0) {
            $errors[] = "Upload error.";
        } else {
            $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
            $allowed = ["jpg","jpeg","png","webp"];
            if (!in_array($ext, $allowed)) {
                $errors[] = "Only JPG, PNG, WEBP allowed.";
            } else {
                $dir = __DIR__ . "/../public/uploads/users/";
                if (!is_dir($dir)) mkdir($dir, 0777, true);

                $newName = "user_" . $id . "_" . bin2hex(random_bytes(6)) . "." . $ext;
                $fullPath = $dir . $newName;

                if (!move_uploaded_file($file["tmp_name"], $fullPath)) {
                    $errors[] = "Failed to upload image.";
                } else {
                    $newImagePath = "uploads/users/" . $newName;
                }
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, role_id=?, profile_image=? WHERE user_id=?");
        $stmt->bind_param("ssssisi", $name, $email, $phone, $address, $role_id, $newImagePath, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: users.php");
        exit;
    }
}

$img = $current_image ? ("../public/" . $current_image) : "https://via.placeholder.com/300?text=User";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit User - Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh;margin:0;background:radial-gradient(circle at top left,#38bdf8,#0f172a);font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;}
.wrapper{width:95%;max-width:850px;}
.card-box{border-radius:1.5rem;background:rgba(15,23,42,0.96);padding:2rem;color:#e5e7eb;box-shadow:0 22px 60px rgba(15,23,42,0.9);}
.preview{width:140px;height:140px;border-radius:50%;overflow:hidden;border:4px solid #38bdf8;box-shadow:0 0 18px rgba(56,189,248,0.55);background:#0f172a;}
.preview img{width:100%;height:100%;object-fit:cover;display:block;}
.form-control,.form-select{background:#0b1222;border:1px solid rgba(148,163,184,0.25);color:#e5e7eb;}
.form-control:focus,.form-select:focus{background:#0b1222;border-color:#38bdf8;box-shadow:none;color:#e5e7eb;}
.btn-soft{background:rgba(15,23,42,0.1);border-radius:999px;color:#e5e7eb;border:1px solid rgba(148,163,184,0.4);}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between align-items-center mb-3">
<h3 class="mb-0">Edit User #<?= (int)$id ?></h3>
<div>
<a href="users.php" class="btn btn-soft btn-sm">Back</a>
</div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger py-2">
<?php foreach($errors as $e) echo htmlspecialchars($e)."<br>"; ?>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="row g-3">
<div class="col-md-4">
<div class="preview mb-2"><img src="<?= htmlspecialchars($img) ?>" alt="user"></div>
<label class="form-label">Profile image</label>
<input type="file" name="profile_image" class="form-control" accept="image/*">
<div class="text-secondary small mt-1">Leave empty to keep current.</div>
</div>

<div class="col-md-8">
<div class="row g-3">
<div class="col-md-6">
<label class="form-label">Name</label>
<input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
</div>

<div class="col-md-6">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
</div>

<div class="col-md-6">
<label class="form-label">Phone</label>
<input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
</div>

<div class="col-md-6">
<label class="form-label">Role</label>
<select name="role_id" class="form-select" required>
<?php foreach($roles as $r): ?>
<option value="<?= (int)$r["role_id"] ?>" <?= ((int)$r["role_id"] === (int)$role_id) ? "selected" : "" ?>>
<?= htmlspecialchars($r["role_name"]) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="col-12">
<label class="form-label">Address</label>
<input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>">
</div>

<div class="col-12 mt-2">
<button class="btn btn-primary">Save Changes</button>
<a href="users.php" class="btn btn-secondary ms-1">Cancel</a>
</div>
</div>
</div>
</form>

</div>
</div>
</body>
</html>
