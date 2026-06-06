<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to generate a UUID
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// Function to get all transactions for a specific user
function getAllTransactions($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = :user_id ORDER BY date DESC");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Function to add a transaction
function addTransaction($pdo, $transaction) {
    $uuid = generateUUID();
    
    $stmt = $pdo->prepare("INSERT INTO transactions (id, amount, description, category, type, date, user_id) 
                            VALUES (:id, :amount, :description, :category, :type, :date, :user_id)");
    
    $stmt->bindParam(':id', $uuid);
    $stmt->bindValue(':amount', number_format((float)$transaction['amount'], 2, '.', ''));
    $stmt->bindParam(':description', $transaction['description']);
    $stmt->bindParam(':category', $transaction['category']);
    $stmt->bindParam(':type', $transaction['type']);
    $stmt->bindParam(':date', $transaction['date']);
    $stmt->bindParam(':user_id', $transaction['user_id']); // Ensure user_id is included

    return $stmt->execute();
}

// Function to delete a transaction (only if it belongs to the user)
function deleteTransaction($pdo, $id, $user_id) {
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    return $stmt->execute();
}

// Function to calculate totals for a specific user
function calculateTotals($pdo, $user_id) {
    $totals = [
        'income' => 0,
        'expense' => 0,
        'balance' => 0
    ];
    
    // Get total income
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE type = 'income' AND user_id = :user_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $totals['income'] = $result['total'] ?: 0;
    
    // Get total expense
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE type = 'expense' AND user_id = :user_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $totals['expense'] = $result['total'] ?: 0;
    
    // Calculate balance
    $totals['balance'] = $totals['income'] - $totals['expense'];
    
    return $totals;
}

// Function to get transactions by category for a user
function getTransactionsByCategory($pdo, $user_id, $period = 'month') {
    $dateCondition = match($period) {
        'year' => 'AND date >= DATE_SUB(CURRENT_DATE, INTERVAL 1 YEAR)',
        'all' => '',
        default => 'AND date >= DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH)'
    };

    $sql = "
        SELECT 
            category,
            SUM(amount) as total,
            COUNT(*) as count
        FROM transactions 
        WHERE user_id = :user_id 
        AND type = 'expense'
        $dateCondition
        GROUP BY category
        ORDER BY total DESC
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format category labels
        foreach ($results as &$row) {
            $row['category'] = getCategoryLabel($row['category']);
            $row['total'] = floatval($row['total']);
        }
        
        return $results;
    } catch (PDOException $e) {
        error_log('Error getting category data: ' . $e->getMessage());
        return [];
    }
}

// Function to display flash message
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function displayFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        
        echo "<div class='alert alert-{$type} mt-3'>{$message}</div>";
        
        // Clear the flash message
        unset($_SESSION['flash']);
    }
}

// Function to get category label
function getCategoryLabel($category) {
    $categories = [
        'food' => 'Food & Dining',
        'transportation' => 'Transportation',
        'entertainment' => 'Entertainment',
        'utilities' => 'Utilities',
        'housing' => 'Housing',
        'healthcare' => 'Healthcare',
        'education' => 'Education',
        'personal' => 'Personal',
        'shopping' => 'Shopping',
        'income' => 'Income',
        'other' => 'Other',
    ];
    
    return $categories[$category] ?? $category;
}

/**
 * Get user settings from database
 */
function getUserSettings($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$settings) {
            // Return default settings if none exist
            return [
                'currency' => 'USD',
                'theme' => 'light',
                'email_notifications' => 0
            ];
        }
        
        return $settings;
    } catch (PDOException $e) {
        return [
            'currency' => 'USD',
            'theme' => 'light',
            'email_notifications' => 0
        ];
    }
}

/**
 * Format amount according to user's currency preference
 */
function formatCurrency($amount, $userCurrency = null) {
    if ($userCurrency === null && isset($_SESSION['user_settings']['currency'])) {
        $userCurrency = $_SESSION['user_settings']['currency'];
    }

    $currencyFormats = [
        'USD' => ['symbol' => '₹', 'position' => 'before', 'decimals' => 2],
        'EUR' => ['symbol' => '€', 'position' => 'after', 'decimals' => 2],
        'GBP' => ['symbol' => '£', 'position' => 'before', 'decimals' => 2]
    ];

    $format = $currencyFormats[$userCurrency] ?? $currencyFormats['USD'];
    $formattedAmount = number_format(abs($amount), $format['decimals']);
    
    if ($format['position'] === 'before') {
        $result = $format['symbol'] . $formattedAmount;
    } else {
        $result = $formattedAmount . $format['symbol'];
    }

    return $amount < 0 ? '-' . $result : $result;
}

/**
 * Initialize user settings in session
 */
function initializeUserSettings($pdo, $user_id) {
    if (!isset($_SESSION['user_settings'])) {
        $_SESSION['user_settings'] = getUserSettings($pdo, $user_id);
    }
}

/**
 * Get monthly transactions data for the bar chart
 */
function getMonthlyData($pdo, $user_id, $months = 6) {
    $sql = "
        SELECT 
            DATE_FORMAT(date, '%Y-%m') as month,
            type,
            SUM(amount) as total
        FROM transactions 
        WHERE user_id = :user_id 
        AND date >= DATE_SUB(CURRENT_DATE, INTERVAL :months MONTH)
        GROUP BY DATE_FORMAT(date, '%Y-%m'), type
        ORDER BY month DESC
    ";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $user_id,
            'months' => $months
        ]);

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $monthlyData = [];

        // Initialize the last 6 months with zero values
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthlyData[$month] = [
                'month' => date('M', strtotime($month)),
                'income' => 0,
                'expense' => 0
            ];
        }

        // Fill in actual values
        foreach ($results as $row) {
            $monthlyData[$row['month']][$row['type']] = floatval($row['total']);
        }

        return array_values($monthlyData);
    } catch (PDOException $e) {
        error_log('Error getting monthly data: ' . $e->getMessage());
        return [];
    }
}

function getHighestSpendingCategory($pdo, $user_id, $period = 'month') {
    $dateCondition = match($period) {
        'year' => 'AND date >= DATE_SUB(CURRENT_DATE, INTERVAL 1 YEAR)',
        'all' => '',
        default => 'AND date >= DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH)'
    };

    $sql = "SELECT category, SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND type = 'expense' $dateCondition GROUP BY category ORDER BY total DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? [
        'category' => getCategoryLabel($row['category']),
        'total' => floatval($row['total'])
    ] : null;
}

function getMostExpensiveTransaction($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = :user_id ORDER BY amount DESC LIMIT 1");
    $stmt->execute(['user_id' => $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function getAverageDailySpending($pdo, $user_id, $days = 30) {
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = :user_id AND type = 'expense' AND date >= DATE_SUB(CURRENT_DATE, INTERVAL :days DAY)");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':days', $days, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total = $row['total'] ?: 0;
    return $days > 0 ? round($total / $days, 2) : 0;
}

function getSavingsRate($income, $expense) {
    if ($income <= 0) {
        return 0;
    }

    return round(max(0, ($income - $expense) / $income * 100), 0);
}

function calculateFinancialScore($income, $expense) {
    if ($income <= 0) {
        return 0;
    }

    $ratio = ($income - $expense) / $income;
    $score = round(min(max($ratio * 100 + 50, 0), 100));
    return $score;
}

function getWeeklyTrendData($pdo, $user_id, $days = 7) {
    $sql = "SELECT DATE_FORMAT(date, '%Y-%m-%d') AS day, type, SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND date >= DATE_SUB(CURRENT_DATE, INTERVAL :days DAY) GROUP BY day, type ORDER BY day ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':days', $days, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $trend = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $trend[$date] = ['day' => date('D', strtotime($date)), 'income' => 0, 'expense' => 0];
    }

    foreach ($results as $row) {
        if (isset($trend[$row['day']])) {
            $trend[$row['day']][ $row['type'] ] = floatval($row['total']);
        }
    }

    return array_values($trend);
}
