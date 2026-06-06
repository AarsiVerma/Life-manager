<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->rowCount() === 0) {
        session_destroy();
        header("Location: ../auth/login.php");
        exit;
    }
} catch (PDOException $e) {
}

$totals = calculateTotals($pdo, $user_id);
$categoriesData = getTransactionsByCategory($pdo, $user_id, 'month');
$monthlyData = getMonthlyData($pdo, $user_id);
$weeklyTrend = getWeeklyTrendData($pdo, $user_id, 7);
$highestCategory = getHighestSpendingCategory($pdo, $user_id, 'month');
$mostExpensive = getMostExpensiveTransaction($pdo, $user_id);
$averageDailySpending = getAverageDailySpending($pdo, $user_id, 30);
$savingsRate = getSavingsRate($totals['income'], $totals['expense']);
$financialScore = calculateFinancialScore($totals['income'], $totals['expense']);
$budgetRemaining = max(0, $totals['income'] - $totals['expense']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Money Manager Analytics">
    <title>Money Manager Analytics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#4F46E5',
                        success: '#10B981',
                        warning: '#F59E0B',
                        danger: '#EF4444',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-950 text-white min-h-screen" style="font-family: 'Inter', sans-serif;">
    <?php include('../todo/header.php'); ?>

    <main class="max-w-7xl mx-auto px-6 py-8 pt-24 space-y-6">
        <section class="rounded-[28px] bg-white/5 border border-slate-800 p-8 shadow-2xl shadow-slate-950/20 backdrop-blur-xl">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div>
                    <p class="text-sm uppercase tracking-[0.24em] text-slate-400">Insights</p>
                    <h1 class="text-3xl sm:text-4xl font-semibold text-white mt-3">Your analytics dashboard</h1>
                    <p class="mt-3 text-slate-400 max-w-2xl">Keep the main dashboard focused while this page reveals deeper spending, category, and trend insights.</p>
                </div>
                <div class="rounded-[28px] bg-slate-900/90 border border-slate-800 p-6 min-w-[240px]">
                    <p class="text-sm uppercase tracking-[0.24em] text-slate-400">Financial Score</p>
                    <p class="mt-4 text-4xl font-semibold text-white"><?php echo $financialScore; ?></p>
                    <p class="mt-2 text-slate-400 text-sm">A simple health score based on income versus spending.</p>
                </div>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-4">
            <div class="summary-card bg-slate-900/90 border-slate-800 p-6">
                <h4>Financial Score</h4>
                <h2><?php echo $financialScore; ?>/100</h2>
                <p class="mt-3 text-slate-400">A simple stability score based on income versus spending.</p>
            </div>
            <div class="summary-card bg-slate-900/90 border-slate-800 p-6">
                <h4>Monthly Savings Rate</h4>
                <h2><?php echo $savingsRate; ?>%</h2>
                <p class="mt-3 text-slate-400">How much of your income remained after expenses.</p>
            </div>
            <div class="summary-card bg-slate-900/90 border-slate-800 p-6">
                <h4>Top Spending Category</h4>
                <h2><?php echo $highestCategory ? htmlspecialchars($highestCategory['category']) : 'No data'; ?></h2>
                <p class="mt-3 text-slate-400"><?php echo $highestCategory ? formatCurrency($highestCategory['total']) . ' spent' : 'Add expenses to populate this.'; ?></p>
            </div>
            <div class="summary-card bg-slate-900/90 border-slate-800 p-6">
                <h4>Avg Daily Spending</h4>
                <h2><?php echo formatCurrency($averageDailySpending); ?></h2>
                <p class="mt-3 text-slate-400">Based on the last 30 days.</p>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-xl font-semibold text-white">Expense Category Blend</h2>
                        <p class="text-sm text-slate-400">Where your money is going this month</p>
                    </div>
                </div>
                <?php if (empty($categoriesData)): ?>
                    <div class="text-center py-12 text-slate-400">
                        <i class="fas fa-chart-pie text-4xl mb-4"></i>
                        <p>No category data available yet.</p>
                    </div>
                <?php else: ?>
                    <div class="h-80">
                        <canvas id="categoryBreakdownChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>

            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-xl font-semibold text-white">Weekly Trend</h2>
                        <p class="text-sm text-slate-400">Income vs expenses over the past 7 days</p>
                    </div>
                </div>
                <?php if (empty($weeklyTrend)): ?>
                    <div class="text-center py-12 text-slate-400">
                        <i class="fas fa-chart-line text-4xl mb-4"></i>
                        <p>No weekly trend available yet.</p>
                    </div>
                <?php else: ?>
                    <div class="h-80">
                        <canvas id="weeklyTrendChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-3">
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <h3 class="text-lg font-semibold text-white">Most Expensive Transaction</h3>
                <?php if ($mostExpensive): ?>
                    <p class="mt-4 text-slate-400"><?php echo htmlspecialchars($mostExpensive['description']); ?></p>
                    <div class="mt-4 text-white text-3xl font-semibold"><?php echo formatCurrency($mostExpensive['amount']); ?></div>
                    <p class="mt-2 text-slate-400"><?php echo getCategoryLabel($mostExpensive['category']); ?> • <?php echo date('M d, Y', strtotime($mostExpensive['date'])); ?></p>
                <?php else: ?>
                    <p class="mt-4 text-slate-400">Create an expense to see your largest transaction.</p>
                <?php endif; ?>
            </div>
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <h3 class="text-lg font-semibold text-white">Monthly Income</h3>
                <p class="mt-4 text-3xl font-semibold text-white"><?php echo formatCurrency($totals['income']); ?></p>
                <p class="mt-2 text-slate-400">Total income this month.</p>
            </div>
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <h3 class="text-lg font-semibold text-white">Monthly Expenses</h3>
                <p class="mt-4 text-3xl font-semibold text-white"><?php echo formatCurrency($totals['expense']); ?></p>
                <p class="mt-2 text-slate-400">Total expenses this month.</p>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#9CA3AF' : '#4B5563';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.2)' : 'rgba(229, 231, 235, 0.6)';

            const categoryData = <?= json_encode($categoriesData); ?>;
            const weeklyTrend = <?= json_encode($weeklyTrend); ?>;

            if (categoryData.length > 0) {
                const ctx = document.getElementById('categoryBreakdownChart').getContext('2d');
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: categoryData.map(item => item.category),
                        datasets: [{
                            data: categoryData.map(item => item.total),
                            backgroundColor: ['#4F46E5', '#10B981', '#F59E0B', '#EC4899', '#06B6D4', '#F97316', '#8B5CF6', '#14B8A6'],
                            borderColor: isDark ? '#111827' : '#ffffff',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { color: textColor, usePointStyle: true, pointStyle: 'circle' } }
                        },
                        cutout: '70%'
                    }
                });
            }

            if (weeklyTrend.length > 0) {
                const ctx = document.getElementById('weeklyTrendChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: weeklyTrend.map(item => item.day),
                        datasets: [
                            { label: 'Income', data: weeklyTrend.map(item => item.income), borderColor: '#10B981', backgroundColor: 'rgba(16, 185, 129, 0.2)', tension: 0.4, fill: true, pointRadius: 4 },
                            { label: 'Expenses', data: weeklyTrend.map(item => item.expense), borderColor: '#EF4444', backgroundColor: 'rgba(239, 68, 68, 0.2)', tension: 0.4, fill: true, pointRadius: 4 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: function(value) { return '₹' + value; } } }
                        },
                        plugins: {
                            legend: { labels: { color: textColor } },
                            tooltip: { callbacks: { label: function(context) { return context.dataset.label + ': ₹' + context.raw; } } }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
