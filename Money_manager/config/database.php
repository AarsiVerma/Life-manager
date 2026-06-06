<?php
// Database connection configuration
require_once __DIR__ . '/../../config/config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Create user_settings table if it doesn't exist
    try {
        $sql = file_get_contents(__DIR__ . '/../database/user_settings.sql');
        $pdo->exec($sql);
    } catch (PDOException $e) {
        error_log('Error creating user_settings table: ' . $e->getMessage());
    }

    // Create transactions table with correct structure
    try {
        // Create transactions table
        $sql = "CREATE TABLE IF NOT EXISTS transactions (
            id VARCHAR(36) PRIMARY KEY,
            user_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            description VARCHAR(255) NOT NULL,
            category VARCHAR(50) NOT NULL,
            type ENUM('income', 'expense') NOT NULL,
            date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
        
        // Ensure user_id is INT to match users.id (fixes error 150)
        try {
            $pdo->exec("ALTER TABLE transactions MODIFY COLUMN user_id INT NOT NULL");
        } catch (PDOException $e) {
            error_log('Note: Column modification ignored: ' . $e->getMessage());
        }
        
        // Add foreign key if it doesn't exist
        try {
            $pdo->exec("ALTER TABLE transactions ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
        } catch (PDOException $e) {
            // Ignore if foreign key already exists
            error_log('Note: Foreign key might already exist: ' . $e->getMessage());
        }
    } catch (PDOException $e) {
        error_log('Error creating transactions table: ' . $e->getMessage());
    }
    
    // Initialize user settings in session if user is logged in
    if (isset($_SESSION['user_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT currency, theme, email_notifications FROM user_settings WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($settings) {
                $_SESSION['user_settings'] = $settings;
            } else {
                // Set default settings if none exist
                $_SESSION['user_settings'] = [
                    'currency' => 'USD',
                    'theme' => 'light',
                    'email_notifications' => 0
                ];
                
                // Insert default settings into database
                $stmt = $pdo->prepare("
                    INSERT INTO user_settings (user_id, currency, theme, email_notifications)
                    VALUES (?, 'USD', 'light', 0)
                ");
                $stmt->execute([$_SESSION['user_id']]);
            }
        } catch (PDOException $e) {
            error_log('Error initializing user settings: ' . $e->getMessage());
        }
    }
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}