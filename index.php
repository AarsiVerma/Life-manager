<?php
session_start();
require_once 'database/db.php';

$isLoggedIn = false;
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $user_check = $conn->query("SELECT id FROM users WHERE id = $user_id");
    if ($user_check && $user_check->num_rows > 0) {
        $isLoggedIn = true;
    } else {
        session_destroy();
        $_SESSION = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Life Manager - Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const savedTheme = localStorage.getItem("theme");
            if (savedTheme) {
                document.documentElement.classList.toggle('dark', savedTheme === "dark");
            } else {
                const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
                document.documentElement.classList.toggle('dark', prefersDark);
            }
        });

        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            const isDarkMode = document.documentElement.classList.contains("dark");
            localStorage.setItem("theme", isDarkMode ? "dark" : "light");
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>

<body class="bg-gradient-to-br from-gray-100 to-indigo-50 dark:from-gray-900 dark:to-gray-800 transition-all duration-500">

    <!-- Navbar -->
    <nav class="bg-white dark:bg-gray-900 shadow-md p-4 flex justify-between items-center fixed w-full top-0 z-50 transition-all duration-300">
        <div class="text-2xl font-bold text-indigo-600 dark:text-white flex items-center transition-colors duration-300">
            <i class="fas fa-life-ring text-3xl mr-2 hover:rotate-12 transition-transform duration-300"></i> Life Manager
        </div>
        <div class="flex items-center gap-4">
            <button onclick="toggleDarkMode()" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-all duration-300 hover:scale-105">
                <i class="fas fa-moon"></i> / <i class="fas fa-sun"></i>
            </button>
            <?php if ($isLoggedIn): ?>
                <a href="auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition-all duration-300 hover:scale-105">Logout</a>
            <?php else: ?>
                <a href="auth/login.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition-all duration-300 hover:scale-105">Login</a>
                <a href="auth/register.php" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition-all duration-300 hover:scale-105">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="relative h-[700px] flex items-center justify-center text-center text-white mt-16">
        <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('assets/images/hero-bg.jpg'); filter: brightness(50%);"></div>
        <div class="relative z-10 animate-fade-in">
            <h1 class="text-6xl font-extrabold drop-shadow-lg transition-all duration-500 dark:text-yellow-400">Manage Your Life, Effortlessly</h1>
            <p class="mt-4 text-lg drop-shadow-md transition-all duration-500 dark:text-gray-300">Track your expenses, plan your tasks, and monitor your health in one place.</p>
            <a href="<?= $isLoggedIn ? '#features' : 'auth/register.php' ?>" class="mt-6 inline-block bg-white text-indigo-600 px-6 py-3 rounded-lg text-lg font-semibold shadow-lg hover:bg-indigo-100 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600 transition duration-300">
                Get Started
            </a>
        </div>
    </header>

    <!-- Features Section -->
    <section id="features" class="px-6 md:px-20 py-16 grid grid-cols-1 md:grid-cols-3 gap-10 text-center">
        <!-- Money Manager -->
        <a href="Money_manager/index.php">
            <div class="relative bg-white dark:bg-gray-800 p-12 rounded-3xl shadow-xl border-4 border-transparent bg-opacity-80 backdrop-blur-lg hover:border-indigo-500 transition-all duration-500 hover:scale-105">
                <div class="absolute -top-10 left-1/2 transform -translate-x-1/2 w-24 h-24 flex items-center justify-center text-indigo-600 dark:text-indigo-300 text-5xl shadow-lg rounded-full bg-white dark:bg-gray-700 transition">
                    <i class="fas fa-wallet"></i>
                </div>
                <h3 class="mt-16 text-3xl font-bold text-gray-800 dark:text-white">💰 Money Manager</h3>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Track your income & expenses effortlessly.</p>
            </div>
        </a>
        <!-- To-Do List -->
        <a href="todo/index.php">
            <div class="relative bg-white dark:bg-gray-800 p-12 rounded-3xl shadow-xl border-4 border-transparent bg-opacity-80 backdrop-blur-lg hover:border-emerald-500 transition-all duration-500 hover:scale-105">
                <div class="absolute -top-10 left-1/2 transform -translate-x-1/2 w-24 h-24 flex items-center justify-center text-emerald-600 dark:text-emerald-300 text-5xl shadow-lg rounded-full bg-white dark:bg-gray-700 transition">
                    <i class="fas fa-list-check"></i>
                </div>
                <h3 class="mt-16 text-3xl font-bold text-gray-800 dark:text-white">📋 To-Do List</h3>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Stay organized and boost productivity.</p>
            </div>
        </a>

        <!-- Habit Tracker -->
        <a href="habit/index.php">
            <div class="relative bg-white dark:bg-gray-800 p-12 rounded-3xl shadow-xl border-4 border-transparent bg-opacity-80 backdrop-blur-lg hover:border-pink-500 transition-all duration-500 hover:scale-105">
            <div class="absolute -top-10 left-1/2 transform -translate-x-1/2 w-24 h-24 flex items-center justify-center text-pink-600 dark:text-pink-300 text-5xl shadow-lg rounded-full bg-white dark:bg-gray-700 transition">
                <i class="fas fa-heartbeat"></i>
            </div>
            <h3 class="mt-16 text-3xl font-bold text-gray-800 dark:text-white">Habit Tracker</h3>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Turn intentions into actions</p>
            </div>
        </a>
    </section>

    <!-- Footer -->
    <footer class="text-center py-6 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 shadow-md">
        &copy; <?= date('Y'); ?> Life Manager. All rights reserved.
    </footer>

</body>

</html>