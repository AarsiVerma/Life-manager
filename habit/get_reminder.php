<?php
include 'db.php';

$date = $_GET['date'];
session_start();
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT title, note FROM reminders WHERE user_id = ? AND date = ?");
$stmt->execute([$user_id, $date]);
$reminders = $stmt->fetchAll();

echo json_encode($reminders);
?>
