<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Life Manager - To-Do</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/todo.css">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
<?php include("header.php"); ?>

<div class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white min-h-screen pt-28">
    <div class="min-h-[calc(100vh-5.5rem)]">
        <!-- Main Content -->
        <main class="w-full overflow-y-auto bg-slate-50 dark:bg-slate-950">
            <div class="max-w-7xl mx-auto p-6 space-y-6">
                <section class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl p-8">
                    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 dark:text-white mt-2">Your Productivity Dashboard</h1>
                            <p class="mt-3 text-slate-600 dark:text-slate-300 max-w-2xl">Keep your day on track with priorities, due dates, and a clear focus on what matters most.</p>
                        </div>
                        <div class="rounded-3xl bg-slate-50 dark:bg-slate-800 p-5 shadow-sm border border-slate-200 dark:border-slate-800">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Today</p>
                            <p class="text-2xl font-semibold text-slate-900 dark:text-slate-100 mt-2"><?php echo date('l, F j, Y'); ?></p>
                            <p class="mt-3 text-slate-600 dark:text-slate-300">You have <span id="dueTodayCount" class="font-semibold text-slate-900 dark:text-white">0</span> tasks due today.</p>
                        </div>
                    </div>
                </section>

                <section class="grid gap-4 xl:grid-cols-4">
                    <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-5">
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-500 dark:text-slate-400">Total Tasks</p>
                        <p id="totalTasks" class="mt-4 text-3xl font-semibold text-slate-900 dark:text-white">0</p>
                    </div>
                    <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-5">
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-500 dark:text-slate-400">Completed Today</p>
                        <p id="completedToday" class="mt-4 text-3xl font-semibold text-slate-900 dark:text-white">0</p>
                    </div>
                    <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-5">
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-500 dark:text-slate-400">Overdue</p>
                        <p id="overdueTasks" class="mt-4 text-3xl font-semibold text-slate-900 dark:text-white">0</p>
                    </div>
                    <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-5">
                        <p class="text-sm uppercase tracking-[0.24em] text-slate-500 dark:text-slate-400">Productivity</p>
                        <p id="productivityScore" class="mt-4 text-3xl font-semibold text-slate-900 dark:text-white">0%</p>
                    </div>
                </section>

                <section class="grid gap-6 xl:grid-cols-[1.8fr_1fr]">
                    <div class="space-y-6">
                        <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Quick Actions</h2>
                                    <p class="mt-2 text-slate-500 dark:text-slate-400">Create tasks, reminders, or categories with one tap.</p>
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    <button id="quickAddTask" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-blue-600 text-white hover:bg-blue-700 transition">Add Task</button>
                                    <button id="quickAddReminder" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-100 text-slate-900 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 transition">Add Reminder</button>
                                    <button id="quickAddCategory" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-100 text-slate-900 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 transition">Add Category</button>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Find tasks fast</h2>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Search and filter your task list instantly.</p>
                                </div>
                                <span class="text-sm text-slate-500 dark:text-slate-400">Live results</span>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-3">
                                <input id="taskSearch" type="search" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500" placeholder="Search tasks..." />
                                <select id="filterPriority" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none">
                                    <option value="">All priorities</option>
                                    <option value="high">High priority</option>
                                    <option value="medium">Medium priority</option>
                                    <option value="low">Low priority</option>
                                </select>
                                <select id="filterStatus" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none">
                                    <option value="">All status</option>
                                    <option value="pending">Pending</option>
                                    <option value="completed">Completed</option>
                                    <option value="overdue">Overdue</option>
                                </select>
                                <select id="filterCategory" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none">
                                    <option value="">All categories</option>
                                </select>
                                <select id="filterDueDate" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none">
                                    <option value="">All dates</option>
                                    <option value="today">Due today</option>
                                    <option value="this-week">This week</option>
                                    <option value="overdue">Overdue</option>
                                    <option value="upcoming">Upcoming</option>
                                </select>
                            </div>
                        </div>

                        <section id="selectedDateSection" class="todo-card rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6 hidden">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Tasks for <span id="selectedDateLabel"></span></h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Click any date to filter tasks scheduled for that day.</p>
                                </div>
                                <button id="clearDateFilter" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">Clear</button>
                            </div>
                            <div id="selectedDateTasks" class="mt-6 space-y-4"></div>
                        </section>

                        <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Create a Task</h2>
                                    <p class="mt-2 text-slate-500 dark:text-slate-400">Add a task with priority, due date, and category in one flow.</p>
                                </div>
                            </div>
                            <div class="mt-6 grid gap-4 lg:grid-cols-4">
                                <input id="newTaskTitle" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500" placeholder="Task title" />
                                <select id="newTaskPriority" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none">
                                    <option value="high">High Priority</option>
                                    <option value="medium" selected>Medium Priority</option>
                                    <option value="low">Low Priority</option>
                                </select>
                                <input id="newTaskDue" type="date" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none" />
                                <input id="newTaskCategory" class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-3 text-slate-900 dark:text-white outline-none" placeholder="Category" />
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-4 flex-wrap">
                                <button id="createTaskButton" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-blue-600 text-white hover:bg-blue-700 transition"><i class="fas fa-plus"></i> Create Task</button>
                                <p class="text-sm text-slate-500 dark:text-slate-400">Tip: set a due date to keep the task visible in your calendar.</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <section class="todo-card rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Today's Tasks</h3>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tasks due today and designed for focus.</p>
                                    </div>
                                    <button type="button" class="toggle-section text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition" data-panel="todayTasks">Collapse</button>
                                </div>
                                <div id="todayTasks" class="mt-6 space-y-4"></div>
                            </section>

                            <section class="todo-card rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Upcoming Tasks</h3>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Planned work later this week and beyond.</p>
                                    </div>
                                    <button type="button" class="toggle-section text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition" data-panel="upcomingTasks">Collapse</button>
                                </div>
                                <div id="upcomingTasks" class="mt-6 space-y-4"></div>
                            </section>

                            <section class="todo-card rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Completed Tasks</h3>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">A record of what you finished this week.</p>
                                    </div>
                                    <button type="button" class="toggle-section text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition" data-panel="completedTasks">Collapse</button>
                                </div>
                                <div id="completedTasks" class="mt-6 space-y-4"></div>
                            </section>
                        </div>
                    </div>

                    <aside class="space-y-6">
                        <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Calendar</h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tap a date to view scheduled tasks.</p>
                                </div>
                                <span id="calendarMonthLabel" class="text-sm text-slate-500 dark:text-slate-400"></span>
                            </div>
                            <div id="calendarGrid" class="grid grid-cols-7 gap-2"></div>
                            <div class="mt-4 grid grid-cols-3 gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-green-400"></span> All done</div>
                                <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-red-400"></span> Overdue</div>
                                <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600"></span> No due tasks</div>
                            </div>
                        </div>

                        <div class="rounded-[28px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg p-6">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Productivity Insights</h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Weekly completion and trending progress.</p>
                                </div>
                                <span id="weeklyCompletionLabel" class="text-sm text-slate-500 dark:text-slate-400">0% done</span>
                            </div>
                            <div class="h-60">
                                <canvas id="productivityChart" class="w-full h-full"></canvas>
                            </div>
                            <div class="mt-5 grid gap-3 sm:grid-cols-2 text-sm text-slate-500 dark:text-slate-400">
                                <div>
                                    <p class="text-slate-900 dark:text-white font-semibold" id="weeklyCompletedCount">0</p>
                                    Tasks completed this week
                                </div>
                                <div>
                                    <p class="text-slate-900 dark:text-white font-semibold" id="weeklyTrendLabel">Stable</p>
                                    Completion trend
                                </div>
                            </div>
                        </div>
                    </aside>
                </section>
            </div>
        </main>
    </div>
</div>

<style>
    .todo-card {
        border-radius: 28px;
        overflow: hidden;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.45rem 0.85rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .status-pill.high {
        background: #fee2e2;
        color: #b91c1c;
    }

    .status-pill.medium {
        background: #fef3c7;
        color: #92400e;
    }

    .status-pill.low {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-pill.overdue {
        background: #fee2e2;
        color: #991b1b;
    }

    .task-card.overdue {
        border-color: rgba(248, 113, 113, 0.4);
        box-shadow: 0 20px 45px rgba(248, 113, 113, 0.12);
    }

    .calendar-day-cell {
        min-height: 3.2rem;
        border-radius: 1rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #0f172a;
        position: relative;
        padding: 0.85rem 0.75rem;
    }

    .calendar-indicator-row {
        display: flex;
        gap: 0.35rem;
        margin-top: 0.35rem;
    }

    .calendar-indicator-dot {
        width: 0.5rem;
        height: 0.5rem;
        border-radius: 999px;
    }

    .task-count-badge {
        position: absolute;
        top: 0.55rem;
        right: 0.55rem;
        background: rgba(15, 23, 42, 0.08);
        color: #0f172a;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 0.2rem 0.4rem;
        border-radius: 999px;
    }

    .calendar-day-cell.selected {
        border-color: #1d4ed8;
        background: #1d4ed8;
        color: white;
    }

    .calendar-day-cell.selected .task-count-badge {
        background: rgba(255, 255, 255, 0.24);
        color: white;
    }

    .calendar-day-cell.complete {
        background: #dcfce7;
        color: #166534;
        border-color: #bbf7d0;
    }

    .calendar-day-cell.overdue {
        background: #fee2e2;
        color: #991b1b;
        border-color: #fecaca;
    }

    .calendar-day-cell:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    }

    .calendar-day-cell.today {
        border-color: #2563eb;
        background: #eff6ff;
    }

    .calendar-day-cell.complete {
        background: #dcfce7;
        color: #166534;
        border-color: #bbf7d0;
    }

    .calendar-day-cell.overdue {
        background: #fee2e2;
        color: #991b1b;
        border-color: #fecaca;
    }

    .calendar-day-cell.selected {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }
    .dark .task-empty-state {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/todo.js"></script>

<!-- Footer -->
<footer class="text-center py-6 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 shadow-md">
        &copy; <?= date('Y'); ?> Life Manager. All rights reserved.
</footer>
</body>
</html>
