<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || (int)$_SESSION["role_id"] !== 1) {
    header("Location: ../public/login.php");
    exit;
}

$users = [];
$sql = "SELECT u.user_id, u.name, u.email, u.phone, u.address, u.profile_image, u.role_id, r.role_name, u.created_at
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        ORDER BY u.user_id DESC";
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) $users[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Users - Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    min-height:100vh;margin:0;
    background: radial-gradient(circle at top left,#38bdf8,#0f172a);
    font-family:system-ui,sans-serif;
    display:flex;align-items:center;justify-content:center;
}
.wrapper{width:95%;max-width:1200px;}
.card-box{
    border-radius:1.5rem;
    background:rgba(15,23,42,0.96);
    padding:2rem;
    color:#e5e7eb;
    box-shadow:0 22px 60px rgba(15,23,42,0.9);
}
.table thead{background:#020617;}
.table td,.table th{vertical-align:middle;font-size:.85rem;}
.avatar{width:44px;height:44px;border-radius:50%;overflow:hidden;border:2px solid rgba(56,189,248,0.6);background:#0f172a;}
.avatar img{width:100%;height:100%;object-fit:cover;display:block;}
.btn-soft{background:rgba(15,23,42,0.1);border-radius:999px;color:#e5e7eb;border:1px solid rgba(148,163,184,0.4);}
.btn-soft:hover{background:#e5e7eb;color:#0f172a;}
</style>
</head>
<body>
<div class="wrapper">
<div class="card-box">
<div class="d-flex justify-content-between align-items-center mb-3">
<h3 class="mb-0">Users</h3>
<div>
<a href="dashboard.php" class="btn btn-soft btn-sm">Dashboard</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-dark table-striped align-middle">
<thead>
<tr>
<th>Photo</th>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>Role</th>
<th>Created</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach($users as $u): ?>
<?php $img = $u["profile_image"] ? ("../public/" . $u["profile_image"]) : "https://via.placeholder.com/150?text=User"; ?>
<tr>
<td><div class="avatar"><img src="<?= htmlspecialchars($img) ?>" alt="user"></div></td>
<td><?= (int)$u["user_id"] ?></td>
<td><?= htmlspecialchars($u["name"]) ?></td>
<td><?= htmlspecialchars($u["email"]) ?></td>
<td><?= htmlspecialchars($u["phone"] ?? "") ?></td>
<td><?= htmlspecialchars($u["role_name"]) ?></td>
<td><?= htmlspecialchars($u["created_at"]) ?></td>
<td><a class="btn btn-warning btn-sm" href="edit_user.php?id=<?= (int)$u["user_id"] ?>">Edit</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</div>
</body>
</html>
