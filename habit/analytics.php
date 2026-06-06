<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/HabitManager.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        session_destroy();
        header("Location: auth/login.php");
        exit;
    }
} catch (PDOException $e) {
    die("Database error");
}

$manager = new HabitManager($pdo, $user_id);
$stats = $manager->getDashboardStats();
$trend = $manager->getCompletionTrend(30);
$habits = $manager->getAllHabits(true);

// Determine top habits by completion progress
$sortedHabits = $habits;
usort($sortedHabits, function ($a, $b) {
    $progressA = $a['total_logs'] > 0 ? $a['total_completed'] / $a['total_logs'] : 0;
    $progressB = $b['total_logs'] > 0 ? $b['total_completed'] / $b['total_logs'] : 0;
    return $progressB <=> $progressA;
});
$topHabits = array_slice($sortedHabits, 0, 3);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Analytics - Life Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
    <div class="container-fluid">
        <?php include('../todo/header.php'); ?>

        <main class="main-content">
            <section class="header-section">
                <div class="header-content">
                    <div>
                        <p class="header-subtitle">Analytics</p>
                        <h1 class="header-title">Habit performance insights</h1>
                        <p class="header-description">Track your streaks, completion trends, and top habits in one clean dashboard.</p>
                    </div>
                    <div class="header-date">
                        <p class="date-label">Today</p>
                        <p class="date-display"><?php echo date('M d'); ?></p>
                        <p class="day-display"><?php echo date('l'); ?></p>
                    </div>
                </div>
            </section>

            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-blue">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Completion Rate</p>
                            <p class="stat-value"><?php echo $stats['completion_rate']; ?>%</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <i class="bi bi-check2-square"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Completed Today</p>
                            <p class="stat-value"><?php echo $stats['completed_today']; ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-orange">
                            <i class="bi bi-award"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Longest Streak</p>
                            <p class="stat-value"><?php echo $stats['longest_streak']; ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-purple">
                            <i class="bi bi-stars"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Tracked Habits</p>
                            <p class="stat-value"><?php echo $stats['total_habits']; ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="insights-section">
                <div class="insights-grid">
                    <div class="insight-card">
                        <div class="insight-card-header">
                            <div>
                                <p class="insight-label">30 day trend</p>
                                <h3 class="insight-title">Completion history</h3>
                            </div>
                        </div>
                        <div class="insight-card-body">
                            <canvas id="analyticsTrendChart"></canvas>
                        </div>
                    </div>
                    <div class="insight-card spotlight-card">
                        <div class="insight-card-header">
                            <div>
                                <p class="insight-label">Top habits</p>
                                <h3 class="insight-title">Most consistent</h3>
                            </div>
                        </div>
                        <div class="highlight-list">
                            <?php foreach ($topHabits as $habit) : ?>
                                <div class="highlight-item">
                                    <div>
                                        <p class="highlight-item-title"><?php echo htmlspecialchars($habit['habit_name']); ?></p>
                                        <p class="highlight-item-meta"><?php echo htmlspecialchars($habit['category']); ?> • <?php echo round($habit['total_logs'] > 0 ? ($habit['total_completed'] / $habit['total_logs']) * 100 : 0); ?>% success</p>
                                    </div>
                                    <strong><?php echo $habit['current_streak']; ?>d</strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/analytics.js"></script>
</body>
</html>
