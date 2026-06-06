<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../database/db.php';

$payload = $_POST;
$id = intval($payload['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'error' => 'Invalid id']); exit; }

$fields = [];
$params = [];
$types = '';

if (isset($payload['title'])) { $fields[] = 'title = ?'; $params[] = $payload['title']; $types .= 's'; }
if (isset($payload['description'])) { $fields[] = 'description = ?'; $params[] = $payload['description']; $types .= 's'; }
if (isset($payload['priority']) && in_array($payload['priority'], ['low','medium','high'])) { $fields[] = 'priority = ?'; $params[] = $payload['priority']; $types .= 's'; }
if (isset($payload['due_date'])) { $fields[] = 'due_date = ?'; $params[] = $payload['due_date']; $types .= 's'; }
if (isset($payload['reminder_date'])) { $fields[] = 'reminder_date = ?'; $params[] = $payload['reminder_date']; $types .= 's'; }
if (isset($payload['recurring'])) { $fields[] = 'recurring = ?'; $params[] = $payload['recurring']; $types .= 's'; }
if (isset($payload['is_completed'])) { $fields[] = 'is_completed = ?'; $params[] = intval($payload['is_completed']); $types .= 'i'; if (intval($payload['is_completed'])) { $fields[] = 'completion_date = ?'; $params[] = date('Y-m-d H:i:s'); $types .= 's'; } }

if (isset($payload['category']) && trim($payload['category']) !== '') {
    $category = trim($payload['category']);
    $stmt = $conn->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $stmt->bind_param('s', $category); $stmt->execute(); $stmt->bind_result($cid);
    if ($stmt->fetch()) $category_id = $cid; else $category_id = null;
    $stmt->close();
    if (!$category_id) {
        $stmt = $conn->prepare('INSERT INTO categories (name) VALUES (?)'); $stmt->bind_param('s', $category); $stmt->execute(); $category_id = $stmt->insert_id; $stmt->close();
    }
    $fields[] = 'category_id = ?'; $params[] = $category_id; $types .= 'i';
}

if (empty($fields)) { echo json_encode(['success' => false, 'error' => 'No fields to update']); exit; }

$sql = 'UPDATE todos SET ' . implode(', ', $fields) . ' WHERE id = ? LIMIT 1';
$params[] = $id; $types .= 'i';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$ok = $stmt->execute();
if ($ok) echo json_encode(['success' => true]); else echo json_encode(['success' => false, 'error' => $stmt->error]);
$stmt->close();
?>
