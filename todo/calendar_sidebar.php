<!-- Sidebar -->
<div class="w-64 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 flex flex-col h-screen">
    <!-- Search -->
    <div class="p-4 border-b border-gray-200 dark:border-gray-800">
        <div class="relative">
            <input type="text" 
                   placeholder="Search..." 
                   class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 
                          bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white 
                          focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400">
            <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4">
        <div class="space-y-1 px-2">
            <h3 class="px-4 py-2 text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                Dates with Tasks
            </h3>
            <div id="taskDatesList" class="space-y-1">
                <!-- Dates with tasks will be dynamically added here -->
            </div>
        </div>
    </nav>

    <!-- User Profile -->
    <div class="p-4 border-t border-gray-200 dark:border-gray-800">
        <div class="flex items-center">
            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center">
                <i class="bi bi-person text-gray-600 dark:text-gray-400"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-gray-900 dark:text-white">User Name</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">user@example.com</p>
            </div>
        </div>
    </div>
</div>

<style>
    /* Custom scrollbar for the navigation */
    nav::-webkit-scrollbar {
        width: 6px;
    }

    nav::-webkit-scrollbar-track {
        background: transparent;
    }

    nav::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }

    .dark nav::-webkit-scrollbar-thumb {
        background: #475569;
    }

    .task-date-item {
        display: flex;
        align-items: center;
        padding: 0.5rem 1rem;
        color: #374151;
        border-radius: 0.5rem;
        transition: all 0.2s;
        cursor: pointer;
    }

    .dark .task-date-item {
        color: #e5e7eb;
    }

    .task-date-item:hover {
        background-color: #f3f4f6;
    }

    .dark .task-date-item:hover {
        background-color: #374151;
    }

    .task-date-item.selected {
        background-color: #2563eb;
        color: white;
    }

    .dark .task-date-item.selected {
        background-color: #3b82f6;
    }

    .task-count {
        margin-left: auto;
        background-color: #e5e7eb;
        color: #374151;
        padding: 0.25rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .dark .task-count {
        background-color: #374151;
        color: #e5e7eb;
    }

    .task-date-item.selected .task-count {
        background-color: white;
        color: #2563eb;
    }
</style>

<script>
    function updateTaskDatesList() {
        const taskDatesList = document.getElementById('taskDatesList');
        const tasks = JSON.parse(localStorage.getItem('calendarTasks')) || {};
        
        // Get all dates with tasks
        const dates = Object.keys(tasks)
            .filter(date => tasks[date].length > 0) // Only include dates with tasks
            .map(date => {
                const [year, month, day] = date.split('-').map(Number);
                return new Date(year, month - 1, day);
            })
            .sort((a, b) => a - b);

        if (dates.length === 0) {
            taskDatesList.innerHTML = `
                <div class="text-gray-500 dark:text-gray-400 text-center py-4">
                    No tasks scheduled
                </div>
            `;
            return;
        }

        taskDatesList.innerHTML = dates.map(date => {
            const dateString = `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;
            const taskCount = tasks[dateString].length;
            return `
                <div class="task-date-item flex items-center justify-between p-3 rounded-lg cursor-pointer hover:bg-gray-100 dark:hover:bg-[#3d3d3d] transition-colors" data-date="${dateString}">
                    <div class="flex items-center gap-3">
                        <i class="bi bi-calendar text-gray-400"></i>
                        <span class="text-gray-900 dark:text-white">${date.toLocaleDateString('default', { weekday: 'short', month: 'short', day: 'numeric' })}</span>
                    </div>
                    <span class="task-count bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 text-xs font-medium px-2 py-1 rounded-full">
                        ${taskCount} task${taskCount !== 1 ? 's' : ''}
                    </span>
                </div>
            `;
        }).join('');

        // Add click handlers
        taskDatesList.querySelectorAll('.task-date-item').forEach(item => {
            item.addEventListener('click', () => {
                const dateString = item.dataset.date;
                const [year, month, day] = dateString.split('-').map(Number);
                const date = new Date(year, month - 1, day);
                
                // Update selected date in calendar
                selectedDate = date;
                currentDate = new Date(date.getFullYear(), date.getMonth(), 1);
                
                // Update calendar view
                renderCalendar();
                
                // Update selected date display
                selectedDateElement.textContent = date.toLocaleDateString('default', { 
                    weekday: 'long',
                    month: 'long',
                    day: 'numeric'
                });
                
                // Show tasks for selected date
                renderDateTasks(date);
            });
        });
    }

    // Update the list whenever tasks change
    setInterval(updateTaskDatesList, 1000);
</script> 