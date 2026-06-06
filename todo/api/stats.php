<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../database/db.php';

$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('this week'));
$weekEnd = date('Y-m-d', strtotime('this week +6 days'));

$response = ['success' => false];

$sqlTotal = 'SELECT COUNT(*) AS total FROM todos';
$sqlDueToday = "SELECT COUNT(*) AS dueToday FROM todos WHERE DATE(due_date) = ? AND is_completed = 0";
$sqlCompletedToday = "SELECT COUNT(*) AS completedToday FROM todos WHERE DATE(completion_date) = ?";
$sqlOverdue = "SELECT COUNT(*) AS overdue FROM todos WHERE DATE(due_date) < ? AND is_completed = 0";
$sqlCompletedWeek = "SELECT COUNT(*) AS completedWeek FROM todos WHERE DATE(completion_date) BETWEEN ? AND ?";

$data = [];
if ($res = $conn->query($sqlTotal)) { $row = $res->fetch_assoc(); $data['total'] = intval($row['total']); }

$stmt = $conn->prepare($sqlDueToday); $stmt->bind_param('s', $today); $stmt->execute(); $stmt->bind_result($dueToday); $stmt->fetch(); $stmt->close(); $data['dueToday'] = intval($dueToday);

$stmt = $conn->prepare($sqlCompletedToday); $stmt->bind_param('s', $today); $stmt->execute(); $stmt->bind_result($completedToday); $stmt->fetch(); $stmt->close(); $data['completedToday'] = intval($completedToday);

$stmt = $conn->prepare($sqlOverdue); $stmt->bind_param('s', $today); $stmt->execute(); $stmt->bind_result($overdue); $stmt->fetch(); $stmt->close(); $data['overdue'] = intval($overdue);

$stmt = $conn->prepare($sqlCompletedWeek); $stmt->bind_param('ss', $weekStart, $weekEnd); $stmt->execute(); $stmt->bind_result($completedWeek); $stmt->fetch(); $stmt->close(); $data['completedWeek'] = intval($completedWeek);

$response['success'] = true;
$response['data'] = $data;

echo json_encode($response);
?>
