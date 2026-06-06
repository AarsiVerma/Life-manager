<?php
require_once __DIR__ . '/../db.php';
session_start();
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['habit_id'], $input['date'], $input['status'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$habit_id = (int) $input['habit_id'];
$date = $input['date'];
$status = $input['status'] ? 1 : 0;

$checkHabit = $pdo->prepare('SELECT id FROM habits WHERE id = ? AND user_id = ?');
$checkHabit->execute([$habit_id, $user_id]);
if ($checkHabit->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Habit not found']);
    exit;
}

$checkExisting = $pdo->prepare('SELECT id FROM habit_logs WHERE habit_id = ? AND date = ?');
$checkExisting->execute([$habit_id, $date]);

if ($checkExisting->rowCount() > 0) {
    $update = $pdo->prepare('UPDATE habit_logs SET status = ? WHERE habit_id = ? AND date = ?');
    $update->execute([$status, $habit_id, $date]);
} else {
    $insert = $pdo->prepare('INSERT INTO habit_logs (habit_id, date, status) VALUES (?, ?, ?)');
    $insert->execute([$habit_id, $date, $status]);
}

echo json_encode(['success' => true]);
