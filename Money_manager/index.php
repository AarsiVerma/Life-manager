<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// Verify user exists in the database
try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->rowCount() === 0) {
        session_destroy();
        header("Location: ../auth/login.php");
        exit;
    }
} catch (PDOException $e) {
    // DB error fallback
}

// Get all transactions
$transactions = getAllTransactions($pdo,$user_id);

// Calculate totals
$totals = calculateTotals($pdo,$user_id);
$budgetRemaining = max(0, $totals['income'] - $totals['expense']);

// Get transactions by category for analytics
$categoriesData = getTransactionsByCategory($pdo,$user_id);

// Get monthly data for the income vs expense chart
$monthlyData = getMonthlyData($pdo,$user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Personal Money Manager - Track your income and expenses">
    <meta name="theme-color" content="#ffffff">
    <title>Money Manager</title>
    
    <!-- Preload fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Bootstrap Bundle with Popper -->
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
<body class="bg-slate-950 text-white min-h-screen transition-colors duration-200" style="font-family: 'Inter', sans-serif;">
    <?php include('../todo/header.php'); ?>

    <div class="container mx-auto px-4 py-8 pt-24">
        <?php displayFlashMessage(); ?>

        <!-- Summary and KPI Section -->
        <section class="grid gap-6 xl:grid-cols-[1.8fr_1fr] mb-6">
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-8 shadow-2xl shadow-slate-950/20 backdrop-blur-xl">
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
                    <div>
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-400">Current snapshot</p>
                        <h1 class="text-3xl sm:text-4xl font-semibold text-white mt-3">Total Balance</h1>
                        <p class="mt-3 text-slate-400 max-w-2xl">This is the most important number in your finance overview.</p>
                    </div>
                    
                    <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 text-center">
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-400">Total Balance</p>
                        <p class="mt-4 text-4xl font-semibold text-white"><?php echo formatCurrency($totals['balance']); ?></p>
                    </div>
                    <a href="analytics.php" class="inline-flex items-center gap-2 rounded-2xl border border-slate-700 bg-slate-900/70 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800 transition">Analytics</a>
                </div>
            </div>

            <div class="grid gap-6">
                <div class="summary-card income p-6">
                    <h4>Monthly Income</h4>
                    <h2><?php echo formatCurrency($totals['income']); ?></h2>
                </div>
                <div class="summary-card expense p-6">
                    <h4>Monthly Expenses</h4>
                    <h2><?php echo formatCurrency($totals['expense']); ?></h2>
                </div>
                <div class="summary-card balance p-6">
                    <h4>Budget Remaining</h4>
                    <h2><?php echo formatCurrency($budgetRemaining); ?></h2>
                </div>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-[2fr_1fr]">
            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-xl font-semibold text-white">Income vs Expenses</h2>
                        <p class="text-sm text-slate-400">Last 6 months</p>
                    </div>
                    <a href="analytics.php" class="text-sm text-slate-200 border border-slate-700 rounded-2xl px-4 py-2 hover:bg-slate-900 transition">View analytics</a>
                </div>
                <div class="h-[360px]">
                    <canvas id="incomeExpenseChart"></canvas>
                </div>
            </div>

            <div class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-white">Add Transaction</h2>
                        <p class="text-sm text-slate-400">Record income or expense quickly.</p>
                    </div>
                    <div class="rounded-full bg-slate-900/70 p-3 text-slate-300">
                        <i class="fas fa-plus"></i>
                    </div>
                </div>
                <form id="transactionForm" action="transactions/add.php" method="post" class="space-y-4">
                    <div>
                        <label class="form-label">Transaction Type</label>
                        <select name="type" class="form-select">
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Amount</label>
                        <input type="number" id="amount" name="amount" step="0.01" required class="form-control" placeholder="0.00">
                        <div class="text-sm text-red-500 mt-1" id="amountError"></div>
                    </div>
                    <div>
                        <label class="form-label">Description</label>
                        <input type="text" id="description" name="description" required class="form-control" placeholder="Enter description">
                        <div class="text-sm text-red-500 mt-1" id="descriptionError"></div>
                    </div>
                    <div>
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="food">Food & Dining</option>
                            <option value="transportation">Transportation</option>
                            <option value="entertainment">Entertainment</option>
                            <option value="utilities">Utilities</option>
                            <option value="housing">Housing</option>
                            <option value="healthcare">Healthcare</option>
                            <option value="education">Education</option>
                            <option value="personal">Personal</option>
                            <option value="shopping">Shopping</option>
                            <option value="income">Income</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Date</label>
                        <input type="date" name="date" required class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <button type="submit" class="btn-primary w-full">Add Transaction</button>
                </form>
            </div>
        </section>

        <section class="rounded-[28px] bg-white/5 border border-slate-800 p-6 shadow-2xl shadow-slate-950/20">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
                <div>
                    <h2 class="text-xl font-semibold text-white">Recent Transactions</h2>
                    <p class="text-sm text-slate-400">Latest activity in one clean feed.</p>
                </div>
                <a href="analytics.php" class="text-sm text-slate-200 border border-slate-700 rounded-2xl px-4 py-2 hover:bg-slate-900 transition">See analytics</a>
            </div>

            <?php if (empty($transactions)): ?>
                <div class="text-center py-12">
                    <div class="bg-slate-900 rounded-full p-4 inline-block mb-4">
                        <i class="fas fa-receipt text-slate-500 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-white mb-1">No transactions yet</h3>
                    <p class="text-slate-400">Add your first transaction to start tracking your cash flow.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach (array_slice($transactions, 0, 6) as $transaction): ?>
                        <div class="rounded-[28px] bg-slate-950/80 border border-slate-800 p-5 transition hover:border-slate-700 hover:bg-slate-900">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div>
                                    <p class="text-sm text-slate-400"><?php echo getCategoryLabel($transaction['category']); ?></p>
                                    <h3 class="text-lg font-semibold text-white mt-2"><?php echo htmlspecialchars($transaction['description']); ?></h3>
                                    <p class="text-sm text-slate-500 mt-1"><?php echo date('M d, Y', strtotime($transaction['date'])); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xl font-semibold <?php echo $transaction['type'] === 'income' ? 'text-emerald-400' : 'text-rose-400'; ?>">
                                        <?php echo $transaction['type'] === 'income' ? '+' : '-'; ?><?php echo formatCurrency($transaction['amount']); ?>
                                    </p>
                                    <div class="mt-3 flex items-center justify-end gap-2">
                                        <button class="rounded-2xl p-2 text-slate-300 hover:bg-slate-800 transition" onclick="openEditModal('<?php echo $transaction['id']; ?>', '<?php echo $transaction['type']; ?>', '<?php echo $transaction['amount']; ?>', '<?php echo htmlspecialchars($transaction['description']); ?>', '<?php echo $transaction['category']; ?>', '<?php echo $transaction['date']; ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="rounded-2xl p-2 text-slate-300 hover:bg-slate-800 transition" onclick="deleteTransaction('<?php echo $transaction['id']; ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Settings Modal -->
    <div class="modal fade" id="settingsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-white dark:bg-gray-800 border-0 rounded-xl shadow-lg">
                <div class="modal-header border-b border-gray-100 dark:border-gray-700">
                    <h5 class="modal-title text-gray-900 dark:text-white font-semibold">Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="settingsForm" action="handlers/settings_handler.php" method="post">
                    <div class="modal-body">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Currency
                                </label>
                                <select name="currency" class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white">
                                    <option value="USD" <?= ($_SESSION['user_settings']['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD (₹)</option>
                                    <option value="EUR" <?= ($_SESSION['user_settings']['currency'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                                    <option value="GBP" <?= ($_SESSION['user_settings']['currency'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP (£)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Theme
                                </label>
                                <select name="theme" class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white">
                                    <option value="light" <?= ($_SESSION['user_settings']['theme'] ?? '') === 'light' ? 'selected' : '' ?>>Light</option>
                                    <option value="dark" <?= ($_SESSION['user_settings']['theme'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark</option>
                                    <option value="system" <?= ($_SESSION['user_settings']['theme'] ?? '') === 'system' ? 'selected' : '' ?>>System</option>
                                </select>
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-medium text-gray-900 dark:text-white">
                                    Email Notifications
                                </label>
                                <div class="relative inline-block w-10 mr-2 align-middle select-none transition duration-200 ease-in">
                                    <input type="checkbox" name="email_notifications" id="emailNotifications" 
                                           class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer"
                                           <?= ($_SESSION['user_settings']['email_notifications'] ?? 0) ? 'checked' : '' ?>/>
                                    <label for="emailNotifications" class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-t border-gray-100 dark:border-gray-700">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Transaction Modal -->
    <div class="modal fade" id="editTransactionModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-white dark:bg-gray-800 border-0 rounded-xl shadow-lg">
                <div class="modal-header border-b border-gray-100 dark:border-gray-700">
                    <h5 class="modal-title text-gray-900 dark:text-white font-semibold">Edit Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editTransactionForm" action="transactions/edit.php" method="post">
                    <input type="hidden" name="id" id="editTransactionId">
                    <div class="modal-body">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Transaction Type
                                </label>
                                <select name="type" id="editTransactionType" class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 transition-colors">
                                    <option value="income">💰 Income</option>
                                    <option value="expense">💸 Expense</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Amount
                                </label>
                                <div class="relative rounded-lg shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-900 dark:text-white sm:text-sm" id="editCurrencySymbol">
                                            <?php echo $_SESSION['user_settings']['currency'] === 'EUR' ? '€' : ($_SESSION['user_settings']['currency'] === 'GBP' ? '£' : '₹'); ?>
                                        </span>
                                    </div>
                                    <input type="number" name="amount" id="editTransactionAmount" step="0.01" required
                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white pl-7 focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                           placeholder="0.00">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Description
                                </label>
                                <input type="text" name="description" id="editTransactionDescription" required
                                       class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                       placeholder="Enter description">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Category
                                </label>
                                <select name="category" id="editTransactionCategory" class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 transition-colors">
                                    <option value="food">🍽️ Food & Dining</option>
                                    <option value="transportation">🚗 Transportation</option>
                                    <option value="entertainment">🎮 Entertainment</option>
                                    <option value="utilities">🔧 Utilities</option>
                                    <option value="housing">🏠 Housing</option>
                                    <option value="healthcare">⚕️ Healthcare</option>
                                    <option value="education">📚 Education</option>
                                    <option value="personal">👤 Personal</option>
                                    <option value="shopping">🛍️ Shopping</option>
                                    <option value="income">💰 Income</option>
                                    <option value="other">📌 Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-900 dark:text-white mb-1">
                                    Date
                                </label>
                                <input type="date" name="date" id="editTransactionDate" required
                                       class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 transition-colors">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-t border-gray-100 dark:border-gray-700">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Initialize Charts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#9CA3AF' : '#4B5563';
            const gridColor = isDark ? 'rgba(75, 85, 99, 0.2)' : 'rgba(229, 231, 235, 0.6)';
            const currency = <?= json_encode($_SESSION['user_settings']['currency'] ?? 'USD'); ?>;

            Chart.defaults.color = textColor;
            Chart.defaults.borderColor = gridColor;

            const monthlyData = <?= !empty($monthlyData) ? json_encode($monthlyData) : '[]' ?>;
            let incomeExpenseChart = null;

            if (monthlyData.length > 0) {
                const ctx = document.getElementById('incomeExpenseChart').getContext('2d');
                incomeExpenseChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: monthlyData.map(item => item.month),
                        datasets: [
                            {
                                label: 'Income',
                                data: monthlyData.map(item => item.income),
                                backgroundColor: isDark ? 'rgba(16, 185, 129, 0.5)' : 'rgba(16, 185, 129, 0.8)',
                                borderColor: isDark ? 'rgba(16, 185, 129, 0.8)' : 'rgba(16, 185, 129, 1)',
                                borderWidth: 2
                            },
                            {
                                label: 'Expenses',
                                data: monthlyData.map(item => item.expense),
                                backgroundColor: isDark ? 'rgba(239, 68, 68, 0.5)' : 'rgba(239, 68, 68, 0.8)',
                                borderColor: isDark ? 'rgba(239, 68, 68, 0.8)' : 'rgba(239, 68, 68, 1)',
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: gridColor
                                },
                                ticks: {
                                    color: textColor,
                                    callback: function(value) {
                                        return formatCurrency(value, currency);
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: textColor
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    color: textColor
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + formatCurrency(context.raw, currency);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.attributeName === 'class') {
                        const isDarkMode = document.documentElement.classList.contains('dark');
                        updateChartsTheme(isDarkMode, incomeExpenseChart);
                    }
                });
            });

            observer.observe(document.documentElement, {
                attributes: true
            });
        });

        function formatCurrency(value, currency) {
            const symbol = currency === 'EUR' ? '€' : currency === 'GBP' ? '£' : '₹';
            return symbol + parseFloat(value).toFixed(2);
        }

        function updateChartsTheme(isDark, incomeExpenseChart) {
            if (!incomeExpenseChart) return;

            const textColor = isDark ? '#9CA3AF' : '#4B5563';
            const gridColor = isDark ? 'rgba(75, 85, 99, 0.2)' : 'rgba(229, 231, 235, 0.6)';

            incomeExpenseChart.options.scales.y.grid.color = gridColor;
            incomeExpenseChart.options.scales.y.ticks.color = textColor;
            incomeExpenseChart.options.scales.x.ticks.color = textColor;
            incomeExpenseChart.options.plugins.legend.labels.color = textColor;
            incomeExpenseChart.data.datasets[0].backgroundColor = isDark ? 'rgba(16, 185, 129, 0.5)' : 'rgba(16, 185, 129, 0.8)';
            incomeExpenseChart.data.datasets[0].borderColor = isDark ? 'rgba(16, 185, 129, 0.8)' : 'rgba(16, 185, 129, 1)';
            incomeExpenseChart.data.datasets[1].backgroundColor = isDark ? 'rgba(239, 68, 68, 0.5)' : 'rgba(239, 68, 68, 0.8)';
            incomeExpenseChart.data.datasets[1].borderColor = isDark ? 'rgba(239, 68, 68, 0.8)' : 'rgba(239, 68, 68, 1)';
            incomeExpenseChart.update();
        }
    </script>

    <script>
        // Settings form handling
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Add email notifications value
            formData.set('email_notifications', document.getElementById('emailNotifications').checked ? '1' : '0');

            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
            submitBtn.disabled = true;

            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Apply theme changes
                    const theme = formData.get('theme');
                    if (theme === 'system') {
                        const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
                        document.documentElement.classList.toggle('dark', prefersDark);
                        localStorage.setItem('theme', 'system');
                    } else {
                        document.documentElement.classList.toggle('dark', theme === 'dark');
                        localStorage.setItem('theme', theme);
                    }
                    
                    // Show success message
                    showNotification('Settings saved successfully', 'success');
                    
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('settingsModal')).hide();
                    
                    // Reload page to apply currency changes
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification(data.message || 'Error saving settings', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving settings', 'error');
            })
            .finally(() => {
                // Reset button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Theme change preview handler
        document.querySelector('select[name="theme"]').addEventListener('change', function(e) {
            const theme = e.target.value;
            if (theme === 'system') {
                const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
                document.documentElement.classList.toggle('dark', prefersDark);
            } else {
                document.documentElement.classList.toggle('dark', theme === 'dark');
            }
        });

        // System theme change detector
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            const themeSelect = document.querySelector('select[name="theme"]');
            if (themeSelect && themeSelect.value === 'system') {
                document.documentElement.classList.toggle('dark', e.matches);
            }
        });

        // Notification helper function
        function showNotification(message, type = 'success') {
            // Remove any existing notifications first
            const existingNotifications = document.querySelectorAll('.alert');
            existingNotifications.forEach(notification => notification.remove());

            // Create new notification
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                border-radius: 8px;
                padding: 1rem;
                background-color: ${type === 'success' ? '#10B981' : '#EF4444'};
                color: white;
            `;
            
            alertDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} me-2"></i>
                    <div>${message}</div>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Auto dismiss after 3 seconds
            setTimeout(() => {
                alertDiv.classList.remove('show');
                setTimeout(() => alertDiv.remove(), 150);
            }, 3000);
        }

        // Update currency symbol when settings change
        document.addEventListener('DOMContentLoaded', function() {
            const settingsForm = document.getElementById('settingsForm');
            if (settingsForm) {
                settingsForm.addEventListener('submit', function(e) {
                    const currencySelect = this.querySelector('select[name="currency"]');
                    if (currencySelect) {
                        const currencySymbol = currencySelect.value === 'EUR' ? '€' : (currencySelect.value === 'GBP' ? '£' : '₹');
                        document.getElementById('currencySymbol').textContent = currencySymbol;
                    }
                });
            }
        });
    </script>

    <script>
        // Function to open edit modal
        function openEditModal(id, type, amount, description, category, date) {
            document.getElementById('editTransactionId').value = id;
            document.getElementById('editTransactionType').value = type;
            document.getElementById('editTransactionAmount').value = amount;
            document.getElementById('editTransactionDescription').value = description;
            document.getElementById('editTransactionCategory').value = category;
            document.getElementById('editTransactionDate').value = date;
            
            const modal = new bootstrap.Modal(document.getElementById('editTransactionModal'));
            modal.show();
        }

        // Handle edit form submission
        document.getElementById('editTransactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
            submitBtn.disabled = true;

            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showNotification('Transaction updated successfully', 'success');
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('editTransactionModal')).hide();
                    // Reload page after a short delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification(data.message || 'Error updating transaction', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating transaction: ' + error.message, 'error');
            })
            .finally(() => {
                // Reset button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    </script>

    <script>
        // Function to delete transaction with confirmation
        function deleteTransaction(id) {
            // Create and show confirmation dialog
            const confirmDialog = document.createElement('div');
            confirmDialog.className = 'modal fade';
            confirmDialog.innerHTML = `
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content bg-white dark:bg-gray-800 border-0 rounded-xl shadow-lg">
                        <div class="modal-header border-b border-gray-100 dark:border-gray-700">
                            <h5 class="modal-title text-gray-900 dark:text-white font-semibold">Confirm Delete</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-gray-600 dark:text-gray-300">Are you sure you want to delete this transaction? This action cannot be undone.</p>
                        </div>
                        <div class="modal-footer border-t border-gray-100 dark:border-gray-700">
                            <button type="button" class="px-4 py-2 text-sm font-medium text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="button" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors" onclick="confirmDelete('${id}')">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(confirmDialog);
            const modal = new bootstrap.Modal(confirmDialog);
            modal.show();
            
            // Remove modal from DOM after it's hidden
            confirmDialog.addEventListener('hidden.bs.modal', function () {
                confirmDialog.remove();
            });
        }

        // Function to handle the actual deletion after confirmation
        function confirmDelete(id) {
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('transactions/delete.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Hide the confirmation modal
                    const modal = bootstrap.Modal.getInstance(document.querySelector('.modal'));
                    if (modal) {
                        modal.hide();
                    }

                    showNotification('Transaction deleted successfully', 'success');
                    // Find and remove the transaction div
                    const transactionDiv = document.querySelector(`.bg-gray-50[data-id="${id}"]`);
                    if (transactionDiv) {
                        transactionDiv.remove();
                    }
                    // Reload the page after a short delay to update totals
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification(data.message || 'Error deleting transaction', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error deleting transaction: ' + error.message, 'danger');
            });
        }
    </script>
    <script src="assets/js/scripts.js"></script>

    <style>
        /* Custom Toggle Switch */
        .toggle-checkbox:checked {
            right: 0;
            border-color: #4F46E5;
        }
        .toggle-checkbox:checked + .toggle-label {
            background-color: #4F46E5;
        }
        .toggle-label {
            transition: background-color 0.2s ease-in;
        }

        /* Animations */
        @keyframes fade-in-down {
            0% {
                opacity: 0;
                transform: translateY(-10px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fade-out {
            0% {
                opacity: 1;
                transform: translateY(0);
            }
            100% {
                opacity: 0;
                transform: translateY(-10px);
            }
        }
        .animate-fade-in-down {
            animation: fade-in-down 0.3s ease-out;
        }
        .animate-fade-out {
            animation: fade-out 0.3s ease-out;
        }

        /* Form Styles */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] {
            -moz-appearance: textfield;
        }
        
        /* Smooth transitions */
        .transition-all {
            transition-property: all;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 150ms;
        }
        
        /* Input focus styles */
        .focus\:border-indigo-500:focus {
            border-color: #6366F1 !important;
        }
        .focus\:ring-indigo-500:focus {
            --tw-ring-color: #6366F1 !important;
            --tw-ring-offset-shadow: var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) var(--tw-ring-offset-color) !important;
            --tw-ring-shadow: var(--tw-ring-inset) 0 0 0 calc(3px + var(--tw-ring-offset-width)) var(--tw-ring-color) !important;
            box-shadow: var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow, 0 0 #0000) !important;
        }
    </style>
</body>
</html>