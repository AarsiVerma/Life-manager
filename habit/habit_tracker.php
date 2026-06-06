<?php
include 'db.php';

session_start();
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

// Handle add habit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['habit_name'])) {
    $habit_name = $_POST['habit_name'];
    $start_date = date('Y-m-d');

    $stmt = $pdo->prepare("INSERT INTO habits (user_id, habit_name, start_date) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $habit_name, $start_date]);
    echo "Habit added.";
    exit;
}

// Handle log update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['habit_id'], $_POST['date'], $_POST['status'])) {
    $habit_id = $_POST['habit_id'];
    $date = $_POST['date'];
    $status = $_POST['status'] ? 1 : 0;

    // Check if log exists
    $check = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id = ? AND date = ?");
    $check->execute([$habit_id, $date]);

    if ($check->rowCount() > 0) {
        $stmt = $pdo->prepare("UPDATE habit_logs SET status = ? WHERE habit_id = ? AND date = ?");
        $stmt->execute([$status, $habit_id, $date]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO habit_logs (habit_id, date, status) VALUES (?, ?, ?)");
        $stmt->execute([$habit_id, $date, $status]);
    }
    echo "Habit updated.";
    exit;
}

// Fetch habits and logs for today
$today = date('Y-m-d');
$habits = $pdo->prepare("SELECT * FROM habits WHERE user_id = ?");
$habits->execute([$user_id]);
$habits = $habits->fetchAll();

$logs = $pdo->prepare("SELECT * FROM habit_logs WHERE date = ?");
$logs->execute([$today]);
$logs = $logs->fetchAll(PDO::FETCH_UNIQUE);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Habit Tracker</title>
    <link rel="stylesheet" href="style.css">
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body>
    <h2 class="page-heading">Habit Tracker - <?php echo $today; ?></h2>

    <form method="POST">
        <input name="habit_name" placeholder="New habit name" required>
        <button type="submit">Add Habit</button>
    </form>

    <ul>
        <?php foreach ($habits as $habit): 
            $status = isset($logs[$habit['id']]) ? $logs[$habit['id']]['status'] : 0;
        ?>
            <li>
                <form method="POST" style="display: inline-block;">
                    <input type="hidden" name="habit_id" value="<?= $habit['id'] ?>">
                    <input type="hidden" name="date" value="<?= $today ?>">
                    <label>
                        <input type="checkbox" name="status" value="1" <?= $status ? 'checked' : '' ?> onchange="this.form.submit()">
                        <?= htmlspecialchars($habit['habit_name']) ?>
                    </label>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <a href="index.php">← Back to Calendar</a>
</body>
</html>
