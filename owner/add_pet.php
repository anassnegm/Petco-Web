<?php
session_start();
require_once "../config/db.php";
if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"]!=2){ header("Location: ../public/login.php"); exit; }

$user_id = $_SESSION["user_id"];
$name = $_SESSION["name"];
$errors=[];
$success="";

if($_SERVER["REQUEST_METHOD"]==="POST"){
    $pet_name=trim($_POST["pet_name"]);
    $species=trim($_POST["species"]);
    $breed=trim($_POST["breed"]);
    $age=trim($_POST["age"]);
    $gender=$_POST["gender"];
    $notes=trim($_POST["notes"]);
    $petImage=null;

    if($pet_name==""||$species=="") $errors[]="Fill required fields.";
    if($age!="" && !ctype_digit($age)) $errors[]="Age must be a number.";

    if(!empty($_FILES["pet_image"]["name"])){
        $ext=strtolower(pathinfo($_FILES["pet_image"]["name"],PATHINFO_EXTENSION));
        $allowed=["jpg","jpeg","png","webp"];
        if(!in_array($ext,$allowed)) $errors[]="Invalid image format.";
        if(empty($errors)){
            $petImage="uploads/pets/pet_".time().".".$ext;
            move_uploaded_file($_FILES["pet_image"]["tmp_name"],"../public/".$petImage);
        }
    }

    if(empty($errors)){
        $age_val = $age=="" ? null : (int)$age;
        if($age_val===null){
            $stmt=$conn->prepare("INSERT INTO pets (user_id,pet_name,pet_image,species,breed,age,gender,notes) VALUES (?,?,?, ?,?,NULL,?,?)");
            $stmt->bind_param("issssss",$user_id,$pet_name,$petImage,$species,$breed,$gender,$notes);
        } else {
            $stmt=$conn->prepare("INSERT INTO pets (user_id,pet_name,pet_image,species,breed,age,gender,notes) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("issssiss",$user_id,$pet_name,$petImage,$species,$breed,$age_val,$gender,$notes);
        }
        if($stmt->execute()) $success="Pet added successfully.";
        else $errors[]="Error adding pet.";
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Pet</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at top,#6366f1,#0f172a);}
.card{background:rgba(15,23,42,0.96);padding:2rem;border-radius:1.5rem;width:100%;max-width:500px;color:#e5e7eb;transform:translateY(30px);opacity:0;transition:.5s}
.card.show{transform:translateY(0);opacity:1}
input,select,textarea{background:rgba(15,23,42,0.85)!important;color:#e5e7eb!important;border:1px solid rgba(148,163,184,0.4)!important}
.btn-primary{background:linear-gradient(135deg,#6366f1,#38bdf8);border:none}
</style>
</head>
<body>
<div class="card" id="box">
<h3 class="mb-3 text-center">Add Pet</h3>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger small"><?php foreach($errors as $e) echo $e."<br>"; ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="alert alert-success small"><?= $success ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<div class="mb-3">
<label class="small">Pet Name</label>
<input type="text" name="pet_name" class="form-control" required>
</div>
<div class="mb-3">
<label class="small">Species</label>
<input type="text" name="species" class="form-control" required>
</div>
<div class="mb-3">
<label class="small">Breed</label>
<input type="text" name="breed" class="form-control">
</div>
<div class="mb-3">
<label class="small">Age</label>
<input type="text" name="age" class="form-control">
</div>
<div class="mb-3">
<label class="small">Gender</label>
<select name="gender" class="form-control">
<option>Male</option>
<option>Female</option>
<option>Unknown</option>
</select>
</div>
<div class="mb-3">
<label class="small">Pet Picture</label>
<input type="file" name="pet_image" class="form-control">
</div>
<div class="mb-3">
<label class="small">Notes</label>
<textarea name="notes" class="form-control" rows="3"></textarea>
</div>

<button class="btn btn-primary w-100 mt-2 py-2">Save Pet</button>
</form>

<div class="text-center mt-3 small">
<a href="pets.php" class="text-info">Back to pets</a>
</div>
</div>

<script>
document.getElementById("box").classList.add("show");
</script>
</body>
</html>
