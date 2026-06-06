<?php
require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "Connected to database successfully!\n\n";

    // Check if description column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'description'");
    if ($result->rowCount() == 0) {
        echo "Adding 'description' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN description TEXT AFTER habit_name");
        echo "✓ Added 'description' column\n";
    } else {
        echo "✓ 'description' column already exists\n";
    }

    // Check if category column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'category'");
    if ($result->rowCount() == 0) {
        echo "Adding 'category' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN category VARCHAR(50) DEFAULT 'General' AFTER description");
        echo "✓ Added 'category' column\n";
    } else {
        echo "✓ 'category' column already exists\n";
    }

    // Check if color column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'color'");
    if ($result->rowCount() == 0) {
        echo "Adding 'color' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN color VARCHAR(7) DEFAULT '#3B82F6' AFTER category");
        echo "✓ Added 'color' column\n";
    } else {
        echo "✓ 'color' column already exists\n";
    }

    // Check if frequency column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'frequency'");
    if ($result->rowCount() == 0) {
        echo "Adding 'frequency' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN frequency ENUM('daily', 'weekly', 'monthly') DEFAULT 'daily' AFTER color");
        echo "✓ Added 'frequency' column\n";
    } else {
        echo "✓ 'frequency' column already exists\n";
    }

    // Check if is_active column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'is_active'");
    if ($result->rowCount() == 0) {
        echo "Adding 'is_active' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN is_active TINYINT(1) DEFAULT 1 AFTER frequency");
        echo "✓ Added 'is_active' column\n";
    } else {
        echo "✓ 'is_active' column already exists\n";
    }

    // Check if created_at column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'created_at'");
    if ($result->rowCount() == 0) {
        echo "Adding 'created_at' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER is_active");
        echo "✓ Added 'created_at' column\n";
    } else {
        echo "✓ 'created_at' column already exists\n";
    }

    // Check if updated_at column exists
    $result = $pdo->query("SHOW COLUMNS FROM habits LIKE 'updated_at'");
    if ($result->rowCount() == 0) {
        echo "Adding 'updated_at' column...\n";
        $pdo->exec("ALTER TABLE habits ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        echo "✓ Added 'updated_at' column\n";
    } else {
        echo "✓ 'updated_at' column already exists\n";
    }

    // Create habit_logs table if it doesn't exist
    echo "\nCreating 'habit_logs' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS habit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        habit_id INT NOT NULL,
        log_date DATE NOT NULL,
        status TINYINT(1) NOT NULL DEFAULT 0,
        completed_at TIMESTAMP NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE,
        UNIQUE KEY unique_log (habit_id, log_date),
        INDEX idx_habit_date (habit_id, log_date),
        INDEX idx_date (log_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ 'habit_logs' table ready\n";

    // Create habit_streaks table if it doesn't exist
    echo "Creating 'habit_streaks' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS habit_streaks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        habit_id INT NOT NULL,
        current_streak INT DEFAULT 0,
        longest_streak INT DEFAULT 0,
        streak_start_date DATE,
        last_completed_date DATE,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE,
        UNIQUE KEY unique_streak (habit_id),
        INDEX idx_habit (habit_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ 'habit_streaks' table ready\n";

    echo "\n✅ Database migration completed successfully!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
