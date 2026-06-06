<?php
/**
 * HabitManager - Business logic for habit tracking
 * Handles all habit operations, streak calculations, and statistics
 */
class HabitManager {
    private $pdo;
    private $user_id;

    public function __construct($pdo, $user_id) {
        $this->pdo = $pdo;
        $this->user_id = (int)$user_id;
    }

    /**
     * Create a new habit
     */
    public function createHabit($habit_name, $description = '', $category = 'General', $color = '#3B82F6', $frequency = 'daily') {
        try {
            error_log("HabitManager::createHabit - user_id: {$this->user_id}, habit_name: {$habit_name}, frequency: {$frequency}");
            
            $stmt = $this->pdo->prepare("
                INSERT INTO habits (user_id, habit_name, description, category, color, frequency, start_date)
                VALUES (?, ?, ?, ?, ?, ?, CURDATE())
            ");
            
            $execute_result = $stmt->execute([$this->user_id, $habit_name, $description, $category, $color, $frequency]);
            error_log("Execute result: " . ($execute_result ? 'true' : 'false'));
            
            $habit_id = $this->pdo->lastInsertId();
            error_log("Created habit with ID: {$habit_id}");

            // Create streak record
            $stmt = $this->pdo->prepare("
                INSERT INTO habit_streaks (habit_id, current_streak, longest_streak, streak_start_date)
                VALUES (?, 0, 0, CURDATE())
            ");
            $stmt->execute([$habit_id]);

            return ['success' => true, 'habit_id' => $habit_id];
        } catch (PDOException $e) {
            error_log("PDOException in createHabit: " . $e->getMessage());
            error_log("Error code: " . $e->getCode());
            error_log("Error trace: " . $e->getTraceAsString());
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        } catch (Exception $e) {
            error_log("General Exception in createHabit: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Get all habits for the user with statistics
     */
    public function getAllHabits($active_only = true) {
        try {
            $query = "
                SELECT 
                    h.id, 
                    h.habit_name, 
                    h.description, 
                    h.category, 
                    h.color, 
                    h.frequency,
                    h.start_date,
                    h.is_active,
                    h.created_at,
                    COALESCE(hs.current_streak, 0) as current_streak,
                    COALESCE(hs.longest_streak, 0) as longest_streak,
                    hs.last_completed_date,
                    (SELECT COUNT(*) FROM habit_logs WHERE habit_id = h.id AND status = 1) as total_completed,
                    (SELECT COUNT(*) FROM habit_logs WHERE habit_id = h.id) as total_logs,
                    CASE WHEN (SELECT status FROM habit_logs WHERE habit_id = h.id AND log_date = CURDATE()) = 1 
                         THEN 'completed' 
                         WHEN (SELECT status FROM habit_logs WHERE habit_id = h.id AND log_date = CURDATE()) = 0 
                         THEN 'missed' 
                         ELSE 'pending' 
                    END as today_status
                FROM habits h
                LEFT JOIN habit_streaks hs ON h.id = hs.habit_id
                WHERE h.user_id = ?
            ";

            if ($active_only) {
                $query .= " AND h.is_active = 1";
            }

            $query .= " ORDER BY h.created_at DESC";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$this->user_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get a single habit with full details
     */
    public function getHabit($habit_id) {
        try {
            error_log("getHabit called with habit_id: {$habit_id}, user_id: {$this->user_id}");
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    h.id,
                    h.habit_name,
                    h.description,
                    h.category,
                    h.color,
                    h.frequency,
                    h.start_date,
                    h.is_active,
                    h.created_at,
                    h.updated_at,
                    COALESCE(hs.current_streak, 0) as current_streak,
                    COALESCE(hs.longest_streak, 0) as longest_streak,
                    hs.last_completed_date,
                    COALESCE((SELECT COUNT(*) FROM habit_logs WHERE habit_id = h.id AND status = 1), 0) as total_completed,
                    COALESCE((SELECT COUNT(*) FROM habit_logs WHERE habit_id = h.id), 0) as total_logs,
                    COALESCE((SELECT 
                        CASE 
                            WHEN status = 1 THEN 'completed' 
                            WHEN status = 0 THEN 'missed' 
                            ELSE 'pending'
                        END
                    FROM habit_logs WHERE habit_id = h.id AND log_date = CURDATE() LIMIT 1), 'pending') as today_status
                FROM habits h
                LEFT JOIN habit_streaks hs ON h.id = hs.habit_id
                WHERE h.id = ? AND h.user_id = ?
            ");
            $stmt->execute([(int)$habit_id, (int)$this->user_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            error_log("getHabit result: " . json_encode($result));
            return $result;
        } catch (PDOException $e) {
            error_log("getHabit PDOException: " . $e->getMessage());
            error_log("Error trace: " . $e->getTraceAsString());
            return null;
        } catch (Exception $e) {
            error_log("getHabit General Exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update habit details
     */
    public function updateHabit($habit_id, $habit_name, $description = '', $category = 'General', $color = '#3B82F6') {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE habits 
                SET habit_name = ?, description = ?, category = ?, color = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$habit_name, $description, $category, $color, $habit_id, $this->user_id]);
            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Toggle habit active/inactive status
     */
    public function toggleHabit($habit_id) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE habits 
                SET is_active = !is_active
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$habit_id, $this->user_id]);
            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a habit and all associated logs
     */
    public function deleteHabit($habit_id) {
        try {
            $this->pdo->beginTransaction();

            // Delete logs
            $stmt = $this->pdo->prepare("DELETE FROM habit_logs WHERE habit_id = ?");
            $stmt->execute([$habit_id]);

            // Delete streak
            $stmt = $this->pdo->prepare("DELETE FROM habit_streaks WHERE habit_id = ?");
            $stmt->execute([$habit_id]);

            // Delete habit
            $stmt = $this->pdo->prepare("DELETE FROM habits WHERE id = ? AND user_id = ?");
            $stmt->execute([$habit_id, $this->user_id]);

            $this->pdo->commit();
            return ['success' => true];
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Log a habit completion
     */
    public function logCompletion($habit_id, $date = null, $status = true) {
        if ($date === null) {
            $date = date('Y-m-d');
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO habit_logs (habit_id, log_date, status, completed_at)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    status = VALUES(status),
                    completed_at = VALUES(completed_at)
            ");

            $completed_at = $status ? date('Y-m-d H:i:s') : NULL;
            $stmt->execute([$habit_id, $date, $status ? 1 : 0, $completed_at]);

            // Update streak
            $this->updateStreak($habit_id);

            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Calculate and update streak for a habit
     */
    private function updateStreak($habit_id) {
        try {
            // Get all completed dates ordered by date
            $stmt = $this->pdo->prepare("
                SELECT log_date FROM habit_logs 
                WHERE habit_id = ? AND status = 1 
                ORDER BY log_date DESC
            ");
            $stmt->execute([$habit_id]);
            $completed_dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($completed_dates)) {
                $this->pdo->prepare("UPDATE habit_streaks SET current_streak = 0, longest_streak = 0, streak_start_date = NULL WHERE habit_id = ?")->execute([$habit_id]);
                return;
            }

            // Calculate current streak
            $current_streak = 0;
            $today = new DateTime();
            $yesterday = clone $today;
            $yesterday->modify('-1 day');

            $last_completed = new DateTime($completed_dates[0]);
            $last_completed_formatted = $last_completed->format('Y-m-d');

            // Check if last completion was today or yesterday
            if ($last_completed_formatted === $today->format('Y-m-d') || $last_completed_formatted === $yesterday->format('Y-m-d')) {
                $current_streak = 1;
                $current_date = clone $last_completed;
                $current_date->modify('-1 day');

                // Count consecutive days
                foreach ($completed_dates as $date) {
                    $log_date = new DateTime($date);
                    if ($log_date->format('Y-m-d') === $current_date->format('Y-m-d')) {
                        $current_streak++;
                        $current_date->modify('-1 day');
                    } else {
                        break;
                    }
                }
            }

            // Calculate longest streak
            $longest_streak = 1;
            $temp_streak = 1;
            $prev_date = new DateTime($completed_dates[0]);

            for ($i = 1; $i < count($completed_dates); $i++) {
                $current = new DateTime($completed_dates[$i]);
                $current->modify('+1 day');

                if ($current->format('Y-m-d') === $prev_date->format('Y-m-d')) {
                    $temp_streak++;
                } else {
                    $longest_streak = max($longest_streak, $temp_streak);
                    $temp_streak = 1;
                }
                $prev_date = $current;
                $prev_date->modify('-1 day');
            }
            $longest_streak = max($longest_streak, $temp_streak);

            // Get streak start date
            $streak_start_date = new DateTime($completed_dates[0]);
            $streak_start_date->modify('-' . ($current_streak - 1) . ' days');

            // Update database
            $stmt = $this->pdo->prepare("
                UPDATE habit_streaks 
                SET current_streak = ?, longest_streak = ?, streak_start_date = ?, last_completed_date = ?
                WHERE habit_id = ?
            ");
            $stmt->execute([$current_streak, $longest_streak, $streak_start_date->format('Y-m-d'), $completed_dates[0], $habit_id]);

        } catch (Exception $e) {
            // Log error silently
        }
    }

    /**
     * Get completion status for a specific date
     */
    public function getCompletionStatus($habit_id, $date) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT status FROM habit_logs 
                WHERE habit_id = ? AND log_date = ?
            ");
            $stmt->execute([$habit_id, $date]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? (bool)$result['status'] : null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get all logs for a habit in a month
     */
    public function getMonthlyLogs($habit_id, $year, $month) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT log_date, status 
                FROM habit_logs 
                WHERE habit_id = ? AND YEAR(log_date) = ? AND MONTH(log_date) = ?
                ORDER BY log_date
            ");
            $stmt->execute([$habit_id, $year, $month]);
            $logs = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
                $logs[$log['log_date']] = (bool)$log['status'];
            }
            return $logs;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        try {
            $today = date('Y-m-d');

            // Total habits
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM habits WHERE user_id = ? AND is_active = 1");
            $stmt->execute([$this->user_id]);
            $total_habits = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Completed today
            $stmt = $this->pdo->prepare("
                SELECT COUNT(DISTINCT habit_id) as count 
                FROM habit_logs hl
                JOIN habits h ON hl.habit_id = h.id
                WHERE h.user_id = ? AND hl.log_date = ? AND hl.status = 1
            ");
            $stmt->execute([$this->user_id, $today]);
            $completed_today = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Longest streak (across all habits)
            $stmt = $this->pdo->prepare("
                SELECT MAX(longest_streak) as max_streak 
                FROM habit_streaks hs
                JOIN habits h ON hs.habit_id = h.id
                WHERE h.user_id = ?
            ");
            $stmt->execute([$this->user_id]);
            $longest_streak = $stmt->fetch(PDO::FETCH_ASSOC)['max_streak'] ?? 0;

            // Overall completion rate
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as completed
                FROM habit_logs hl
                JOIN habits h ON hl.habit_id = h.id
                WHERE h.user_id = ? AND hl.log_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute([$this->user_id]);
            $completion = $stmt->fetch(PDO::FETCH_ASSOC);
            $completion_rate = $completion['total'] > 0 ? round(($completion['completed'] / $completion['total']) * 100) : 0;

            return [
                'total_habits' => $total_habits,
                'completed_today' => $completed_today,
                'longest_streak' => (int)$longest_streak,
                'completion_rate' => $completion_rate
            ];
        } catch (PDOException $e) {
            return [
                'total_habits' => 0,
                'completed_today' => 0,
                'longest_streak' => 0,
                'completion_rate' => 0
            ];
        }
    }

    /**
     * Get completion trend over the last N days
     */
    public function getCompletionTrend($days = 14) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT DATE_FORMAT(hl.log_date, '%Y-%m-%d') as day,
                       SUM(CASE WHEN hl.status = 1 THEN 1 ELSE 0 END) as completed
                FROM habit_logs hl
                JOIN habits h ON hl.habit_id = h.id
                WHERE h.user_id = ? AND hl.log_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                GROUP BY day
                ORDER BY day ASC
            ");
            $stmt->execute([$this->user_id, $days]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $trend = [];
            $periodStart = new DateTime('-' . ($days - 1) . ' days');
            $periodEnd = new DateTime('+1 day');
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($periodStart, $interval, $periodEnd);

            foreach ($period as $date) {
                $trend[$date->format('Y-m-d')] = 0;
            }

            foreach ($rows as $row) {
                $trend[$row['day']] = (int)$row['completed'];
            }

            return $trend;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get progress percentage for a habit (last 30 days)
     */
    public function getHabitProgress($habit_id, $days = 30) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as completed
                FROM habit_logs
                WHERE habit_id = ? AND log_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            ");
            $stmt->execute([$habit_id, $days]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result['total'] == 0) {
                return 0;
            }

            return round(($result['completed'] / $result['total']) * 100);
        } catch (PDOException $e) {
            return 0;
        }
    }
}
?>
