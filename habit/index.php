<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/HabitManager.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Verify user exists
try {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        session_destroy();
        header("Location: ../auth/login.php");
        exit;
    }
} catch (PDOException $e) {
    die("Database error");
}

$manager = new HabitManager($pdo, $user_id);
$stats = $manager->getDashboardStats();
$habits = $manager->getAllHabits(true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Tracker - Life Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
    <div class="container-fluid">
        <!-- Navigation -->
        <?php include('../todo/header.php'); ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header Section -->
            <section class="header-section">
                <div class="header-content">
                    <div>
                        <p ></p>
                        <h1 class="text-3xl sm:text-4xl font-semibold text-white mt-3">Your Habit Tracker</h1>
                        <p class="header-description">Build better habits, one day at a time.</p>
                    </div>
                    <div class="header-date">
                        <p class="date-label">Today</p>
                        <p class="date-display"><?php echo date('M d'); ?></p>
                        <p class="day-display"><?php echo date('l'); ?></p>
                    </div>
                </div>
            </section>

            <!-- Statistics Cards -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-blue">
                            <i class="bi bi-list-check"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Habits</p>
                            <p class="stat-value" id="statTotalHabits"><?php echo $stats['total_habits']; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Completed Today</p>
                            <p class="stat-value" id="statCompletedToday"><?php echo $stats['completed_today']; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-orange">
                            <i class="bi bi-fire"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Longest Streak</p>
                            <p class="stat-value" id="statLongestStreak"><?php echo $stats['longest_streak']; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-purple">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Completion Rate</p>
                            <p class="stat-value" id="statCompletionRate"><?php echo $stats['completion_rate']; ?>%</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Action Section -->
            <section class="action-section">
                <div class="action-toolbar">
                    <button class="btn btn-primary btn-large" id="addHabitBtn">
                        <i class="bi bi-plus-lg"></i>
                        <span>Add New Habit</span>
                    </button>
                    <a href="analytics.php" class="btn btn-secondary btn-large btn-analytics">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span>View Analytics</span>
                    </a>
                </div>
            </section>

            <!-- Add Habit Section -->
            <section class="create-habit-section">
                <div class="create-habit-card" id="createHabitCard">
                    <div class="create-habit-header">
                        <div>
                            <p class="create-habit-label">Quick add</p>
                            <h2 class="create-habit-title">Create Habit</h2>
                        </div>
                    </div>
                    <form id="newHabitForm" class="new-habit-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="newHabitName">Habit Name *</label>
                                <input type="text" id="newHabitName" name="habit_name" placeholder="e.g., Morning Exercise" required>
                                <div class="input-error" id="newHabitNameError"></div>
                            </div>
                            <div class="form-group">
                                <label for="newHabitCategory">Category</label>
                                <select id="newHabitCategory" name="category">
                                    <option value="General">General</option>
                                    <option value="Health">Health</option>
                                    <option value="Fitness">Fitness</option>
                                    <option value="Learning">Learning</option>
                                    <option value="Productivity">Productivity</option>
                                    <option value="Mindfulness">Mindfulness</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="newHabitFrequency">Target Frequency</label>
                                <select id="newHabitFrequency" name="frequency">
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="newHabitDescription">Description</label>
                                <textarea id="newHabitDescription" name="description" placeholder="Optional description"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Create Habit</button>
                    </form>
                </div>
            </section>

            <!-- Insights Section -->
            <section class="insights-section">
                <div class="insights-grid">
                    <div class="insight-card">
                        <div class="insight-card-header">
                            <div>
                                <p class="insight-label">Completion trend</p>
                                <h3 class="insight-title">Last 14 days</h3>
                            </div>
                            <span class="insight-badge">Live</span>
                        </div>
                        <div class="insight-card-body">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>

                    <div class="insight-card spotlight-card">
                        <div class="insight-card-header">
                            <div>
                                <p class="insight-label">Habit analytics</p>
                                <h3 class="insight-title">Your progress</h3>
                            </div>
                        </div>
                        <ul class="highlight-list">
                            <li>
                                <span>Top streak</span>
                                <strong id="topStreakValue"><?php echo $stats['longest_streak']; ?> days</strong>
                            </li>
                            <li>
                                <span>Completed today</span>
                                <strong id="completedTodayValue"><?php echo $stats['completed_today']; ?></strong>
                            </li>
                            <li>
                                <span>Average completion</span>
                                <strong id="averageCompletionValue"><?php echo $stats['completion_rate']; ?>%</strong>
                            </li>
                            <li>
                                <span>Monthly completion</span>
                                <strong id="monthlyCompletionValue"><?php echo $stats['completion_rate']; ?>%</strong>
                            </li>
                            <li>
                                <span>Best completion day</span>
                                <strong id="bestCompletionDayValue">—</strong>
                            </li>
                        </ul>
                    </div>
                    <div class="insight-card calendar-card">
                        <div class="insight-card-header">
                            <div>
                                <p class="insight-label">Habit calendar</p>
                                <h3 class="insight-title">Monthly progress</h3>
                            </div>
                        </div>
                        <div class="insight-card-body calendar-card-body">
                            <div class="calendar-controls">
                                <button class="btn btn-secondary btn-small" id="prevMonth">Previous</button>
                                <button class="btn btn-secondary btn-small" id="todayBtn">Today</button>
                                <button class="btn btn-secondary btn-small" id="nextMonth">Next</button>
                            </div>
                            <div id="calendarGrid" class="calendar-grid"></div>
                            <div id="calendarDetail" class="calendar-detail-card">
                                <h4 id="detailsDateTitle">Date Details</h4>
                                <p class="calendar-detail-summary">Daily Completion Rate: <strong id="dailyRateValue">0%</strong></p>
                                <div class="calendar-detail-lists">
                                    <div>
                                        <h5>Completed Habits</h5>
                                        <ul id="completedList" class="calendar-detail-list"></ul>
                                    </div>
                                    <div>
                                        <h5>Missed Habits</h5>
                                        <ul id="missedList" class="calendar-detail-list"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Habits Section -->
            <section class="habits-section">
                <h2 class="section-title">Your Habits</h2>
                
                <div id="habitsList" class="habits-grid">
                    <!-- Habits will be loaded dynamically -->
                </div>

                <!-- Empty State -->
                <div id="emptyState" class="empty-state" style="display: none;">
                    <div class="empty-state-icon">
                        <i class="bi bi-inbox"></i>
                    </div>
                    <h3>No habits created yet.</h3>
                    <p>Start building better habits today by creating your first habit.</p>
                    <button class="btn btn-primary" id="emptyStateBtn">Create First Habit</button>
                </div>
            </section>
        </main>
    </div>

    <!-- Edit Habit Modal -->
    <div id="habitModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Habit</h2>
                <button class="modal-close" id="closeModalBtn">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <form id="habitForm">
                <input type="hidden" id="habitId" value="">
                
                <div class="form-group">
                    <label for="habitName">Habit Name *</label>
                    <input type="text" id="habitName" name="habit_name" required placeholder="e.g., Morning Exercise">
                </div>

                <div class="form-group">
                    <label for="habitDescription">Description</label>
                    <textarea id="habitDescription" name="description" placeholder="Why do you want to build this habit?"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="habitCategory">Category</label>
                        <select id="habitCategory" name="category">
                            <option value="General">General</option>
                            <option value="Health">Health</option>
                            <option value="Fitness">Fitness</option>
                            <option value="Learning">Learning</option>
                            <option value="Productivity">Productivity</option>
                            <option value="Mindfulness">Mindfulness</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="habitColor">Color</label>
                        <div class="color-picker">
                            <input type="color" id="habitColor" name="color" value="#3B82F6">
                            <div class="color-preview" id="colorPreview" style="background-color: #3B82F6;"></div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Habit</button>
                    <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal" style="display: none;">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2>Delete Habit</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this habit?</p>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" id="cancelDeleteBtn">Cancel</button>
                <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div id="notification" class="notification" style="display: none;"></div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/dashboard.js"></script>

</body>
</html>