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
    $stats = $manager->getDashboardStats();
    $trend = $manager->getCompletionTrend(14);
    echo json_encode(['success' => true, 'data' => array_merge($stats, ['trend' => $trend])]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
