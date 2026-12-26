<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$pet_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($pet_id > 0) {
    $stmt = $conn->prepare("DELETE FROM pets WHERE pet_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $pet_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: pets.php");
exit;
