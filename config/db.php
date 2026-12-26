<?php
$host = getenv('PETCO_DB_HOST') ?: 'localhost';
$user = getenv('PETCO_DB_USER') ?: 'root';
$pass = getenv('PETCO_DB_PASS') !== false ? getenv('PETCO_DB_PASS') : '';
$db   = getenv('PETCO_DB_NAME') ?: 'petco_db';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('Database connection failed.');
}
$conn->set_charset('utf8mb4');
?>
