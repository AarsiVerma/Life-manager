<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

session_start(); // Ensure session is started

if (!isset($_SESSION['user_id'])) {
    die("Error: User not logged in!"); // Stop execution if user is not logged in
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $amountRaw = filter_input(INPUT_POST, 'amount', FILTER_SANITIZE_STRING);
    $amountRaw = str_replace(',', '.', trim((string)$amountRaw));
    $amount = $amountRaw !== '' ? filter_var($amountRaw, FILTER_VALIDATE_FLOAT) : false;
    $amount = $amount !== false ? round((float)$amount, 2) : false;
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $type = filter_input(INPUT_POST, 'type', FILTER_SANITIZE_STRING);
    $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_STRING);
    $user_id = $_SESSION['user_id']; // Get user ID from session

    // Validation checks
    $errors = [];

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

    if (empty($user_id)) {
        $errors[] = "User ID is missing.";
    }

    // If no errors, add transaction
    if (empty($errors)) {
        $transaction = [
            'amount' => $amount,
            'description' => $description,
            'category' => $category,
            'type' => $type,
            'date' => $date,
            'user_id' => $user_id // Include user_id in the transaction data
        ];

        if (addTransaction($pdo, $transaction)) {
            setFlashMessage('success', $type === 'income' ? 'Income added successfully' : 'Expense added successfully');
        } else {
            setFlashMessage('danger', 'Failed to add transaction');
        }
    } else {
        setFlashMessage('danger', implode(", ", $errors));
    }
}

// Redirect back to the main page
header('Location: ../index.php');
exit;
