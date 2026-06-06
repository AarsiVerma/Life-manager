<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

// Start output buffering to catch any potential output
ob_start();

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors, we'll log them instead

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    die(json_encode(['success' => false, 'message' => 'User not logged in']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_STRING);
        $user_id = $_SESSION['user_id'];

        if (empty($id)) {
            throw new Exception('Transaction ID is required');
        }

        // Check if transaction belongs to user
        $stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $id, 'user_id' => $user_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Transaction not found or unauthorized');
        }

        // Delete the transaction
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
        $result = $stmt->execute(['id' => $id, 'user_id' => $user_id]);

        if ($result) {
            ob_end_clean();
            echo json_encode(['success' => true]);
        } else {
            throw new Exception('Failed to delete transaction');
        }
    } catch (Exception $e) {
        error_log('Error deleting transaction: ' . $e->getMessage());
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
