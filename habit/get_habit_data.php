<?php
require_once __DIR__ . '/../config/config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
session_start();
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    echo json_encode([]);
    exit;
}

$result = $conn->query("SELECT habit_name FROM habits WHERE user_id = $user_id");
$habits = [];

while ($row = $result->fetch_assoc()) {
    $habits[] = $row['habit_name'];
}

echo json_encode($habits);
?>
