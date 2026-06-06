<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../lib/HabitManager.php';

session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$manager = new HabitManager($pdo, $user_id);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $habit_id = isset($_GET['habit_id']) ? (int)$_GET['habit_id'] : null;
    $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');

    if (!$habit_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'habit_id is required']);
        exit;
    }

    // Verify habit belongs to user
    $habit = $manager->getHabit($habit_id);
    if (!$habit) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Habit not found']);
        exit;
    }

    $logs = $manager->getMonthlyLogs($habit_id, $year, $month);
    echo json_encode(['success' => true, 'data' => $logs]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
