<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

// Get selected class from query string if set
$selected_class = $_GET['class'] ?? '';

// Fetch distinct classes for the dropdown
$classStmt = $pdo->prepare("SELECT DISTINCT sp.class FROM student_profiles sp
    JOIN schedules s ON s.student_id = sp.user_id
    WHERE s.teacher_id = ?");
$classStmt->execute([$teacher_id]);
$classes = $classStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch schedules
if ($selected_class) {
    $stmt = $pdo->prepare("
        SELECT s.*, sp.full_name AS student_name, sp.class
        FROM schedules s
        JOIN student_profiles sp ON s.student_id = sp.user_id
        WHERE s.teacher_id = ? AND sp.class = ?
        ORDER BY s.start_time ASC
    ");
    $stmt->execute([$teacher_id, $selected_class]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.*, sp.full_name AS student_name, sp.class
        FROM schedules s
        JOIN student_profiles sp ON s.student_id = sp.user_id
        WHERE s.teacher_id = ?
        ORDER BY s.start_time ASC
    ");
    $stmt->execute([$teacher_id]);
}
$schedules = $stmt->fetchAll();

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
    <title>My Schedule - Teacher Dashboard</title>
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
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="user-name"><?= htmlspecialchars($teacher['full_name'] ?? $_SESSION['username']) ?></div>
                <div class="user-role">Teacher</div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="teacher_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_students.php">
                        <i class="fas fa-user-graduate"></i>
                        <span>My Students</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item active">
                    <a href="manage_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>My Schedule</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_exams.php">
                        <i class="fas fa-pen-alt"></i>
                        <span>Exams</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_results.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Results</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="generate_report_card.php">
                        <i class="fas fa-file-alt"></i>
                        <span>Report Cards</span>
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
                <h1><i class="fas fa-calendar-alt"></i> My Teaching Schedule</h1>
                <a href="teacher_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-value"><?= count($schedules) ?></div>
                    <div class="stat-label">Total Classes</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-week"></i> This week
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?= date('l') ?></div>
                    <div class="stat-label">Today</div>
                    <div class="stat-change">
                        <i class="fas fa-sun"></i> <?= date('d M Y') ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $uniqueStudents = array_unique(array_column($schedules, 'student_id'));
                        echo count($uniqueStudents);
                        ?>
                    </div>
                    <div class="stat-label">Unique Students</div>
                    <div class="stat-change">
                        <i class="fas fa-user-graduate"></i> Enrolled
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter Schedule</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Filter by Class</label>
                        <select name="class" onchange="this.form.submit()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= htmlspecialchars($class) ?>" <?= $selected_class === $class ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <a href="manage_schedule.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset Filter
                        </a>
                    </div>
                </form>
            </div>

            <!-- Schedule Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Class Schedule</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                
                <?php if (count($schedules) > 0): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user-graduate"></i> Student</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-book"></i> Subject</th>
                                    <th><i class="fas fa-door-open"></i> Room</th>
                                    <th><i class="fas fa-clock"></i> Start Time</th>
                                    <th><i class="fas fa-clock"></i> End Time</th>
                                    <th><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($schedule['student_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['class']) ?></td>
                                        <td><?= htmlspecialchars($schedule['subject_name']) ?></td>
                                        <td><?= htmlspecialchars($schedule['room']) ?></td>
                                        <td>
                                            <i class="fas fa-hourglass-start"></i> <?= date("h:i A", strtotime($schedule['start_time'])) ?>
                                        </td>
                                        <td>
                                            <i class="fas fa-hourglass-end"></i> <?= date("h:i A", strtotime($schedule['end_time'])) ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="mark_attendance.php?class=<?= urlencode($schedule['class']) ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-check-circle"></i> Mark Attendance
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No schedules assigned to you yet<?= $selected_class ? " for class $selected_class" : '' ?>.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Schedule Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Schedule Information</h3>
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Teaching Hours:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Please arrive 5 minutes before your scheduled class time.</p>
                    </div>
                    <div>
                        <i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Class Preparation:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Review lesson plans before each class.</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-check" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Attendance:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Remember to mark attendance for each class.</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="mark_attendance.php" class="quick-action-btn">
                        <i class="fas fa-check-circle"></i>
                        <span>Mark Attendance</span>
                    </a>
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-history"></i>
                        <span>View History</span>
                    </a>
                    <a href="teacher_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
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
        .btn-sm {
            padding: 4px 8px;
            font-size: 0.75rem;
            margin: 0 2px;
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            
            .btn-sm {
                text-align: center;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
