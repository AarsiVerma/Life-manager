<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Life Manager - Calendar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/todo.css">
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
<?php include("header.php"); ?>

<div class="min-h-screen pt-28 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white">
    <div class="flex min-h-[calc(100vh-5.5rem)] bg-gray-50 dark:bg-gray-900">
        <!-- Sidebar -->
        <?php include('calendar_sidebar.php'); ?>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="flex h-[calc(100vh-4rem)]">
                <!-- Main Content -->
                <div class="flex-1 p-6 bg-gray-50 dark:bg-transparent">
                    <div class="mb-6">
                        <h1 class="text-2xl font-semibold mb-1 text-gray-900 dark:text-white">Calendar</h1>
                        <p class="text-gray-700 dark:text-gray-400"><?php echo date('F Y'); ?></p>
                    </div>

                    <!-- Calendar -->
                    <div class="bg-white dark:bg-[#2d2d2d] rounded-lg p-6 max-w-md shadow-sm">
                        <!-- Calendar content -->
                        <!-- Calendar Header -->
                        <div class="flex items-center justify-between mb-6">
                            <button class="p-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <h2 class="text-lg font-semibold tracking-wide text-gray-900 dark:text-white" id="currentMonth"></h2>
                            <button class="p-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>

                        <!-- Calendar Grid -->
                        <div class="mb-2">
                            <div class="grid grid-cols-7 mb-2">
                                <!-- Days of Week -->
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">S</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">M</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">T</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">W</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">T</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">F</div>
                                <div class="text-center text-gray-500 dark:text-gray-400 text-xs font-medium">S</div>
                            </div>

                            <!-- Calendar Days -->
                            <div id="calendarDays" class="grid grid-cols-7 gap-1"></div>
                        </div>
                    </div>

                    <!-- Tasks for Selected Date -->
                    <div class="mt-6">
                        <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Tasks for <span id="selectedDate" class="text-blue-500 dark:text-blue-400"></span></h3>
                        <div id="dateTaskList" class="space-y-2">
                            <!-- Tasks will be loaded dynamically -->
                        </div>
                    </div>

                    <!-- Add Task Bar -->
                    <div class="mt-6">
                        <div class="flex items-center gap-3 p-3 w-full border border-gray-200 dark:border-gray-700 
                                     hover:border-blue-400/50 dark:hover:border-blue-500/50 
                                     bg-white dark:bg-[#2d2d2d] 
                                     rounded-lg text-gray-900 dark:text-white 
                                     transition-colors group shadow-sm hover:shadow-md">
                            <input type="text" 
                                   id="addTaskInput"
                                   class="flex-1 bg-transparent outline-none text-gray-900 dark:text-white placeholder-gray-400"
                                   placeholder="Add a task">
                            <button id="addTaskButton" class="text-blue-500 hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Custom scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background: #666;
        border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #888;
    }

    .calendar-day {
        position: relative;
        width: calc(100% / 7);
        aspect-ratio: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border-radius: 0.5rem;
        font-weight: 500;
        color: #374151;
        transition: all 0.2s;
        padding-top: 8px;
    }

    .dark .calendar-day {
        color: #e5e7eb;
    }

    .calendar-day.has-tasks::before {
        content: '';
        position: absolute;
        top: 4px;
        left: 50%;
        transform: translateX(-50%);
        width: 6px;
        height: 6px;
        background-color: #2563eb;
        border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .dark .calendar-day.has-tasks::before {
        background-color: #60a5fa;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .calendar-day:hover:not(:empty) {
        background-color: #f3f4f6;
    }

    .dark .calendar-day:hover:not(:empty) {
        background-color: #374151;
    }

    .calendar-day.selected {
        background-color: #2563eb;
        color: white;
    }

    .calendar-day.selected.has-tasks::before {
        background-color: #ffffff;
        width: 8px;
        height: 8px;
        top: 3px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .dark .calendar-day.selected {
        background-color: #3b82f6;
    }

    .calendar-day.today {
        color: #2563eb;
        font-weight: 600;
    }

    .dark .calendar-day.today {
        color: #60a5fa;
    }

    .calendar-day.today.selected {
        color: white;
    }

    @keyframes dotPulse {
        0% { transform: translateX(-50%) scale(1); }
        50% { transform: translateX(-50%) scale(1.2); }
        100% { transform: translateX(-50%) scale(1); }
    }

    .calendar-day.has-tasks::before {
        animation: dotPulse 2s infinite;
    }

    .task-item {
        display: flex;
        align-items: center;
        padding: 0.75rem;
        background-color: white;
        border-radius: 0.5rem;
        margin-bottom: 0.5rem;
        border: 1px solid #e5e7eb;
        transition: all 0.2s;
    }

    .dark .task-item {
        background-color: #2d2d2d;
        border-color: #374151;
    }

    .task-item:hover {
        border-color: #3b82f6;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .dark .task-item:hover {
        border-color: #60a5fa;
    }

    .task-checkbox {
        width: 1.25rem;
        height: 1.25rem;
        border-radius: 0.25rem;
        border: 2px solid #d1d5db;
        margin-right: 0.75rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .dark .task-checkbox {
        border-color: #4b5563;
    }

    .task-checkbox:checked {
        background-color: #3b82f6;
        border-color: #3b82f6;
    }

    .task-text {
        flex: 1;
        color: #374151;
    }

    .dark .task-text {
        color: #e5e7eb;
    }

    .task-text.completed {
        text-decoration: line-through;
        color: #9ca3af;
    }

    .dark .task-text.completed {
        color: #6b7280;
    }

    .delete-btn {
        color: #9ca3af;
        padding: 0.25rem;
        border-radius: 0.25rem;
        transition: all 0.2s;
        opacity: 0;
    }

    .task-item:hover .delete-btn {
        opacity: 1;
    }

    .delete-btn:hover {
        color: #ef4444;
        background-color: #fee2e2;
    }

    .dark .delete-btn:hover {
        background-color: #450a0a;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const calendarDays = document.getElementById('calendarDays');
        const currentMonthElement = document.getElementById('currentMonth');
        const selectedDateElement = document.getElementById('selectedDate');
        const dateTaskList = document.getElementById('dateTaskList');
        const addTaskInput = document.getElementById('addTaskInput');
        const addTaskButton = document.getElementById('addTaskButton');
        
        let currentDate = new Date();
        let selectedDate = new Date();
        let tasks = JSON.parse(localStorage.getItem('calendarTasks')) || {};

        function saveTasks() {
            localStorage.setItem('calendarTasks', JSON.stringify(tasks));
            renderCalendar();
            renderDateTasks(selectedDate);
        }

        function renderDateTasks(date) {
            const dateString = `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;
            const dateTasks = tasks[dateString] || [];
            
            dateTaskList.innerHTML = dateTasks.map(task => `
                <div class="task-item">
                    <input type="checkbox" class="task-checkbox" ${task.completed ? 'checked' : ''}>
                    <span class="task-text ${task.completed ? 'completed' : ''}">${task.text}</span>
                    <button class="delete-btn">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            `).join('');

            // Add event listeners for task actions
            dateTaskList.querySelectorAll('.task-checkbox').forEach((checkbox, index) => {
                checkbox.addEventListener('change', () => {
                    tasks[dateString][index].completed = !tasks[dateString][index].completed;
                    saveTasks();
                });
            });

            dateTaskList.querySelectorAll('.delete-btn').forEach((button, index) => {
                button.addEventListener('click', () => {
                    tasks[dateString].splice(index, 1);
                    if (tasks[dateString].length === 0) {
                        delete tasks[dateString];
                    }
                    saveTasks();
                });
            });
        }

        function addTask() {
            const taskText = addTaskInput.value.trim();
            if (taskText) {
                const dateString = `${selectedDate.getFullYear()}-${selectedDate.getMonth() + 1}-${selectedDate.getDate()}`;
                if (!tasks[dateString]) {
                    tasks[dateString] = [];
                }
                tasks[dateString].push({
                    text: taskText,
                    completed: false
                });
                saveTasks();
                addTaskInput.value = '';
            }
        }

        // Add task button handler
        addTaskButton.addEventListener('click', addTask);
        addTaskInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                addTask();
            }
        });

        function renderCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            
            // Update month display
            currentMonthElement.textContent = new Date(year, month).toLocaleString('default', { month: 'long', year: 'numeric' });
            
            // Clear previous calendar
            calendarDays.innerHTML = '';
            
            // Get first day of month and number of days
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            
            // Add empty cells for days before first of month
            for (let i = 0; i < firstDay; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day';
                calendarDays.appendChild(emptyDay);
            }
            
            // Add days of month
            for (let day = 1; day <= daysInMonth; day++) {
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                dayElement.textContent = day;
                
                // Format date string to match task storage format
                const dateString = `${year}-${month + 1}-${day}`;
                
                // Check if this date has tasks
                if (tasks[dateString] && tasks[dateString].length > 0) {
                    dayElement.classList.add('has-tasks');
                }
                
                // Check if this is today
                const currentDay = new Date();
                if (currentDay.getDate() === day && 
                    currentDay.getMonth() === month && 
                    currentDay.getFullYear() === year) {
                    dayElement.classList.add('today');
                }
                
                // Check if this is selected date
                if (selectedDate.getDate() === day && 
                    selectedDate.getMonth() === month && 
                    selectedDate.getFullYear() === year) {
                    dayElement.classList.add('selected');
                }
                
                dayElement.addEventListener('click', () => {
                    document.querySelectorAll('.calendar-day').forEach(day => {
                        day.classList.remove('selected');
                    });
                    dayElement.classList.add('selected');
                    selectedDate = new Date(year, month, day);
                    selectedDateElement.textContent = selectedDate.toLocaleDateString('default', { 
                        weekday: 'long',
                        month: 'long',
                        day: 'numeric'
                    });
                    renderDateTasks(selectedDate);
                });
                
                calendarDays.appendChild(dayElement);
            }

            const totalDays = firstDay + daysInMonth;
            const remainingDays = Math.ceil(totalDays / 7) * 7 - totalDays;
            for (let i = 0; i < remainingDays; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day';
                calendarDays.appendChild(emptyDay);
            }
        }
        
        // Previous/Next month handlers
        document.querySelector('button:first-of-type').addEventListener('click', () => {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        });
        
        document.querySelector('button:nth-of-type(2)').addEventListener('click', () => {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
        });

        // Initial render
        renderCalendar();
        renderDateTasks(selectedDate);
    });
</script>
<!-- Footer -->
<footer class="text-center py-6 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 shadow-md">
        &copy; <?= date('Y'); ?> Life Manager. All rights reserved.
</footer>
</div>
</body>
</html>