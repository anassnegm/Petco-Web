<?php
session_start();
require_once "../config/db.php";

if (isset($_SESSION["user_id"], $_SESSION["role_id"])) {
    $r = (int)$_SESSION["role_id"];
    if ($r === 1) { header("Location: ../admin/dashboard.php"); exit; }
    if ($r === 2) { header("Location: ../owner/dashboard.php"); exit; }
    if ($r === 3) { header("Location: ../staff/dashboard.php"); exit; }
}

$errors = [];
$name = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || $email === "" || $password === "") $errors[] = "Name, email and password are required.";
    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Email already exists.";
        $stmt->close();
    }

    $imagePath = null;

    if (empty($errors) && !empty($_FILES["profile_image"]["name"])) {
        $file = $_FILES["profile_image"];

        if ($file["error"] !== 0) {
            $errors[] = "Upload error.";
        } else {
            $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
            $allowed = ["jpg","jpeg","png","webp"];

            if (!in_array($ext, $allowed)) {
                $errors[] = "Profile image must be JPG, PNG, or WEBP.";
            } else {
                $uploadDir = __DIR__ . "/uploads/owners/";
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                $newName = "owner_" . bin2hex(random_bytes(8)) . "." . $ext;
                $fullPath = $uploadDir . $newName;

                if (!move_uploaded_file($file["tmp_name"], $fullPath)) {
                    $errors[] = "Failed to upload image.";
                } else {
                    $imagePath = "uploads/owners/" . $newName;
                }
            }
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role_id = 2;

        $stmt = $conn->prepare("INSERT INTO users (name,email,phone,password,role_id,profile_image) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssis", $name, $email, $phone, $hash, $role_id, $imagePath);

        if (!$stmt->execute()) {
            $errors[] = "DB error: " . $stmt->error;
        } else {
            $user_id = $stmt->insert_id;
            $stmt->close();

            $_SESSION["user_id"] = $user_id;
            $_SESSION["name"] = $name;
            $_SESSION["role_id"] = $role_id;

            header("Location: ../owner/dashboard.php");
            exit;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at top left,#38bdf8,#0f172a);font-family:system-ui,sans-serif;}
.card{width:95%;max-width:540px;background:rgba(15,23,42,.95);border-radius:1.75rem;padding:2.3rem;color:#e5e7eb;box-shadow:0 22px 60px rgba(15,23,42,.9);}
.form-control{background:#0b1222;border:1px solid rgba(148,163,184,.25);color:#e5e7eb;}
.form-control:focus{background:#0b1222;border-color:#38bdf8;box-shadow:none;color:#e5e7eb;}
</style>
</head>
<body>
<div class="card">
<h3 class="mb-2">Create Owner Account</h3>
<p class="text-secondary mb-3">Register to manage your pets and appointments.</p>

<?php if ($errors): ?>
<div class="alert alert-danger">
<?php foreach($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<div class="row g-3">
<div class="col-12">
<label class="form-label">Full Name</label>
<input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
</div>

<div class="col-12">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
</div>

<div class="col-12">
<label class="form-label">Phone</label>
<input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
</div>

<div class="col-12">
<label class="form-label">Password</label>
<input type="password" name="password" class="form-control" required>
</div>

<div class="col-12">
<label class="form-label">Profile Photo</label>
<input type="file" name="profile_image" class="form-control" accept="image/*">
</div>

<div class="col-12 mt-2">
<button class="btn btn-primary w-100">Register</button>
</div>

<div class="col-12 text-center">
<span class="text-secondary">Already have an account?</span>
<a href="login.php" class="text-info ms-1">Login</a>
</div>
</div>
</form>
</div>
</body>
</html>
