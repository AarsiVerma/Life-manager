<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../database/db.php';

$payload = $_POST;
$title = trim($payload['title'] ?? '');
$description = trim($payload['description'] ?? '');
$priority = in_array($payload['priority'] ?? 'low', ['low','medium','high']) ? $payload['priority'] : 'low';
$category = trim($payload['category'] ?? '');
$due_date = $payload['due_date'] ?? null;
$reminder_date = $payload['reminder_date'] ?? null;
$recurring = $payload['recurring'] ?? null;

if ($title === '') {
    echo json_encode(['success' => false, 'error' => 'Title is required']);
    exit;
}

// find or create category
$category_id = null;
if ($category !== '') {
    $stmt = $conn->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $stmt->bind_param('s', $category);
    $stmt->execute();
    $stmt->bind_result($cid);
    if ($stmt->fetch()) $category_id = $cid;
    $stmt->close();
    if (!$category_id) {
        $stmt = $conn->prepare('INSERT INTO categories (name) VALUES (?)');
        $stmt->bind_param('s', $category);
        $stmt->execute();
        $category_id = $stmt->insert_id;
        $stmt->close();
    }
}

$stmt = $conn->prepare('INSERT INTO todos (title, description, priority, category_id, due_date, reminder_date, recurring) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('sssisss', $title, $description, $priority, $category_id, $due_date, $reminder_date, $recurring);
$ok = $stmt->execute();
if ($ok) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
$stmt->close();
?>
