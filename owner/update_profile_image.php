<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$error = "";
$success = "";

$current = null;
$stmt = $conn->prepare("SELECT profile_image FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($current);
$stmt->fetch();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["profile_image"])) {
    $file = $_FILES["profile_image"];

    if ($file["error"] !== 0) {
        $error = "Upload error.";
    } else {
        $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $allowed = ["jpg","jpeg","png","webp"];

        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, or WEBP allowed.";
        } else {
            $uploadDir = __DIR__ . "/../public/uploads/owners/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $newName = "owner_" . $user_id . "_" . bin2hex(random_bytes(6)) . "." . $ext;
            $fullPath = $uploadDir . $newName;

            if (!move_uploaded_file($file["tmp_name"], $fullPath)) {
                $error = "Failed to upload image.";
            } else {
                $dbPath = "uploads/owners/" . $newName;

                $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                $stmt->bind_param("si", $dbPath, $user_id);
                $stmt->execute();
                $stmt->close();

                header("Location: dashboard.php");
                exit;
            }
        }
    }
}

$imgSrc = $current ? ("../public/" . $current) : "https://via.placeholder.com/300x300?text=Owner";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Change Photo - Petco</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
    font-family: system-ui, sans-serif;
}
.card-box{
    width:95%;max-width:520px;
    background: rgba(15,23,42,0.95);
    border-radius: 1.75rem;
    padding: 2.2rem;
    color:#e5e7eb;
    box-shadow: 0 22px 60px rgba(15,23,42,0.9);
}
.preview{
    width:160px;height:160px;border-radius:50%;
    overflow:hidden;border:4px solid #38bdf8;
    box-shadow:0 0 18px rgba(56,189,248,0.55);
    background:#0f172a;
}
.preview img{width:100%;height:100%;object-fit:cover;display:block;}
.form-control{
    background:#0b1222;border:1px solid rgba(148,163,184,0.25);color:#e5e7eb;
}
.form-control:focus{
    background:#0b1222;border-color:#38bdf8;box-shadow:none;color:#e5e7eb;
}
.btn-soft{
    background:rgba(15,23,42,0.1);
    border-radius:999px;color:#e5e7eb;
    border:1px solid rgba(148,163,184,0.4);
}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
</style>
</head>
<body>
<div class="card-box">
<div class="d-flex justify-content-between align-items-center mb-3">
<h3 class="mb-0">Change Profile Photo</h3>
<a href="dashboard.php" class="btn btn-soft btn-sm">Back</a>
</div>

<div class="d-flex align-items-center gap-3 mb-3">
<div class="preview"><img src="<?= htmlspecialchars($imgSrc) ?>" alt="Owner"></div>
<div class="text-secondary small">
Upload a new image (JPG/PNG/WEBP).<br>
It will be saved for your account.
</div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<label class="form-label">Choose photo</label>
<input type="file" name="profile_image" class="form-control mb-3" accept="image/*" required>
<button class="btn btn-primary w-100">Save Photo</button>
</form>
</div>
</body>
</html>
