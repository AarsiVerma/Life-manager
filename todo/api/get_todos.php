<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../database/db.php';

$response = ['success' => false];

$sql = "SELECT t.id, t.title, t.description, t.priority, c.name AS category, t.due_date, t.reminder_date, t.recurring, t.is_completed, t.completion_date, t.created_at, t.updated_at
        FROM todos t
        LEFT JOIN categories c ON t.category_id = c.id
        ORDER BY t.due_date IS NULL, t.due_date ASC, t.priority DESC, t.created_at DESC";

$result = $conn->query($sql);
if ($result) {
    $todos = [];
    while ($row = $result->fetch_assoc()) {
        $todos[] = $row;
    }
    $response['success'] = true;
    $response['data'] = $todos;
} else {
    $response['error'] = $conn->error;
}

echo json_encode($response);
?>
