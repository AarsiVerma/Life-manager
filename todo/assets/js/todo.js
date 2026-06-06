/* Todo module JS: server-backed with localStorage fallback */
document.addEventListener('DOMContentLoaded', () => {
    const newTaskTitle = document.getElementById('newTaskTitle');
    const newTaskPriority = document.getElementById('newTaskPriority');
    const newTaskDue = document.getElementById('newTaskDue');
    const newTaskCategory = document.getElementById('newTaskCategory');
    const createTaskButton = document.getElementById('createTaskButton');
    const quickAddTask = document.getElementById('quickAddTask');
    const quickAddReminder = document.getElementById('quickAddReminder');
    const quickAddCategory = document.getElementById('quickAddCategory');
    const taskSearch = document.getElementById('taskSearch');
    const filterPriority = document.getElementById('filterPriority');
    const filterCategory = document.getElementById('filterCategory');
    const filterStatus = document.getElementById('filterStatus');
    const filterDueDate = document.getElementById('filterDueDate');
    const clearDateFilter = document.getElementById('clearDateFilter');
    const selectedDateSection = document.getElementById('selectedDateSection');
    const selectedDateLabel = document.getElementById('selectedDateLabel');
    const selectedDateTasks = document.getElementById('selectedDateTasks');
    const todayTasksContainer = document.getElementById('todayTasks');
    const upcomingTasksContainer = document.getElementById('upcomingTasks');
    const completedTasksContainer = document.getElementById('completedTasks');
    const calendarGrid = document.getElementById('calendarGrid');
    const calendarMonthLabel = document.getElementById('calendarMonthLabel');
    const dueTodayCount = document.getElementById('dueTodayCount');
    const totalTasks = document.getElementById('totalTasks');
    const completedToday = document.getElementById('completedToday');
    const overdueTasks = document.getElementById('overdueTasks');
    const productivityScore = document.getElementById('productivityScore');
    const weeklyCompletionLabel = document.getElementById('weeklyCompletionLabel');
    const weeklyCompletedCount = document.getElementById('weeklyCompletedCount');
    const weeklyTrendLabel = document.getElementById('weeklyTrendLabel');
    const productivityChart = document.getElementById('productivityChart');

    const state = {
        tasks: [],
        selectedDate: new Date(),
        filters: {
            searchQuery: '',
            priority: '',
            category: '',
            status: '',
            dueDate: ''
        },
        collapsed: {
            todayTasks: false,
            upcomingTasks: false,
            completedTasks: false
        }
    };

    let serverMode = false;

    const api = {
        getTodos: async () => {
            try {
                const response = await fetch('api/get_todos.php');
                const json = await response.json();
                if (json.success) {
                    return json.data.map(task => ({
                        id: parseInt(task.id, 10),
                        text: task.title,
                        description: task.description || '',
                        priority: task.priority || 'low',
                        category: task.category || 'General',
                        dueDate: task.due_date ? task.due_date.slice(0, 10) : null,
                        reminder_date: task.reminder_date,
                        recurring: task.recurring,
                        completed: task.is_completed == 1 || task.is_completed == '1',
                        completion_date: task.completion_date
                    }));
                }
            } catch (error) {
                console.warn('getTodos failed', error);
            }
            return null;
        },
        createTodo: async (payload) => {
            try {
                const form = new URLSearchParams();
                Object.keys(payload).forEach(key => {
                    if (payload[key] !== undefined && payload[key] !== null) {
                        form.append(key, payload[key]);
                    }
                });
                const response = await fetch('api/create_todo.php', {
                    method: 'POST',
                    body: form
                });
                return await response.json();
            } catch (error) {
                console.warn('createTodo failed', error);
                return { success: false };
            }
        },
        updateTodo: async (payload) => {
            try {
                const form = new URLSearchParams();
                Object.keys(payload).forEach(key => form.append(key, payload[key]));
                const response = await fetch('api/update_todo.php', {
                    method: 'POST',
                    body: form
                });
                return await response.json();
            } catch (error) {
                console.warn('updateTodo failed', error);
                return { success: false };
            }
        },
        deleteTodo: async (id) => {
            try {
                const form = new URLSearchParams();
                form.append('id', id);
                const response = await fetch('api/delete_todo.php', {
                    method: 'POST',
                    body: form
                });
                return await response.json();
            } catch (error) {
                console.warn('deleteTodo failed', error);
                return { success: false };
            }
        },
        getStats: async () => {
            try {
                const response = await fetch('api/stats.php');
                const json = await response.json();
                return json.success ? json.data : null;
            } catch (error) {
                console.warn('getStats failed', error);
                return null;
            }
        }
    };

    function formatDateLocal(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function todayDate() {
        return formatDateLocal(new Date());
    }

    function addDays(offset) {
        const date = new Date();
        date.setDate(date.getDate() + offset);
        return formatDateLocal(date);
    }

    function loadTasksFallback() {
        try {
            const stored = localStorage.getItem('todoTasks');
            return stored ? JSON.parse(stored) : sampleTasks();
        } catch (error) {
            return sampleTasks();
        }
    }

    function saveTasksFallback() {
        localStorage.setItem('todoTasks', JSON.stringify(state.tasks));
    }

    function sampleTasks() {
        return [
            {
                id: Date.now(),
                text: 'Finalize the product brief',
                description: '',
                priority: 'high',
                category: 'Work',
                dueDate: todayDate(),
                completed: false,
                important: true
            }
        ];
    }

    async function checkApiAvailability() {
        try {
            const response = await fetch('api/get_todos.php');
            const json = await response.json();
            return json && json.success;
        } catch (error) {
            return false;
        }
    }

    async function loadInitialTasks() {
        serverMode = await checkApiAvailability();
        if (serverMode) {
            const todos = await api.getTodos();
            state.tasks = todos || loadTasksFallback();
        } else {
            state.tasks = loadTasksFallback();
        }
    }

    function updateDashboardCounts() {
        const today = todayDate();
        const total = state.tasks.length;
        const completedTodayCount = state.tasks.filter(task => task.completed && task.dueDate === today).length;
        const overdueCount = state.tasks.filter(task => task.dueDate && !task.completed && task.dueDate < today).length;
        const completionRate = total ? Math.round((state.tasks.filter(task => task.completed).length / total) * 100) : 0;

        dueTodayCount.textContent = state.tasks.filter(task => task.dueDate === today && !task.completed).length;
        totalTasks.textContent = total;
        completedToday.textContent = completedTodayCount;
        overdueTasks.textContent = overdueCount;
        productivityScore.textContent = `${completionRate}%`;
        weeklyCompletionLabel.textContent = `${completionRate}% done`;
        weeklyCompletedCount.textContent = state.tasks.filter(task => task.completed && isThisWeek(task.dueDate)).length;
        weeklyTrendLabel.textContent = getWeeklyTrend(state.tasks);
    }

    function renderDashboard() {
        renderFilters();
        const filtered = getFilteredTasks(state.tasks);
        const today = todayDate();
        const todayTasks = filtered.filter(task => task.dueDate === today && !task.completed);
        const upcomingTasks = filtered.filter(task => task.dueDate && task.dueDate > today && !task.completed);
        const completedTasks = filtered.filter(task => task.completed);

        renderTaskSection(todayTasks, todayTasksContainer, 'No tasks due today. Add a task to get started.');
        renderTaskSection(upcomingTasks, upcomingTasksContainer, 'No upcoming tasks — your schedule is clear.');
        renderTaskSection(completedTasks, completedTasksContainer, 'No completed tasks yet. Finish one to see progress here.');
        applySectionCollapse('todayTasks');
        applySectionCollapse('upcomingTasks');
        applySectionCollapse('completedTasks');
        renderSelectedDateTasks(filtered);
        renderCalendar();
        renderChart(state.tasks);
        updateDashboardCounts();
    }

    function applySectionCollapse(panelId) {
        const panel = document.getElementById(panelId);
        const button = document.querySelector(`.toggle-section[data-panel="${panelId}"]`);
        const collapsed = !!state.collapsed[panelId];
        if (panel) panel.style.display = collapsed ? 'none' : '';
        if (button) {
            button.textContent = collapsed ? 'Expand' : 'Collapse';
            button.setAttribute('aria-expanded', String(!collapsed));
        }
    }

    function renderTaskSection(tasks, container, emptyMessage) {
        container.innerHTML = '';
        if (!tasks.length) {
            const empty = document.createElement('div');
            empty.className = 'task-empty-state dark:task-empty-state';
            empty.innerHTML = `<p class="text-lg font-semibold mb-3">You're all caught up!</p><p>${emptyMessage}</p>`;
            container.appendChild(empty);
            return;
        }
        tasks.forEach(task => container.appendChild(createTaskCard(task)));
    }

    function renderSelectedDateTasks(tasks) {
        const selectedDateKey = formatDateLocal(state.selectedDate);
        const selectedTasks = tasks.filter(task => task.dueDate === selectedDateKey);
        selectedDateLabel.textContent = formatDate(selectedDateKey);
        if (!selectedTasks.length) {
            selectedDateSection.classList.add('hidden');
            return;
        }
        selectedDateSection.classList.remove('hidden');
        selectedDateTasks.innerHTML = '';
        selectedTasks.forEach(task => selectedDateTasks.appendChild(createTaskCard(task)));
    }

    function renderFilters() {
        const categories = Array.from(new Set(state.tasks.map(task => (task.category || 'General').trim()))).sort();
        const previous = filterCategory.value;
        filterCategory.innerHTML = '<option value="">All categories</option>' + categories.map(category => `<option value="${category}">${category}</option>`).join('');
        if (previous) filterCategory.value = previous;
    }

    function getFilteredTasks(tasks) {
        return tasks.filter(task => {
            const query = state.filters.searchQuery;
            const matchesSearch = !query || (task.text && task.text.toLowerCase().includes(query)) || (task.category && task.category.toLowerCase().includes(query));
            const matchesPriority = !state.filters.priority || task.priority === state.filters.priority;
            const matchesCategory = !state.filters.category || task.category === state.filters.category;
            const matchesStatus = !state.filters.status || (state.filters.status === 'completed' ? task.completed : state.filters.status === 'overdue' ? (!task.completed && task.dueDate && task.dueDate < todayDate()) : (!task.completed && (!task.dueDate || task.dueDate >= todayDate())));
            const matchesDueDate = !state.filters.dueDate || (state.filters.dueDate === 'today' ? task.dueDate === todayDate() : state.filters.dueDate === 'this-week' ? isThisWeek(task.dueDate) : state.filters.dueDate === 'overdue' ? (!task.completed && task.dueDate && task.dueDate < todayDate()) : state.filters.dueDate === 'upcoming' ? (task.dueDate && task.dueDate > todayDate() && !task.completed) : true);
            return matchesSearch && matchesPriority && matchesCategory && matchesStatus && matchesDueDate;
        });
    }

    function isThisWeek(dateString) {
        if (!dateString) return false;
        const date = new Date(dateString);
        const start = new Date();
        start.setDate(start.getDate() - start.getDay());
        start.setHours(0, 0, 0, 0);
        const end = new Date(start);
        end.setDate(end.getDate() + 6);
        return date >= start && date <= end;
    }

    function isLastWeek(dateString) {
        if (!dateString) return false;
        const date = new Date(dateString);
        const start = new Date();
        start.setDate(start.getDate() - start.getDay() - 7);
        start.setHours(0, 0, 0, 0);
        const end = new Date(start);
        end.setDate(end.getDate() + 6);
        return date >= start && date <= end;
    }

    function getWeeklyTrend(tasks) {
        const thisWeek = tasks.filter(task => task.completed && isThisWeek(task.dueDate)).length;
        const lastWeek = tasks.filter(task => task.completed && isLastWeek(task.dueDate)).length;
        if (thisWeek > lastWeek) return 'Improving';
        if (thisWeek < lastWeek) return 'Needs focus';
        return 'Stable';
    }

    function createTaskCard(task) {
        const card = document.createElement('article');
        const isOverdue = task.dueDate && !task.completed && task.dueDate < todayDate();
        card.className = `task-card rounded-[28px] bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5${isOverdue ? ' overdue' : ''}`;
        card.innerHTML = `
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <button class="task-checkbox w-7 h-7 rounded-full border-2 border-slate-300 dark:border-slate-600 flex items-center justify-center ${task.completed ? 'bg-blue-500 border-blue-500' : ''}">${task.completed ? '<i class="fas fa-check text-white"></i>' : ''}</button>
                    <div>
                        <h3 class="text-lg font-semibold ${task.completed ? 'text-slate-400 line-through dark:text-slate-500' : 'text-slate-900 dark:text-white'}">${escapeHtml(task.text || '')}</h3>
                        <div class="mt-2 flex flex-wrap gap-2 text-sm text-slate-500 dark:text-slate-400">
                            <span>${escapeHtml(task.category || 'General')}</span>
                            <span>• Due ${task.dueDate ? formatDate(task.dueDate) : '—'}</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="status-pill ${task.priority || 'low'}">${capitalize(task.priority || 'low')}</span>
                    ${isOverdue ? '<span class="status-pill overdue">Overdue</span>' : ''}
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-3 items-center justify-between">
                <div class="flex flex-wrap gap-2 text-sm text-slate-500 dark:text-slate-400">${task.important ? '<span class="inline-flex items-center gap-2"><i class="fas fa-star text-yellow-500"></i>Important</span>' : ''}</div>
                <div class="flex gap-2">
                    <button class="edit-btn inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition">Edit</button>
                    <button class="delete-btn inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-300 hover:bg-red-100 dark:hover:bg-red-500/20 transition">Delete</button>
                </div>
            </div>
        `;

        const checkbox = card.querySelector('.task-checkbox');
        const deleteButton = card.querySelector('.delete-btn');
        const editButton = card.querySelector('.edit-btn');

        checkbox.addEventListener('click', async () => {
            task.completed = !task.completed;
            if (serverMode) {
                await api.updateTodo({ id: task.id, is_completed: task.completed ? 1 : 0 });
                const tasks = await api.getTodos();
                state.tasks = tasks || state.tasks;
            } else {
                saveTasksFallback();
            }
            renderDashboard();
        });

        deleteButton.addEventListener('click', async () => {
            if (!confirm('Delete this task?')) return;
            if (serverMode) {
                await api.deleteTodo(task.id);
                const tasks = await api.getTodos();
                state.tasks = tasks || state.tasks.filter(t => t.id !== task.id);
            } else {
                state.tasks = state.tasks.filter(t => t.id !== task.id);
                saveTasksFallback();
            }
            renderDashboard();
        });

        editButton.addEventListener('click', async () => {
            const title = prompt('Edit task title', task.text);
            if (title === null) return;
            task.text = title.trim() || task.text;
            if (serverMode) {
                await api.updateTodo({ id: task.id, title: task.text });
                const tasks = await api.getTodos();
                state.tasks = tasks || state.tasks;
            } else {
                saveTasksFallback();
            }
            renderDashboard();
        });

        return card;
    }

    function renderCalendar() {
        calendarGrid.innerHTML = '';
        const year = state.selectedDate.getFullYear();
        const month = state.selectedDate.getMonth();
        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        calendarMonthLabel.textContent = state.selectedDate.toLocaleString('default', { month: 'long', year: 'numeric' });

        for (let i = 0; i < firstDay; i++) {
            calendarGrid.appendChild(document.createElement('div'));
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(year, month, day);
            const dateKey = formatDateLocal(date);
            const tasksForDate = state.tasks.filter(task => task.dueDate === dateKey);
            const overdue = tasksForDate.some(task => task.dueDate && !task.completed && task.dueDate < todayDate());
            const complete = tasksForDate.length > 0 && tasksForDate.every(task => task.completed);
            const cell = document.createElement('button');
            cell.type = 'button';
            const selectedKey = formatDateLocal(state.selectedDate);
            const scheduled = tasksForDate.some(task => task.dueDate && !task.completed && task.dueDate >= todayDate());
            cell.className = `calendar-day-cell ${dateKey === todayDate() ? 'today' : ''} ${complete ? 'complete' : ''} ${overdue ? 'overdue' : ''} ${dateKey === selectedKey ? 'selected' : ''}`;
            cell.innerHTML = `<span>${day}</span>${tasksForDate.length ? `<span class="task-count-badge">${tasksForDate.length}</span>` : ''}`;

            if (tasksForDate.length) {
                const indicatorRow = document.createElement('div');
                indicatorRow.className = 'calendar-indicator-row';
                if (complete) indicatorRow.innerHTML += '<span class="calendar-indicator-dot bg-green-400" title="Completed"></span>';
                if (overdue) indicatorRow.innerHTML += '<span class="calendar-indicator-dot bg-red-400" title="Overdue"></span>';
                if (scheduled) indicatorRow.innerHTML += '<span class="calendar-indicator-dot bg-slate-400" title="Scheduled"></span>';
                cell.appendChild(indicatorRow);
            }

            cell.addEventListener('click', () => {
                state.selectedDate = date;
                renderDashboard();
            });
            calendarGrid.appendChild(cell);
        }
    }

    let chartInstance = null;
    function renderChart(tasks) {
        if (!productivityChart) return;
        const labels = [];
        const completionData = [];

        for (let offset = 6; offset >= 0; offset--) {
            const date = new Date();
            date.setDate(date.getDate() - offset);
            const key = formatDateLocal(date);
            const dailyTasks = tasks.filter(task => task.dueDate === key);
            const completedCount = dailyTasks.filter(task => task.completed).length;
            const total = dailyTasks.length;
            labels.push(date.toLocaleDateString('default', { weekday: 'short' }));
            completionData.push(total ? Math.round((completedCount / total) * 100) : 0);
        }

        if (chartInstance) {
            chartInstance.data.labels = labels;
            chartInstance.data.datasets[0].data = completionData;
            chartInstance.update();
            return;
        }

        chartInstance = new Chart(productivityChart, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Completion %',
                    data: completionData,
                    backgroundColor: '#2563eb',
                    borderRadius: 12,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: value => `${value}%`
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: context => `${context.parsed.y}%`
                        }
                    }
                }
            }
        });
    }

    function formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('default', { month: 'short', day: 'numeric' });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[character]));
    }

    function capitalize(value) {
        return value ? value.charAt(0).toUpperCase() + value.slice(1) : '';
    }

    quickAddTask.addEventListener('click', () => newTaskTitle.focus());
    quickAddReminder.addEventListener('click', () => alert('Reminder creation will be available in the next update.'));
    quickAddCategory.addEventListener('click', () => {
        const categoryName = prompt('New category name');
        if (categoryName) newTaskCategory.value = categoryName;
    });
    createTaskButton.addEventListener('click', addNewTask);
    newTaskTitle.addEventListener('keypress', (event) => {
        if (event.key === 'Enter') {
            addNewTask();
        }
    });
    [taskSearch, filterPriority, filterCategory, filterStatus, filterDueDate].forEach(control => {
        control.addEventListener('input', () => {
            state.filters.searchQuery = taskSearch.value.trim().toLowerCase();
            state.filters.priority = filterPriority.value;
            state.filters.category = filterCategory.value;
            state.filters.status = filterStatus.value;
            state.filters.dueDate = filterDueDate.value;
            renderDashboard();
        });
    });
    clearDateFilter.addEventListener('click', () => {
        state.selectedDate = new Date();
        renderDashboard();
    });
    document.querySelectorAll('.toggle-section').forEach(button => {
        button.addEventListener('click', () => {
            const panelId = button.dataset.panel;
            const panel = panelId ? document.getElementById(panelId) : null;
            if (!panel) return;
            const collapsed = !!state.collapsed[panelId];
            state.collapsed[panelId] = !collapsed;
            panel.style.display = collapsed ? '' : 'none';
            button.textContent = collapsed ? 'Collapse' : 'Expand';
            button.setAttribute('aria-expanded', String(!collapsed));
        });
    });

    async function addNewTask() {
        const title = newTaskTitle.value.trim();
        if (!title) return;
        const payload = {
            title,
            priority: newTaskPriority.value,
            category: newTaskCategory.value.trim() || 'General',
            due_date: newTaskDue.value || todayDate()
        };

        if (serverMode) {
            const result = await api.createTodo(payload);
            if (result.success) {
                const todos = await api.getTodos();
                state.tasks = todos || state.tasks;
            }
        } else {
            state.tasks.unshift({
                id: Date.now(),
                text: title,
                description: '',
                priority: payload.priority,
                category: payload.category,
                dueDate: payload.due_date,
                completed: false,
                important: false
            });
            saveTasksFallback();
        }

        newTaskTitle.value = '';
        renderDashboard();
    }

    async function initialize() {
        await loadInitialTasks();
        renderDashboard();
        const stats = await api.getStats();
        if (stats) applyStats(stats);
    }

    initialize();
});
