<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Get the student's class and details
$classStmt = $pdo->prepare("
    SELECT sp.class, sp.full_name, sp.student_id
    FROM student_profiles sp
    WHERE sp.user_id = ?
");
$classStmt->execute([$_SESSION['user_id']]);
$student = $classStmt->fetch();

if (!$student) {
    echo "Student profile not found.";
    exit();
}

$studentClass = $student['class'];
$studentName = $student['full_name'];

// Fetch schedule entries where the student is in the same class
$scheduleStmt = $pdo->prepare("
    SELECT 
        s.subject_name AS subject,
        tp.full_name AS teacher,
        s.room,
        s.start_time,
        s.end_time,
        s.day_of_week
    FROM schedules s
    JOIN student_profiles sp ON s.student_id = sp.user_id
    JOIN teacher_profiles tp ON s.teacher_id = tp.user_id
    WHERE sp.class = ?
    ORDER BY FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), s.start_time
");
$scheduleStmt->execute([$studentClass]);
$schedule = $scheduleStmt->fetchAll();

// Group schedule by day
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$scheduleByDay = [];
foreach ($days as $day) {
    $scheduleByDay[$day] = array_filter($schedule, function($item) use ($day) {
        return $item['day_of_week'] == $day;
    });
}

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule - Maluti Primary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">Maluti<span>Primary</span></div>
                <div class="school-name">School Management System</div>
            </div>
            
            <div class="sidebar-user">
                <div class="user-avatar">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="user-name"><?= htmlspecialchars($studentName ?? $_SESSION['username']) ?></div>
                <div class="user-role">Student</div>
                <div class="user-class">Class: <?= htmlspecialchars($studentClass) ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="student_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_profile.php">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </div>
                <div class="nav-item active">
                    <a href="view_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>My Schedule</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_exams.php">
                        <i class="fas fa-pen-alt"></i>
                        <span>My Exams</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_results.php">
                        <i class="fas fa-chart-line"></i>
                        <span>My Results</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                    </a>
                </div>
                <div class="nav-item logout">
                    <a href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <h1><i class="fas fa-calendar-alt"></i> My Class Schedule</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Schedule Info Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-value"><?= htmlspecialchars($studentClass) ?></div>
                    <div class="stat-label">Your Class</div>
                    <div class="stat-change">
                        <i class="fas fa-users"></i> Class Schedule
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-value"><?= count($schedule) ?></div>
                    <div class="stat-label">Total Classes</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-week"></i> Weekly sessions
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?= date('l') ?></div>
                    <div class="stat-label">Today</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-day"></i> <?= date('d M Y') ?>
                    </div>
                </div>
            </div>

            <!-- Weekly Schedule Tabs -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-calendar-week"></i> Weekly Schedule</h3>
                    <i class="fas fa-clock"></i>
                </div>

                <?php if (count($schedule) > 0): ?>
                    <!-- Day Navigation -->
                    <div class="day-nav">
                        <?php foreach ($days as $day): ?>
                            <button class="day-btn <?= $day == 'Monday' ? 'active' : '' ?>" onclick="showDay('<?= $day ?>')">
                                <i class="fas fa-calendar-day"></i> <?= $day ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Schedule by Day -->
                    <?php foreach ($days as $day): ?>
                        <div id="day-<?= $day ?>" class="day-schedule" style="display: <?= $day == 'Monday' ? 'block' : 'none' ?>;">
                            <h4 class="day-title"><i class="fas fa-calendar-day"></i> <?= $day ?> Schedule</h4>
                            
                            <?php if (count($scheduleByDay[$day]) > 0): ?>
                                <div class="table-wrapper">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th><i class="fas fa-clock"></i> Time</th>
                                                <th><i class="fas fa-book"></i> Subject</th>
                                                <th><i class="fas fa-chalkboard-teacher"></i> Teacher</th>
                                                <th><i class="fas fa-door-open"></i> Room</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($scheduleByDay[$day] as $entry): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= date("h:i A", strtotime($entry['start_time'])) ?></strong>
                                                        <br>
                                                        <small>to <?= date("h:i A", strtotime($entry['end_time'])) ?></small>
                                                    </td>
                                                    <td><strong><?= htmlspecialchars($entry['subject']) ?></strong></td>
                                                    <td><?= htmlspecialchars($entry['teacher']) ?></td>
                                                    <td><?= htmlspecialchars($entry['room']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No classes scheduled on <?= $day ?>.
                                    <br><small>Enjoy your free time!</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No schedule found for your class. Please contact the administrator.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Today's Classes Summary -->
            <?php 
            $today = date('l');
            $todayClasses = $scheduleByDay[$today] ?? [];
            ?>
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-sun"></i> Today's Classes</h3>
                    <i class="fas fa-calendar-check"></i>
                </div>
                
                <?php if (count($todayClasses) > 0): ?>
                    <div class="today-classes">
                        <?php foreach ($todayClasses as $class): ?>
                            <div class="today-class-item">
                                <div class="class-time">
                                    <i class="fas fa-clock"></i>
                                    <?= date("h:i A", strtotime($class['start_time'])) ?> - <?= date("h:i A", strtotime($class['end_time'])) ?>
                                </div>
                                <div class="class-info">
                                    <strong><?= htmlspecialchars($class['subject']) ?></strong>
                                    <span class="class-detail">
                                        <i class="fas fa-chalkboard-teacher"></i> <?= htmlspecialchars($class['teacher']) ?>
                                    </span>
                                    <span class="class-detail">
                                        <i class="fas fa-door-open"></i> Room <?= htmlspecialchars($class['room']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-coffee"></i> No classes scheduled for today. Enjoy your day!
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="view_exams.php" class="quick-action-btn">
                        <i class="fas fa-pen-alt"></i>
                        <span>View Exams</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <style>
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        .day-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--border);
            padding-bottom: 10px;
        }
        
        .day-btn {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 8px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .day-btn:hover {
            background: var(--bg-hover);
            color: var(--text-primary);
        }
        
        .day-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .day-title {
            color: var(--text-primary);
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        
        .today-classes {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .today-class-item {
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            border-left: 4px solid var(--primary);
        }
        
        .class-time {
            min-width: 140px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .class-info {
            flex: 1;
        }
        
        .class-detail {
            margin-left: 15px;
            color: var(--text-secondary);
            font-size: 0.85rem;
        }
        
        .class-detail i {
            margin-right: 4px;
            color: var(--primary);
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .today-class-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .class-time {
                width: 100%;
            }
            
            .class-detail {
                display: block;
                margin-left: 0;
                margin-top: 5px;
            }
            
            .day-nav {
                justify-content: center;
            }
            
            .day-btn {
                font-size: 0.8rem;
                padding: 6px 12px;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function showDay(day) {
            // Hide all day schedules
            var days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            days.forEach(function(d) {
                var element = document.getElementById('day-' + d);
                if (element) element.style.display = 'none';
            });
            
            // Show selected day
            var selectedDay = document.getElementById('day-' + day);
            if (selectedDay) selectedDay.style.display = 'block';
            
            // Update active button
            var buttons = document.querySelectorAll('.day-btn');
            buttons.forEach(function(btn) {
                btn.classList.remove('active');
                if (btn.textContent.trim() === day) {
                    btn.classList.add('active');
                }
            });
        }
    </script>
</body>
</html>
