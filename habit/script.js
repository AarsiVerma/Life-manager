document.addEventListener("DOMContentLoaded", function () {
    generateCalendar();
    loadHabits();
    setupChart();
});

// Generate calendar days
function generateCalendar() {
    const calendar = document.getElementById("calendar");
    calendar.innerHTML = "";
    const daysInMonth = 30;

    for (let i = 1; i <= daysInMonth; i++) {
        const day = document.createElement("div");
        day.className = "day";
        day.innerText = i;
        day.onclick = () => selectDate(i);
        calendar.appendChild(day);
    }
}

let selectedDate = null;

function selectDate(day) {
    selectedDate = day;
    const reminderBox = document.getElementById("reminders");
    reminderBox.innerHTML = `
        <h3>Reminders for Day ${day}</h3>
        <input type="text" id="reminderInput" placeholder="Enter reminder">
        <button onclick="addReminder()">Add Reminder</button>
        <ul id="reminderList"></ul>
    `;

    loadReminders(day);
}

function loadReminders(day) {
    fetch(`get_reminders.php?day=${day}`)
        .then(res => res.json())
        .then(data => {
            const list = document.getElementById("reminderList");
            list.innerHTML = "";
            data.forEach(item => {
                const li = document.createElement("li");
                li.textContent = item.reminder;
                list.appendChild(li);
            });
        })
        .catch(err => console.error("Error loading reminders:", err));
}

function addReminder() {
    const input = document.getElementById("reminderInput");
    const reminder = input.value.trim();
    if (!reminder || selectedDate === null) return;

    fetch("add_reminder.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ day: selectedDate, reminder })
    })
        .then(res => res.text())
        .then(() => {
            input.value = "";
            loadReminders(selectedDate);
            updateChart();
        })
        .catch(err => console.error("Error adding reminder:", err));
}

function loadHabits() {
    fetch("get_habits.php")
        .then(res => res.json())
        .then(data => {
            const list = document.getElementById("habit-list");
            list.innerHTML = "";
            data.forEach(habit => {
                const li = document.createElement("li");
                li.textContent = habit.name;
                list.appendChild(li);
            });
        })
        .catch(err => console.error("Error loading habits:", err));
}

function addHabit() {
    const input = document.getElementById("habitInput");
    const name = input.value.trim();
    if (!name) return;

    fetch("add_habit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name })
    })
        .then(res => res.text())
        .then(() => {
            input.value = "";
            loadHabits();
            updateChart();
        })
        .catch(err => console.error("Error adding habit:", err));
}

let chart;

function setupChart() {
    const ctx = document.getElementById("activityChart").getContext("2d");
    chart = new Chart(ctx, {
        type: "pie",
        data: {
            labels: ["Reminders", "Habits"],
            datasets: [{
                data: [0, 0],
                backgroundColor: ["#ff6384", "#36a2eb"]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: {
                            size: 12
                        }
                    }
                }
            }
        }
    });

    updateChart();
}

function updateChart() {
    Promise.all([
        fetch("get_reminders.php?all=true").then(res => res.json()),
        fetch("get_habits.php").then(res => res.json())
    ])
        .then(([reminders, habits]) => {
            chart.data.datasets[0].data = [reminders.length, habits.length];
            chart.update();
        })
        .catch(err => console.error("Error updating chart:", err));
}
