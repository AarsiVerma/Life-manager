<?php
session_start();
require '../database/db.php';

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $date_of_birth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    // Check if username or email already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $error = "Username or email already taken. Please choose different ones.";
    } else {
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, phone_number, date_of_birth, gender) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("Error: " . $conn->error);
        }
        $stmt->bind_param("sssssss", $username, $password, $email, $full_name, $phone_number, $date_of_birth, $gender);

        if ($stmt->execute()) {
            header("Location: login.php");
            exit();
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Life Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script src="../assets/js/theme.js"></script>
    <style>
        .panel-container {
            animation: slideFromRight 0.7s ease-out forwards;
        }
        
        .form-container {
            animation: fadeIn 0.7s ease-out forwards;
        }
        
        @keyframes slideFromRight {
            0% {
                opacity: 0;
                transform: translateX(100px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeIn {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Smooth transitions for all interactive elements */
        a, button, input, select {
            transition: all 0.3s ease;
        }
    </style>
</head>

<body class="bg-gray-50 dark:bg-gray-900">
    <div class="flex min-h-screen overflow-hidden">
        <!-- Left Panel -->
        <div class="w-1/2 p-12 flex flex-col justify-center items-center form-container">
            <div class="w-full max-w-md">
                <h2 class="text-3xl font-bold text-center text-gray-800 dark:text-white mb-6">Create Account</h2>
                
                <!-- Social Login -->
                <div class="flex justify-center space-x-4 mb-6">
                    <a href="#" class="w-10 h-10 rounded-full border border-gray-300 dark:border-gray-600 flex items-center justify-center hover:border-indigo-600 dark:hover:border-indigo-400">
                        <i class="fab fa-facebook-f text-gray-600 dark:text-gray-400"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full border border-gray-300 dark:border-gray-600 flex items-center justify-center hover:border-indigo-600 dark:hover:border-indigo-400">
                        <i class="fab fa-google text-gray-600 dark:text-gray-400"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full border border-gray-300 dark:border-gray-600 flex items-center justify-center hover:border-indigo-600 dark:hover:border-indigo-400">
                        <i class="fab fa-linkedin-in text-gray-600 dark:text-gray-400"></i>
                    </a>
                </div>

                <?php if (isset($error)) echo "<p class='text-red-500 text-center mb-4 p-3 bg-red-50 dark:bg-red-900/30 rounded-lg'>$error</p>"; ?>

                <form method="POST" action="register.php" class="space-y-4">
                    <input type="text" name="full_name" required 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400
                        placeholder-gray-500 dark:placeholder-gray-400"
                        placeholder="Full Name">

                    <input type="email" name="email" required 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400
                        placeholder-gray-500 dark:placeholder-gray-400"
                        placeholder="Email">

                    <input type="text" name="username" required 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400
                        placeholder-gray-500 dark:placeholder-gray-400"
                        placeholder="Username">

                    <input type="tel" name="phone_number" 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400
                        placeholder-gray-500 dark:placeholder-gray-400"
                        placeholder="Phone Number">

                    <input type="date" name="date_of_birth" 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400">

                    <select name="gender" 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400">
                        <option value="">Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>

                    <input type="password" name="password" required 
                        class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-lg 
                        text-gray-900 dark:text-white
                        border border-gray-300 dark:border-gray-600
                        focus:ring-2 focus:ring-indigo-500 dark:focus:ring-indigo-400
                        placeholder-gray-500 dark:placeholder-gray-400"
                        placeholder="Password">

                    <button type="submit" 
                        class="w-full py-3 bg-gradient-to-r from-indigo-600 to-purple-600 
                        text-white rounded-lg font-medium 
                        hover:opacity-90 transition-opacity duration-300">
                        SIGN UP
                    </button>
                </form>

                <p class="mt-6 text-center text-gray-600 dark:text-gray-400">
                    Already have an account? 
                    <a href="login.php" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors duration-300">
                        Login
                    </a>
                </p>
            </div>
        </div>

        <!-- Right Panel -->
        <div class="w-1/2 bg-gradient-to-br from-indigo-600 to-purple-600 dark:from-indigo-800 dark:to-purple-900 p-12 flex flex-col justify-center items-center text-white panel-container">
            <h1 class="text-4xl font-bold mb-4">One of Us?</h1>
            <p class="text-center text-white/80 mb-8">Sign in and continue your journey with us!</p>
            <a href="login.php" 
                class="px-12 py-3 border-2 border-white rounded-full 
                hover:bg-white hover:text-indigo-600 
                transition-all duration-300">
                SIGN IN
            </a>
        </div>
    </div>

    <!-- Theme Toggle Button -->
    <button onclick="toggleTheme()" class="fixed top-4 right-4 p-2 rounded-lg bg-white/80 dark:bg-gray-800/80 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-lg">
        <svg class="w-6 h-6 hidden dark:block text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
        </svg>
        <svg class="w-6 h-6 block dark:hidden text-gray-800" fill="currentColor" viewBox="0 0 20 20">
            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
        </svg>
    </button>
</body>

</html>