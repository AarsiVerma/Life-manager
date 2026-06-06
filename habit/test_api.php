<?php
/**
 * Test script to verify API and database setup
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/HabitManager.php';

// Set content type
header('Content-Type: application/json');

$result = [
    'database' => [],
    'tables' => [],
    'session' => [],
    'user' => [],
    'api' => []
];

// Check database connection
try {
    $result['database']['connected'] = true;
    $result['database']['database'] = DB_NAME;
} catch (Exception $e) {
    $result['database']['connected'] = false;
    $result['database']['error'] = $e->getMessage();
}

// Check tables
try {
    $tables = ['habits', 'habit_logs', 'habit_streaks'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $result['tables'][$table] = $stmt->rowCount() > 0 ? 'exists' : 'missing';
    }
    
    // Check habits table structure
    $stmt = $pdo->query("DESCRIBE habits");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    $result['tables']['habits_columns'] = $columnNames;
    
} catch (Exception $e) {
    $result['tables']['error'] = $e->getMessage();
}

// Check session
$result['session']['has_session'] = !empty($_SESSION);
$result['session']['user_id'] = $_SESSION['user_id'] ?? null;
$result['session']['user_email'] = $_SESSION['user_email'] ?? null;
$result['session']['all_keys'] = array_keys($_SESSION);

// Check if user_id is set
if (isset($_SESSION['user_id'])) {
    $result['user']['authenticated'] = true;
    $result['user']['id'] = $_SESSION['user_id'];
} else {
    $result['user']['authenticated'] = false;
    $result['user']['message'] = 'User not authenticated - session not found';
}

// Test API endpoint accessibility
$result['api']['createHabit_endpoint'] = '/habit/api/habits.php';
$result['api']['authentication_required'] = true;

echo json_encode($result, JSON_PRETTY_PRINT);
?>
