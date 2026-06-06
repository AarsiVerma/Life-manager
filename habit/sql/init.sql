/* =====================
   📁 /sql/init.sql
   ===================== */

-- USERS TABLE (optional for login)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    password VARCHAR(255)
);

-- REMINDERS TABLE
CREATE TABLE reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    date DATE,
    title VARCHAR(255),
    note TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- HABITS TABLE
CREATE TABLE habits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    habit_name VARCHAR(100),
    start_date DATE
);

-- HABIT LOGS TABLE
CREATE TABLE habit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    habit_id INT,
    date DATE,
    status BOOLEAN,
    FOREIGN KEY (habit_id) REFERENCES habits(id)
);

/* =====================
   📁 db.php
   ===================== */