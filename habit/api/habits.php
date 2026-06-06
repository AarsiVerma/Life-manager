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

// Set content type
header('Content-Type: application/json');

// Get all habits
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $habits = $manager->getAllHabits(true);
    echo json_encode(['success' => true, 'data' => $habits]);
    exit;
}

// Create new habit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['habit_name']) || empty(trim($data['habit_name']))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Habit name is required']);
        exit;
    }

    $habit_name = trim($data['habit_name']);
    $description = isset($data['description']) ? trim($data['description']) : '';
    $category = isset($data['category']) ? trim($data['category']) : 'General';
    $color = isset($data['color']) ? trim($data['color']) : '#3B82F6';
    $frequency = isset($data['frequency']) ? trim($data['frequency']) : 'daily';

    error_log("Creating habit with: " . json_encode(['habit_name' => $habit_name, 'category' => $category, 'frequency' => $frequency]));

    $result = $manager->createHabit($habit_name, $description, $category, $color, $frequency);

    if ($result['success']) {
        $createdHabit = $manager->getHabit($result['habit_id']);
        http_response_code(201);
        echo json_encode(['success' => true, 'data' => $createdHabit]);
    } else {
        error_log("Create habit error: " . $result['error']);
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
