/**
 * Habit Tracker Dashboard JavaScript
 * Handles all frontend functionality for habit management
 */

// DOM Elements
const habitsList = document.getElementById('habitsList');
const emptyState = document.getElementById('emptyState');
const addHabitBtn = document.getElementById('addHabitBtn');
const emptyStateBtn = document.getElementById('emptyStateBtn');
const newHabitForm = document.getElementById('newHabitForm');
const newHabitName = document.getElementById('newHabitName');
const newHabitCategory = document.getElementById('newHabitCategory');
const newHabitFrequency = document.getElementById('newHabitFrequency');
const newHabitDescription = document.getElementById('newHabitDescription');
const newHabitNameError = document.getElementById('newHabitNameError');
const habitModal = document.getElementById('habitModal');
const deleteModal = document.getElementById('deleteModal');
const habitForm = document.getElementById('habitForm');
const closeModalBtn = document.getElementById('closeModalBtn');
const cancelBtn = document.getElementById('cancelBtn');
const notification = document.getElementById('notification');
const colorInput = document.getElementById('habitColor');
const colorPreview = document.getElementById('colorPreview');
const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
const statTotalHabits = document.getElementById('statTotalHabits');
const statCompletedToday = document.getElementById('statCompletedToday');
const statLongestStreak = document.getElementById('statLongestStreak');
const statCompletionRate = document.getElementById('statCompletionRate');
const topStreakValue = document.getElementById('topStreakValue');
const completedTodayValue = document.getElementById('completedTodayValue');
const completionRateValue = document.getElementById('completionRateValue');
const averageCompletionValue = document.getElementById('averageCompletionValue');
const monthlyCompletionValue = document.getElementById('monthlyCompletionValue');
const bestCompletionDayValue = document.getElementById('bestCompletionDayValue');
const monthlyChartCanvas = document.getElementById('monthlyChart');
const insightsSection = document.querySelector('.insights-section');

// State
let habits = [];
let currentEditingHabitId = null;
let deleteHabitId = null;
let currentCalendarMonth = parseDate(getTodayKey());
let selectedCalendarDate = getTodayKey();
let habitTrendChart = null;

const STORAGE_KEY = 'habits';
const LEGACY_STORAGE_KEY = 'habitTrackerHabits';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHabitTracker);
} else {
    initHabitTracker();
}

function initHabitTracker() {
    setupEventListeners();
    setupColorPicker();
    loadHabits();
    renderTrendChart();
    renderCalendar();
    renderDateDetails(selectedCalendarDate);
}

function setupEventListeners() {
    if (addHabitBtn) addHabitBtn.addEventListener('click', scrollToNewHabitForm);
    if (emptyStateBtn) emptyStateBtn.addEventListener('click', scrollToNewHabitForm);
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', closeDeleteModal);
        console.log('cancelDeleteBtn event listener attached');
    } else {
        console.warn('cancelDeleteBtn not found');
    }
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', confirmDelete);
        console.log('confirmDeleteBtn event listener attached');
    } else {
        console.warn('confirmDeleteBtn not found');
    }
    if (habitForm) habitForm.addEventListener('submit', handleSubmitHabit);
    if (newHabitForm) newHabitForm.addEventListener('submit', handleCreateHabit);

    if (habitModal) {
        habitModal.addEventListener('click', (e) => {
            if (e.target === habitModal) closeModal();
        });
    }

    if (deleteModal) {
        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) closeDeleteModal();
        });
    }

    const prevMonthBtn = document.getElementById('prevMonth');
    const nextMonthBtn = document.getElementById('nextMonth');
    const todayBtn = document.getElementById('todayBtn');

    if (prevMonthBtn) prevMonthBtn.addEventListener('click', () => changeCalendarMonth(-1));
    if (nextMonthBtn) nextMonthBtn.addEventListener('click', () => changeCalendarMonth(1));
    if (todayBtn) todayBtn.addEventListener('click', goToToday);
}

function setupColorPicker() {
    if (!colorInput || !colorPreview) return;
    colorPreview.style.backgroundColor = colorInput.value || '#3B82F6';
    colorInput.addEventListener('input', function () {
        colorPreview.style.backgroundColor = this.value;
    });
}

function getTodayKey() {
    return formatDateKey(new Date());
}

function formatDateKey(date) {
    const d = new Date(date);
    return d.toISOString().slice(0, 10);
}

function parseDate(dateKey) {
    const key = String(dateKey || getTodayKey()).trim();
    const date = new Date(`${key}T00:00:00`);
    if (Number.isNaN(date.getTime())) {
        return new Date(`${getTodayKey()}T00:00:00`);
    }
    return date;
}

function addDays(date, offset) {
    const result = new Date(date);
    result.setDate(result.getDate() + offset);
    return result;
}

function diffDays(a, b) {
    const msPerDay = 24 * 60 * 60 * 1000;
    return Math.round((a - b) / msPerDay);
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const date = parseDate(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

function formatLongDate(dateStr) {
    const date = parseDate(dateStr);
    return date.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
}

function generateId() {
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 8)}`;
}

function loadHabits() {
    const storedHabits = getHabitsFromLocalStorage();
    habits = Array.isArray(storedHabits) ? storedHabits.map(normalizeHabit) : [];
    habits.sort((a, b) => b.createdAt.localeCompare(a.createdAt));
    habits.forEach(calcHabitStats);
    renderHabits();
    updateStats();
    renderTrendChart();
    renderCalendar();
    renderDateDetails(selectedCalendarDate);
}

function getHabitsFromLocalStorage() {
    try {
        let stored = localStorage.getItem(STORAGE_KEY);
        if (!stored) {
            stored = localStorage.getItem(LEGACY_STORAGE_KEY);
        }
        const parsed = stored ? JSON.parse(stored) : null;
        console.log('Loaded habits from localStorage:', parsed);
        return parsed;
    } catch (error) {
        console.error('Failed to parse stored habits', error);
        return null;
    }
}

function saveHabitsToLocalStorage() {
    try {
        console.log('Saving habits:', habits);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(habits));
        localStorage.removeItem(LEGACY_STORAGE_KEY);
        console.log('Saved habits:', JSON.parse(localStorage.getItem(STORAGE_KEY)));
    } catch (error) {
        console.error('Failed to save habits', error);
    }
}

function normalizeHabit(rawHabit) {
    const habitId = rawHabit.id ?? rawHabit.habit_id ?? generateId();
    const habit = {
        id: String(habitId),
        name: rawHabit.name || rawHabit.habit_name || 'Untitled Habit',
        category: rawHabit.category || 'General',
        description: rawHabit.description || '',
        frequency: rawHabit.frequency || 'daily',
        color: rawHabit.color || '#3B82F6',
        createdAt: rawHabit.createdAt || rawHabit.created_at || rawHabit.start_date || rawHabit.startDate || getTodayKey(),
        history: [],
        currentStreak: 0,
        longestStreak: 0,
        completionRate: 0,
        lastCompletedDate: null,
        today_status: 'pending'
    };

    if (Array.isArray(rawHabit.history)) {
        habit.history = rawHabit.history.map(String);
    } else if (typeof rawHabit.history === 'string') {
        try {
            const parsed = JSON.parse(rawHabit.history);
            if (Array.isArray(parsed)) habit.history = parsed.map(String);
            else habit.history = rawHabit.history.split(',').map((item) => item.trim());
        } catch {
            habit.history = rawHabit.history.split(',').map((item) => item.trim());
        }
    }

    habit.history = Array.from(new Set(habit.history.filter(Boolean))).sort();
    calcHabitStats(habit);
    return habit;
}

function calcHabitStats(habit) {
    habit.history = Array.from(new Set(habit.history.filter(Boolean))).sort();
    const todayKey = getTodayKey();
    const historySet = new Set(habit.history);
    const sortedDates = habit.history.slice().sort();
    habit.lastCompletedDate = sortedDates.length ? sortedDates[sortedDates.length - 1] : null;

    let longestStreak = 0;
    let currentStreak = 0;
    let running = 0;
    let previousDate = null;

    sortedDates.forEach((dateKey) => {
        const currentDate = parseDate(dateKey);
        if (previousDate && diffDays(currentDate, previousDate) === 1) {
            running += 1;
        } else {
            running = 1;
        }
        longestStreak = Math.max(longestStreak, running);
        previousDate = currentDate;
    });

    if (historySet.has(todayKey)) {
        let streakCount = 0;
        let day = parseDate(todayKey);
        while (historySet.has(formatDateKey(day))) {
            streakCount += 1;
            day = addDays(day, -1);
        }
        currentStreak = streakCount;
    }

    habit.longestStreak = longestStreak;
    habit.currentStreak = currentStreak;
    habit.today_status = historySet.has(todayKey) ? 'completed' : 'pending';
    habit.completionRate = calculateCompletionRate(habit);
}

function calculateCompletionRate(habit) {
    const todayKey = getTodayKey();
    const today = parseDate(todayKey);
    const createdAt = parseDate(habit.createdAt);
    const totalDays = Math.max(1, diffDays(today, createdAt) + 1);
    const completedCount = Array.isArray(habit.history) ? habit.history.length : 0;
    const rate = totalDays > 0 ? (completedCount / totalDays) * 100 : 0;
    return Number.isFinite(rate) ? Math.round(rate) : 0;
}

function updateStats() {
    const stats = getDashboardStats();
    if (statTotalHabits) statTotalHabits.textContent = stats.totalHabits;
    if (statCompletedToday) statCompletedToday.textContent = stats.completedToday;
    if (statLongestStreak) statLongestStreak.textContent = stats.longestStreak;
    if (statCompletionRate) statCompletionRate.textContent = `${stats.averageCompletionRate}%`;
    if (topStreakValue) topStreakValue.textContent = `${stats.currentBestStreak} days`;
    if (completedTodayValue) completedTodayValue.textContent = stats.completedToday;
    if (completionRateValue) completionRateValue.textContent = `${stats.averageCompletionRate}%`;
    if (averageCompletionValue) averageCompletionValue.textContent = `${stats.averageCompletionRate}%`;
    if (monthlyCompletionValue) monthlyCompletionValue.textContent = `${stats.monthlyCompletionRate}%`;
    if (bestCompletionDayValue) bestCompletionDayValue.textContent = stats.bestCompletionDay;
}

function getDashboardStats() {
    const todayKey = getTodayKey();
    const totalHabits = habits.length;
    const completedToday = habits.filter((habit) => habit.history.includes(todayKey)).length;
    const currentBestStreak = habits.reduce((max, habit) => Math.max(max, habit.currentStreak), 0);
    const longestStreak = habits.reduce((max, habit) => Math.max(max, habit.longestStreak), 0);
    const averageCompletionRate = totalHabits > 0
        ? Math.round(habits.reduce((sum, habit) => sum + (Number.isFinite(habit.completionRate) ? habit.completionRate : 0), 0) / totalHabits)
        : 0;
    const monthlyCompletionRate = calculateMonthlyCompletionRate();
    const bestCompletionDay = getBestCompletionDay();

    return {
        totalHabits,
        completedToday,
        currentBestStreak,
        longestStreak,
        averageCompletionRate,
        monthlyCompletionRate,
        bestCompletionDay
    };
}

function calculateMonthlyCompletionRate() {
    const todayKey = getTodayKey();
    const today = parseDate(todayKey);
    const monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
    let totalPossible = 0;
    let completed = 0;

    habits.forEach((habit) => {
        const createdAt = parseDate(habit.createdAt);
        if (createdAt > today) return;
        const rangeStart = createdAt > monthStart ? createdAt : monthStart;
        if (rangeStart > today) return;
        const days = diffDays(today, rangeStart) + 1;
        totalPossible += Math.max(0, days);
        habit.history.forEach((dateKey) => {
            if (dateKey >= formatDateKey(rangeStart) && dateKey <= todayKey) {
                completed += 1;
            }
        });
    });

    if (totalPossible === 0) return 0;
    return Math.round((completed / totalPossible) * 100);
}

function getBestCompletionDay() {
    const counts = {};
    habits.forEach((habit) => {
        habit.history.forEach((dateKey) => {
            counts[dateKey] = (counts[dateKey] || 0) + 1;
        });
    });
    const entries = Object.entries(counts);
    if (entries.length === 0) return '—';
    entries.sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]));
    return formatDate(entries[0][0]);
}

function renderHabits() {
    habitsList.innerHTML = '';
    console.log('renderHabits called. Current habit count:', habits.length);
    if (habits.length === 0) {
        emptyState.style.display = 'block';
        if (insightsSection) insightsSection.style.display = 'none';
        return;
    }
    emptyState.style.display = 'none';
    if (insightsSection) insightsSection.style.display = '';
    habits.forEach((habit) => habitsList.appendChild(createHabitCard(habit)));
}

function createHabitCard(habit) {
    const card = document.createElement('div');
    card.className = 'habit-card';
    card.id = `habit-${habit.id}`;
    const todayKey = getTodayKey();
    const completedToday = habit.history.includes(todayKey);
    const progress = Number.isFinite(habit.completionRate) ? habit.completionRate : 0;
    const statusClass = completedToday ? 'badge-completed' : 'badge-pending';
    const statusText = completedToday ? 'Completed Today' : 'Complete';

    card.innerHTML = `
        <div class="habit-card-header">
            <div class="habit-card-title-section">
                <div class="habit-color-dot" style="background-color: ${habit.color};"></div>
                <div>
                    <h3 class="habit-card-title">${escapeHtml(habit.name)}</h3>
                    ${habit.description ? `<p class="habit-card-description">${escapeHtml(habit.description)}</p>` : ''}
                </div>
            </div>
            <span class="habit-badge ${statusClass}">${statusText}</span>
        </div>
        <div class="habit-card-body">
            <div class="habit-stat">
                <div class="stat-row">
                    <span class="stat-label-small">Current Streak</span>
                    <span class="stat-value-small">${habit.currentStreak}</span>
                </div>
            </div>
            <div class="habit-stat">
                <div class="stat-row">
                    <span class="stat-label-small">Longest Streak</span>
                    <span class="stat-value-small">${habit.longestStreak}</span>
                </div>
            </div>
            <div class="habit-stat">
                <div class="stat-row">
                    <span class="stat-label-small">Completion Rate</span>
                    <span class="stat-value-small">${progress}%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: ${progress}%;"></div>
                </div>
            </div>
            <div class="habit-stat">
                <div class="stat-row">
                    <span class="stat-label-small">Category</span>
                    <span class="stat-value-small">${escapeHtml(habit.category)}</span>
                </div>
            </div>
            ${habit.lastCompletedDate ? `
            <div class="habit-stat">
                <div class="stat-row">
                    <span class="stat-label-small">Last Completed</span>
                    <span class="stat-value-small">${formatDate(habit.lastCompletedDate)}</span>
                </div>
            </div>
            ` : ''}
        </div>
        <div class="habit-card-footer">
            <button class="btn-complete ${completedToday ? 'completed' : ''}" ${completedToday ? 'disabled' : ''} onclick="handleCompleteHabit('${habit.id}')">
                ${completedToday ? 'Completed' : 'Complete'}
            </button>
            <button class="btn-edit" onclick="openEditModal('${habit.id}')">
                <i class="bi bi-pencil"></i>
            </button>
            <button class="btn-delete" onclick="openDeleteModal('${habit.id}')">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    return card;
}

function handleCreateHabit(e) {
    e.preventDefault();
    const habitName = newHabitName.value.trim();
    const category = newHabitCategory.value || 'General';
    const frequency = newHabitFrequency.value || 'daily';
    const description = newHabitDescription.value.trim();

    if (!habitName) {
        newHabitNameError.textContent = 'Habit name is required';
        showNotification('Please enter a habit name', 'error');
        return;
    }

    newHabitNameError.textContent = '';
    const newHabit = {
        id: generateId(),
        name: habitName,
        category,
        description,
        frequency,
        color: '#3B82F6',
        createdAt: getTodayKey(),
        history: [],
        currentStreak: 0,
        longestStreak: 0,
        completionRate: 0,
        lastCompletedDate: null,
        today_status: 'pending'
    };

    calcHabitStats(newHabit);
    habits.unshift(newHabit);
    saveHabitsToLocalStorage();
    renderHabits();
    updateStats();
    renderTrendChart();
    renderCalendar();
    newHabitForm.reset();
    showNotification('Habit created successfully!', 'success');
}

function handleSubmitHabit(e) {
    e.preventDefault();
    const habitName = document.getElementById('habitName').value.trim();
    const description = document.getElementById('habitDescription').value.trim();
    const category = document.getElementById('habitCategory').value;
    const color = document.getElementById('habitColor').value || '#3B82F6';

    if (!habitName) {
        showNotification('Please enter a habit name', 'error');
        return;
    }
    if (!currentEditingHabitId) {
        showNotification('No habit selected for editing', 'error');
        return;
    }

    const habit = habits.find((h) => h.id === currentEditingHabitId);
    if (!habit) return;
    habit.name = habitName;
    habit.description = description;
    habit.category = category;
    habit.color = color;
    calcHabitStats(habit);
    saveHabitsToLocalStorage();
    renderHabits();
    updateStats();
    renderTrendChart();
    renderCalendar();
    closeModal();
    showNotification('Habit updated successfully!', 'success');
}

function handleCompleteHabit(habitId) {
    const habit = habits.find((h) => h.id === habitId);
    if (!habit) return;
    const todayKey = getTodayKey();
    if (habit.history.includes(todayKey)) {
        showNotification('Habit already completed today.', 'warning');
        return;
    }
    habit.history.push(todayKey);
    habit.history = Array.from(new Set(habit.history)).sort();
    calcHabitStats(habit);
    saveHabitsToLocalStorage();
    renderHabits();
    updateStats();
    renderTrendChart();
    renderCalendar();
    renderDateDetails(todayKey);
    showNotification('Habit completed for today!', 'success');
}

function openEditModal(habitId) {
    const habit = habits.find((h) => h.id === habitId);
    if (!habit) return;
    currentEditingHabitId = habitId;
    document.getElementById('modalTitle').textContent = 'Edit Habit';
    document.getElementById('habitId').value = habitId;
    document.getElementById('habitName').value = habit.name;
    document.getElementById('habitDescription').value = habit.description || '';
    document.getElementById('habitCategory').value = habit.category;
    document.getElementById('habitColor').value = habit.color;
    colorPreview.style.backgroundColor = habit.color;
    habitModal.style.display = 'flex';
}

function closeModal() {
    if (habitForm) habitForm.reset();
    habitModal.style.display = 'none';
    currentEditingHabitId = null;
}

function openDeleteModal(habitId) {
    console.log('Delete clicked');
    const normalizedHabitId = String(habitId);
    console.log('Habit ID:', normalizedHabitId);
    const habit = habits.find((h) => h.id === normalizedHabitId);
    if (!habit) {
        console.warn('No habit found for delete ID:', normalizedHabitId, 'Current habits:', habits);
        return;
    }
    deleteHabitId = normalizedHabitId;

    // Defensive checks for modal elements
    const modalEl = document.getElementById('deleteModal');
    const nameEl = document.getElementById('deleteHabitName');
    if (!modalEl) {
        console.error('Delete modal element not found (id=deleteModal). Falling back to confirm dialog.');
        if (confirm('Delete this habit?')) {
            deleteHabit(normalizedHabitId);
        }
        return;
    }
    if (!nameEl) {
        console.error('Delete modal name element not found (id=deleteHabitName). Falling back to confirm dialog.');
        if (confirm('Delete this habit?')) {
            deleteHabit(normalizedHabitId);
        }
        return;
    }

    nameEl.textContent = escapeHtml(habit.name);
    modalEl.style.display = 'flex';
}

function closeDeleteModal() {
    deleteModal.style.display = 'none';
    deleteHabitId = null;
}

function deleteHabit(id) {
    if (!id) return;
    console.log('deleteHabit called for id:', id);
    console.log('Habits before delete:', habits);
    habits = habits.filter((habit) => String(habit.id) !== String(id));
    console.log('Habits after delete:', habits);
    saveHabitsToLocalStorage();
    renderHabits();
    updateStats();
    renderTrendChart();
    renderCalendar();
    renderDateDetails(selectedCalendarDate);
    closeDeleteModal();
    showNotification('Habit deleted successfully', 'success');
}

function confirmDelete() {
    if (!deleteHabitId) {
        console.warn('confirmDelete called with no deleteHabitId');
        return;
    }
    deleteHabit(deleteHabitId);
}

function renderTrendChart() {
    if (!monthlyChartCanvas) return;
    const today = parseDate(getTodayKey());
    const labels = [];
    const values = [];
    for (let offset = 13; offset >= 0; offset -= 1) {
        const date = addDays(today, -offset);
        const dateKey = formatDateKey(date);
        labels.push(formatDate(dateKey));
        values.push(habits.filter((habit) => habit.history.includes(dateKey)).length);
    }

    const config = {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Habits completed',
                data: values,
                borderColor: 'rgba(139, 92, 246, 0.95)',
                backgroundColor: 'rgba(139, 92, 246, 0.25)',
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: 'rgba(139, 92, 246, 1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#94A3B8' }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(148, 163, 184, 0.14)' },
                    ticks: { color: '#94A3B8', precision: 0 }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleColor: '#E2E8F0',
                    bodyColor: '#E2E8F0',
                    borderColor: 'rgba(148, 163, 184, 0.24)',
                    borderWidth: 1
                }
            }
        }
    };

    if (habitTrendChart) {
        habitTrendChart.data = config.data;
        habitTrendChart.update();
    } else {
        habitTrendChart = new Chart(monthlyChartCanvas, config);
    }
}

function renderCalendar() {
    const calendarGrid = document.getElementById('calendarGrid');
    if (!calendarGrid) return;

    const year = currentCalendarMonth.getFullYear();
    const month = currentCalendarMonth.getMonth();
    const monthStart = new Date(year, month, 1);
    const monthEnd = new Date(year, month + 1, 0);
    const startDay = monthStart.getDay();
    const daysInMonth = monthEnd.getDate();
    const todayKey = getTodayKey();
    const totalHabits = habits.length;

    calendarGrid.innerHTML = '';
    ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach((dayName) => {
        const header = document.createElement('div');
        header.className = 'calendar-day calendar-day-header';
        header.textContent = dayName;
        calendarGrid.appendChild(header);
    });

    for (let i = 0; i < startDay; i += 1) {
        const placeholder = document.createElement('div');
        placeholder.className = 'calendar-day calendar-day-placeholder';
        calendarGrid.appendChild(placeholder);
    }

    for (let day = 1; day <= daysInMonth; day += 1) {
        const dateObj = new Date(year, month, day);
        const dateKey = formatDateKey(dateObj);
        const completedCount = habits.filter((habit) => habit.history.includes(dateKey)).length;
        const isFuture = dateKey > todayKey;
        const cell = document.createElement('div');
        cell.className = 'calendar-day';

        if (dateKey === todayKey) {
            cell.classList.add('today');
        }

        if (isFuture) {
            cell.classList.add('future');
        } else if (totalHabits > 0 && completedCount === totalHabits) {
            cell.classList.add('past', 'green');
        } else if (completedCount > 0) {
            cell.classList.add('past', 'yellow');
        } else if (dateKey < todayKey) {
            cell.classList.add('past', 'red');
        }

        if (dateKey === selectedCalendarDate) {
            cell.classList.add('active');
        }

        cell.innerHTML = `
            <div class="calendar-day-number">${day}</div>
            <div class="calendar-day-meta">${completedCount}/${totalHabits}</div>
        `;

        cell.addEventListener('click', () => {
            selectedCalendarDate = dateKey;
            renderCalendar();
            renderDateDetails(dateKey);
        });
        calendarGrid.appendChild(cell);
    }
}

function changeCalendarMonth(offset) {
    currentCalendarMonth = new Date(currentCalendarMonth.getFullYear(), currentCalendarMonth.getMonth() + offset, 1);
    renderCalendar();
}

function goToToday() {
    currentCalendarMonth = parseDate(getTodayKey());
    selectedCalendarDate = getTodayKey();
    renderCalendar();
    renderDateDetails(selectedCalendarDate);
}

function renderDateDetails(dateKey) {
    const detailsTitle = document.getElementById('detailsDateTitle');
    const completedContainer = document.getElementById('completedList');
    const missedContainer = document.getElementById('missedList');
    const dailyRateDisplay = document.getElementById('dailyRateValue');

    if (!detailsTitle || !completedContainer || !missedContainer || !dailyRateDisplay) return;

    detailsTitle.textContent = `Details for ${formatLongDate(dateKey)}`;
    completedContainer.innerHTML = '';
    missedContainer.innerHTML = '';

    const activeHabits = habits.filter((habit) => habit.createdAt <= dateKey);
    const completed = activeHabits.filter((habit) => habit.history.includes(dateKey));
    const missed = activeHabits.filter((habit) => !habit.history.includes(dateKey));

    if (activeHabits.length === 0) {
        const listItem = document.createElement('li');
        listItem.textContent = 'No habits were active for this date';
        completedContainer.appendChild(listItem);
        const missedItem = document.createElement('li');
        missedItem.textContent = 'No habits were active for this date';
        missedContainer.appendChild(missedItem);
    } else {
        if (completed.length === 0) {
            const listItem = document.createElement('li');
            listItem.textContent = 'No completed habits';
            completedContainer.appendChild(listItem);
        } else {
            completed.forEach((habit) => {
                const listItem = document.createElement('li');
                listItem.textContent = habit.name;
                completedContainer.appendChild(listItem);
            });
        }

        if (missed.length === 0) {
            const listItem = document.createElement('li');
            listItem.textContent = 'No missed habits';
            missedContainer.appendChild(listItem);
        } else {
            missed.forEach((habit) => {
                const listItem = document.createElement('li');
                listItem.textContent = habit.name;
                missedContainer.appendChild(listItem);
            });
        }
    }

    const rate = activeHabits.length === 0 ? 0 : Math.round((completed.length / activeHabits.length) * 100);
    dailyRateDisplay.textContent = `${rate}%`;
}

function scrollToNewHabitForm() {
    const formSection = document.getElementById('createHabitCard');
    if (!formSection) return;
    formSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
    const focusInput = document.getElementById('newHabitName');
    if (focusInput) focusInput.focus();
}

function showNotification(message, type = 'info') {
    if (!notification) return;
    notification.textContent = message;
    notification.className = `notification ${type}`;
    notification.style.display = 'block';
    setTimeout(() => {
        notification.style.display = 'none';
    }, 3000);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, (m) => map[m]);
}
