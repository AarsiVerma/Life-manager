<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

// Start output buffering to catch any potential output
ob_start();

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors, we'll log them instead

if (!isset($_SESSION['user_id'])) {
    ob_end_clean(); // Clear any output
    die(json_encode(['success' => false, 'message' => 'User not logged in']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate inputs
        $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_STRING);
        $amountRaw = filter_input(INPUT_POST, 'amount', FILTER_SANITIZE_STRING);
        $amountRaw = str_replace(',', '.', trim((string)$amountRaw));
        $amount = $amountRaw !== '' ? filter_var($amountRaw, FILTER_VALIDATE_FLOAT) : false;
        $amount = $amount !== false ? round((float)$amount, 2) : false;
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
        $type = filter_input(INPUT_POST, 'type', FILTER_SANITIZE_STRING);
        $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_STRING);
        $user_id = $_SESSION['user_id'];

        // Validation checks
        $errors = [];

        if (empty($id)) {
            $errors[] = "Transaction ID is required";
        }

        if (!$amount || $amount <= 0) {
            $errors[] = "Amount must be positive";
        }

        if (empty($description) || strlen($description) < 2) {
            $errors[] = "Description is required";
        }

        $validCategories = ['food', 'transportation', 'entertainment', 'utilities', 'housing', 
                            'healthcare', 'education', 'personal', 'shopping', 'income', 'other'];
        if (!in_array($category, $validCategories)) {
            $errors[] = "Invalid category";
        }

        $validTypes = ['income', 'expense'];
        if (!in_array($type, $validTypes)) {
            $errors[] = "Invalid transaction type";
        }

        if (empty($date) || !strtotime($date)) {
            $errors[] = "Invalid date";
        }

        if (empty($errors)) {
            // Check if transaction belongs to user
            $stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = :id AND user_id = :user_id");
            $stmt->execute(['id' => $id, 'user_id' => $user_id]);
            
            if ($stmt->rowCount() === 0) {
                ob_end_clean(); // Clear any output
                die(json_encode(['success' => false, 'message' => 'Transaction not found or unauthorized']));
            }

            // Update transaction
            $stmt = $pdo->prepare("
                UPDATE transactions 
                SET amount = :amount,
                    description = :description,
                    category = :category,
                    type = :type,
                    date = :date
                WHERE id = :id AND user_id = :user_id
            ");

            $params = [
                'amount' => $amount,
                'description' => $description,
                'category' => $category,
                'type' => $type,
                'date' => $date,
                'id' => $id,
                'user_id' => $user_id
            ];

            $result = $stmt->execute($params);

            if ($result) {
                ob_end_clean(); // Clear any output
                echo json_encode(['success' => true]);
            } else {
                $errorInfo = $stmt->errorInfo();
                ob_end_clean(); // Clear any output
                echo json_encode(['success' => false, 'message' => 'Failed to update transaction: ' . $errorInfo[2]]);
            }
        } else {
            ob_end_clean(); // Clear any output
            echo json_encode(['success' => false, 'message' => implode(", ", $errors)]);
        }
    } catch (PDOException $e) {
        error_log('Database Error: ' . $e->getMessage());
        ob_end_clean(); // Clear any output
        echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
    } catch (Exception $e) {
        error_log('General Error: ' . $e->getMessage());
        ob_end_clean(); // Clear any output
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
} else {
    ob_end_clean(); // Clear any output
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
} 