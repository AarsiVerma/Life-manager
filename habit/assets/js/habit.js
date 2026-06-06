document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.habit-complete-toggle').forEach((checkbox) => {
        checkbox.addEventListener('change', handleCompletionToggle);
    });

    document.querySelectorAll('.habit-delete-form').forEach((form) => {
        form.addEventListener('submit', function (event) {
            const habitName = this.dataset.habitName || 'this habit';
            if (!confirm(`Are you sure you want to delete ${habitName}?`)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.calendar-cell.clickable').forEach((cell) => {
        cell.addEventListener('click', handleCalendarCellClick);
    });

    initWeeklyChart();
});

function handleCompletionToggle(event) {
    const checkbox = event.target;
    const habitId = checkbox.dataset.habitId;
    const date = checkbox.dataset.date;
    const status = checkbox.checked ? 1 : 0;

    checkbox.disabled = true;

    fetch('api/log.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ habit_id: habitId, date: date, status: status })
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.error || 'Unable to update habit status.');
                checkbox.checked = !checkbox.checked;
            }
        })
        .catch(() => {
            alert('Unable to update habit status. Please try again.');
            checkbox.checked = !checkbox.checked;
        })
        .finally(() => {
            checkbox.disabled = false;
        });
}

function handleCalendarCellClick(event) {
    const cell = event.currentTarget;
    // toggle visual selection to match todo calendar behavior
    document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
    cell.classList.add('selected');
    const date = cell.dataset.date;
    const completed = Number(cell.dataset.completed || 0);
    const tracked = Number(cell.dataset.tracked || 0);
    const names = JSON.parse(cell.dataset.completedNames || '[]');

    const label = document.getElementById('selectedDateLabel');
    const status = document.getElementById('selectedDateStatus');
    const info = document.getElementById('selectedDateInfo');
    const completedCount = document.getElementById('dayCompletedCount');
    const trackedCount = document.getElementById('dayTrackedCount');

    const dateObj = new Date(date);
    label.textContent = dateObj.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' });
    completedCount.textContent = completed;
    trackedCount.textContent = tracked;

    if (tracked === 0) {
        status.textContent = 'No habits scheduled';
        status.className = 'status-pill neutral';
        info.textContent = 'No habits were active on this date.';
    } else if (completed === tracked) {
        status.textContent = 'All complete';
        status.className = 'status-pill complete';
        info.textContent = `Completed habits: ${names.join(', ')}`;
    } else if (completed > 0) {
        status.textContent = 'Partially complete';
        status.className = 'status-pill warning';
        info.textContent = `Completed habits: ${names.join(', ')}`;
    } else {
        status.textContent = 'Not completed';
        status.className = 'status-pill missed';
        info.textContent = 'No habits were completed on this date.';
    }
}

function initWeeklyChart() {
    const canvas = document.getElementById('weeklyChart');
    if (!canvas || !window.weeklyLabels || !window.weeklyRatios) {
        return;
    }
    canvas.style.height = '260px';
    canvas.style.width = '100%';
    canvas.height = 260;
    canvas.width = canvas.clientWidth;
    const ctx = canvas.getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: window.weeklyLabels,
            datasets: [{
                label: 'Completion %',
                data: window.weeklyRatios,
                backgroundColor: 'rgba(37, 99, 235, 0.7)',
                borderColor: 'rgba(37, 99, 235, 1)',
                borderWidth: 1,
                borderRadius: 12,
                maxBarThickness: 32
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
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.2)'
                    }
                },
                x: {
                    grid: { display: false }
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
