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

if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['habit_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'habit_id is required']);
        exit;
    }

    $habit_id = (int)$data['habit_id'];

    // Verify habit belongs to user
    $habit = $manager->getHabit($habit_id);
    if (!$habit) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Habit not found']);
        exit;
    }

    $habit_name = isset($data['habit_name']) ? trim($data['habit_name']) : $habit['habit_name'];
    $description = isset($data['description']) ? trim($data['description']) : $habit['description'];
    $category = isset($data['category']) ? trim($data['category']) : $habit['category'];
    $color = isset($data['color']) ? trim($data['color']) : $habit['color'];

    $result = $manager->updateHabit($habit_id, $habit_name, $description, $category, $color);

    if ($result['success']) {
        $updated_habit = $manager->getHabit($habit_id);
        echo json_encode(['success' => true, 'data' => $updated_habit]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
