<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../database/db.php';

$id = intval($_POST['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'error' => 'Invalid id']); exit; }

$stmt = $conn->prepare('DELETE FROM todos WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
if ($ok) echo json_encode(['success' => true]); else echo json_encode(['success' => false, 'error' => $stmt->error]);
$stmt->close();
?>
