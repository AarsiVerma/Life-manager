<?php
require_once __DIR__ . '/../config/config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = $_POST['habit_id'];
$conn->query("DELETE FROM habits WHERE id = $id");
header("Location: index.php");
    