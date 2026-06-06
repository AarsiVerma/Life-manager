<?php
include 'db.php';

$date = $_POST['date'];
$title = $_POST['title'];
$note = $_POST['note'];
session_start();
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    die("Error: User not logged in!");
}

$stmt = $pdo->prepare("INSERT INTO reminders (user_id, date, title, note) VALUES (?, ?, ?, ?)");
$stmt->execute([$user_id, $date, $title, $note]);

echo "Reminder added.";
?>
