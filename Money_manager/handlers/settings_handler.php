<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$response = ['success' => false, 'message' => ''];

try {
    // Validate inputs
    $currency = in_array($_POST['currency'] ?? '', ['USD', 'EUR', 'GBP']) ? $_POST['currency'] : 'USD';
    $theme = in_array($_POST['theme'] ?? '', ['light', 'dark', 'system']) ? $_POST['theme'] : 'light';
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;

    // Update user settings in the database
    $stmt = $pdo->prepare("
        INSERT INTO user_settings (user_id, currency, theme, email_notifications) 
        VALUES (:user_id, :currency, :theme, :email_notifications)
        ON DUPLICATE KEY UPDATE 
        currency = VALUES(currency),
        theme = VALUES(theme),
        email_notifications = VALUES(email_notifications)
    ");

    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'currency' => $currency,
        'theme' => $theme,
        'email_notifications' => $email_notifications
    ]);

    // Update session
    $_SESSION['user_settings'] = [
        'currency' => $currency,
        'theme' => $theme,
        'email_notifications' => $email_notifications
    ];

    $response['success'] = true;
    $response['message'] = 'Settings updated successfully';
    
} catch (PDOException $e) {
    error_log('Settings update error: ' . $e->getMessage());
    $response['message'] = 'Database error while updating settings';
} catch (Exception $e) {
    error_log('Unexpected error in settings update: ' . $e->getMessage());
    $response['message'] = 'Unexpected error while updating settings';
}

echo json_encode($response);
exit;
?> 