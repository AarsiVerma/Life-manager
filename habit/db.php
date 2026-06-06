<?php
require_once __DIR__ . '/../config/config.php';

$charset = 'utf8mb4';
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    $pdo->exec("CREATE TABLE IF NOT EXISTS habits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        habit_name VARCHAR(255) NOT NULL,
        description TEXT NULL,
        category VARCHAR(50) DEFAULT 'General',
        color VARCHAR(7) DEFAULT '#3B82F6',
        frequency ENUM('daily','weekly','monthly') DEFAULT 'daily',
        is_active TINYINT(1) DEFAULT 1,
        start_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_active (user_id, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS habit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        habit_id INT NOT NULL,
        log_date DATE NOT NULL,
        status TINYINT(1) NOT NULL DEFAULT 0,
        completed_at TIMESTAMP NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE,
        UNIQUE KEY unique_habit_log (habit_id, log_date),
        INDEX idx_habit_date (habit_id, log_date),
        INDEX idx_log_date (log_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try {
        $existingColumns = $pdo->query("SHOW COLUMNS FROM habit_logs")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('date', $existingColumns, true) && !in_array('log_date', $existingColumns, true)) {
            $pdo->exec("ALTER TABLE habit_logs CHANGE COLUMN `date` `log_date` DATE NOT NULL");
        }
    } catch (PDOException $e) {
        // If automatic schema migration fails, let the app continue using the existing table structure.
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS habit_streaks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        habit_id INT NOT NULL,
        current_streak INT DEFAULT 0,
        longest_streak INT DEFAULT 0,
        streak_start_date DATE NULL,
        last_completed_date DATE NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE,
        UNIQUE KEY unique_habit_streak (habit_id),
        INDEX idx_streak_habit (habit_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (PDOException $e) {
    throw new PDOException($e->getMessage(), (int)$e->getCode());
}
?>
