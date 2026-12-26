<?php
session_start();
require_once "../config/db.php";

if (isset($_SESSION["user_id"], $_SESSION["role_id"])) {
    $r = (int)$_SESSION["role_id"];
    if ($r === 1) { header("Location: ../admin/dashboard.php"); exit; }
    if ($r === 2) { header("Location: ../owner/dashboard.php"); exit; }
    if ($r === 3) { header("Location: ../staff/dashboard.php"); exit; }
}

$prefill_email = $_COOKIE["remember_email"] ?? "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter email and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, name, password, role_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user["password"])) {
            $error = "Invalid email or password.";
        } else {
            $_SESSION["user_id"] = (int)$user["user_id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["role_id"] = (int)$user["role_id"];

            if (!empty($_POST["remember"])) {
                setcookie("remember_email", $email, time() + (86400 * 30), "/");
            } else {
                setcookie("remember_email", "", time() - 3600, "/");
            }

            $r = (int)$user["role_id"];
            if ($r === 1) { header("Location: ../admin/dashboard.php"); exit; }
            if ($r === 2) { header("Location: ../owner/dashboard.php"); exit; }
            if ($r === 3) { header("Location: ../staff/dashboard.php"); exit; }

            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Petco</title>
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
    width:95%;max-width:520px;
    border-radius:1.6rem;
    background:rgba(15,23,42,.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,.9);
    opacity:0;
    transform: translateY(18px);
    transition: all .6s ease;
}
.cardx.show{opacity:1;transform: translateY(0);}
.form-control{
    background:#0b1222;
    border:1px solid rgba(148,163,184,.25);
    color:#e5e7eb;
    border-radius:.9rem;
    padding:.85rem 1rem;
}
.form-control:focus{
    background:#0b1222;
    border-color:#38bdf8;
    box-shadow:none;
    color:#e5e7eb;
}
.btn-brand{
    background:#38bdf8;
    color:#062033;
    border:none;
    border-radius:999px;
    padding:.7rem 1.1rem;
    font-weight:800;
    transition: all .25s ease;
}
.btn-brand:hover{filter:brightness(1.06); transform: translateY(-1px);}
.btn-soft{
    background:rgba(15,23,42,.1);
    border-radius:999px;
    color:#e5e7eb;
    border:1px solid rgba(148,163,184,.4);
    padding:.55rem 1rem;
    transition: all .25s ease;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;transform: translateY(-1px);}
.muted{color:rgba(229,231,235,.65);}
.form-check-input{background-color:#0b1222;border-color:rgba(148,163,184,.35);}
.form-check-input:checked{background-color:#38bdf8;border-color:#38bdf8;}
</style>
</head>
<body>
<div class="cardx" id="card">
<div class="d-flex justify-content-between align-items-start mb-3">
<div>
<div class="muted small">🐾 Petco</div>
<h2 class="mb-0">Welcome back</h2>
<div class="muted">Login to continue.</div>
</div>
<a class="btn-soft btn-sm" href="index.php">Home</a>
</div>

<?php if ($error): ?>
<div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="mt-2">
<div class="mb-3">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($prefill_email) ?>">
</div>

<div class="mb-2">
<label class="form-label">Password</label>
<input type="password" name="password" class="form-control" required>
</div>

<div class="form-check mt-2 mb-3">
<input class="form-check-input" type="checkbox" name="remember" id="remember" <?= $prefill_email ? "checked" : "" ?>>
<label class="form-check-label muted" for="remember">Remember me</label>
</div>

<button class="btn-brand w-100">Login</button>

<div class="mt-3 d-flex justify-content-between align-items-center">
<div class="muted small">No account?</div>
<a class="btn-soft btn-sm" href="register.php">Create one</a>
</div>
</form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("card").classList.add("show");
});
</script>
</body>
</html>
