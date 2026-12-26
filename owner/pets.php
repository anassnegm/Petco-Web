<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role_id"] != 2) {
    header("Location: ../public/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$pets = [];
$stmt = $conn->prepare("SELECT * FROM pets WHERE user_id=? ORDER BY pet_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $pets[] = $row;
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>My Pets</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body {
    margin: 0;
    padding: 40px 0;
    background: #0f172a;
    font-family: system-ui, sans-serif;
    color: #e2e8f0;
}

.container {
    width: 95%;
    max-width: 1200px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

a.btn {
    padding: 10px 18px;
    background: #38bdf8;
    border-radius: 6px;
    color: #0f172a;
    text-decoration: none;
    font-weight: 600;
}
a.btn:hover {
    background: #7dd3fc;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
}

/* Card container */
.flip-card {
    background: transparent;
    width: 100%;
    height: 360px;
    perspective: 1000px;
    cursor: pointer;
}

/* Card inner (handles flipping) */
.flip-inner {
    width: 100%;
    height: 100%;
    position: relative;
    text-align: center;
    transition: transform .6s;
    transform-style: preserve-3d;
    border-radius: 14px;
}

/* Flip when clicked */
.flip-card.active .flip-inner {
    transform: rotateY(180deg);
}

/* Front + Back shared */
.flip-face {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    border-radius: 14px;
    overflow: hidden;
    background: #1e293b;
}

/* FRONT */
.flip-front {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.flip-front img {
    width: 100%;
    height: 78%;
    object-fit: cover;
}

.flip-front h3 {
    margin-top: 10px;
    font-size: 1.2rem;
    font-weight: 600;
}

/* BACK – compact + cleaner */
.flip-back {
    transform: rotateY(180deg);
    padding: 14px 16px;
    text-align: left;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    box-sizing: border-box;
}

.info {
    margin: 2px 0;
    font-size: .9rem;
    line-height: 1.3;
}

.delete-btn {
    margin-top: 12px;
    width: 100%;
    display: inline-block;
    background: #ef4444;
    padding: 9px;
    color: white;
    text-align: center;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
}
.delete-btn:hover {
    background: #f87171;
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>My Pets</h2>
        <div>
            <a href="dashboard.php" class="btn">Dashboard</a>
            <a href="add_pet.php" class="btn">Add Pet</a>
        </div>
    </div>

    <div class="grid">

        <?php if (empty($pets)): ?>
            <p>No pets yet. Add one!</p>
        <?php endif; ?>

        <?php foreach ($pets as $p): ?>
        <div class="flip-card" onclick="this.classList.toggle('active')">
            <div class="flip-inner">

                <!-- FRONT -->
                <div class="flip-face flip-front">
                    <?php if ($p['pet_image']): ?>
                        <img src="../public/<?= htmlspecialchars($p['pet_image']) ?>">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/300x240?text=Pet">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($p['pet_name']) ?></h3>
                </div>

                <!-- BACK -->
                <div class="flip-face flip-back">
                    <div class="info"><strong>Species:</strong> <?= htmlspecialchars($p['species']) ?></div>
                    <div class="info"><strong>Breed:</strong> <?= htmlspecialchars($p['breed']) ?></div>
                    <div class="info"><strong>Age:</strong> <?= htmlspecialchars($p['age']) ?></div>
                    <div class="info"><strong>Gender:</strong> <?= htmlspecialchars($p['gender']) ?></div>
                    <div class="info"><strong>Notes:</strong> <?= htmlspecialchars($p['notes']) ?></div>

                    <a href="delete_pet.php?id=<?= $p['pet_id'] ?>"
                       class="delete-btn"
                       onclick="event.stopPropagation(); return confirm('Delete this pet?');">
                       Delete Pet
                    </a>
                </div>

            </div>
        </div>
        <?php endforeach; ?>

    </div>
</div>

<script>
// flip handled by onclick on .flip-card
</script>

</body>
</html>
