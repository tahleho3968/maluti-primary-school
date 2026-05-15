<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_teacher();

$teacher_id = $_SESSION['user_id'];
$message = "";
$error = "";

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

// Get selected class filter
$class_filter = $_GET['class'] ?? '';

// Get distinct classes for this teacher
$classStmt = $pdo->prepare("
    SELECT DISTINCT sp.class 
    FROM schedules s 
    JOIN student_profiles sp ON s.student_id = sp.user_id 
    WHERE s.teacher_id = ?
    ORDER BY sp.class
");
$classStmt->execute([$teacher_id]);
$classes = $classStmt->fetchAll(PDO::FETCH_COLUMN);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    $successCount = 0;
    $skippedCount = 0;

    foreach ($_POST['attendance'] as $student_id => $status) {
        // Check if already marked
        $check = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ? AND teacher_id = ?");
        $check->execute([$student_id, $date, $teacher_id]);

        if ($check->rowCount() === 0) {
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id, teacher_id, status, date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$student_id, $teacher_id, $status, $date]);
            $successCount++;
        } else {
            $skippedCount++;
        }
    }
    
    if ($successCount > 0) {
        $message = "Attendance successfully marked for $successCount student(s)!";
        if ($skippedCount > 0) {
            $message .= " ($skippedCount already marked)";
        }
    } elseif ($skippedCount > 0) {
        $error = "Attendance already marked for today. You can edit records in the attendance history.";
    } else {
        $error = "No attendance records were submitted.";
    }
}

// Get students taught by this teacher (with optional class filter)
if ($class_filter) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT sp.user_id, sp.full_name, sp.class
        FROM schedules s
        JOIN student_profiles sp ON s.student_id = sp.user_id
        WHERE s.teacher_id = ? AND sp.class = ?
        ORDER BY sp.full_name
    ");
    $stmt->execute([$teacher_id, $class_filter]);
} else {
    $stmt = $pdo->prepare("
        SELECT DISTINCT sp.user_id, sp.full_name, sp.class
        FROM schedules s
        JOIN student_profiles sp ON s.student_id = sp.user_id
        WHERE s.teacher_id = ?
        ORDER BY sp.class, sp.full_name
    ");
    $stmt->execute([$teacher_id]);
}
$students = $stmt->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Check if attendance already marked today
$checkToday = $pdo->prepare("
    SELECT COUNT(*) FROM attendance 
    WHERE teacher_id = ? AND date = CURDATE()
");
$checkToday->execute([$teacher_id]);
$alreadyMarkedToday = $checkToday->fetchColumn() > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Teacher Dashboard</title>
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
                <div class="user-name"><?php echo htmlspecialchars($teacher['full_name'] ?? $_SESSION['username']); ?></div>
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
                <div class="nav-item active">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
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
                <h1><i class="fas fa-check-circle"></i> Mark Attendance</h1>
                <a href="view_attendance.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Attendance
                </a>
            </div>

            <!-- Info Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-value"><?php echo date('d M Y'); ?></div>
                    <div class="stat-label">Today's Date</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> <?php echo date('l'); ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo count($students); ?></div>
                    <div class="stat-label">Students Today</div>
                    <div class="stat-change">
                        <i class="fas fa-user-graduate"></i> In your classes
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="stat-value">
                        <?php if ($alreadyMarkedToday): ?>
                            <span style="color: var(--warning);">Already Marked</span>
                        <?php else: ?>
                            <span style="color: var(--success);">Ready</span>
                        <?php endif; ?>
                    </div>
                    <div class="stat-label">Today's Status</div>
                    <div class="stat-change">
                        <?php if ($alreadyMarkedToday): ?>
                            <i class="fas fa-edit"></i> Edit in history
                        <?php else: ?>
                            <i class="fas fa-check"></i> Ready to mark
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter by Class</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Select Class</label>
                        <select name="class" onchange="this.form.submit()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $class_filter == $class ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <?php if ($class_filter): ?>
                            <a href="mark_attendance.php" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Clear Filter
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Attendance Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-clipboard-list"></i> Student Attendance</h3>
                    <i class="fas fa-check-circle"></i>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($alreadyMarkedToday && !$message): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> Attendance has already been marked for today. 
                        <a href="view_attendance.php?date=<?php echo date('Y-m-d'); ?>" style="color: var(--warning);">Click here</a> to view or edit today's records.
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?php if (count($students) > 0): ?>
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-user"></i> Student Name</th>
                                        <th><i class="fas fa-graduation-cap"></i> Class</th>
                                        <th><i class="fas fa-check-circle"></i> Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['full_name']); ?></strong>
                                            </td
                                            <td><?php echo htmlspecialchars($student['class']); ?></td
                                            <td>
                                                <select name="attendance[<?php echo $student['user_id']; ?>]" class="status-select">
                                                    <option value="Present" selected>✅ Present</option>
                                                    <option value="Absent">❌ Absent</option>
                                                    <option value="Late">⏰ Late</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" <?php echo $alreadyMarkedToday && !$message ? 'disabled' : ''; ?>>
                                <i class="fas fa-save"></i> Submit Attendance
                            </button>
                            <a href="view_attendance.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No students found in your schedule<?php echo $class_filter ? " for class $class_filter" : ''; ?>.
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-history"></i>
                        <span>View History</span>
                    </a>
                    <a href="teacher_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="manage_schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>My Schedule</span>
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
        .status-select {
            padding: 8px 12px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            color: var(--text-primary);
            cursor: pointer;
        }
        
        .status-select:hover {
            border-color: var(--primary);
        }
        
        .alert-success {
            background: var(--success-dim);
            color: var(--success);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--success);
        }
        
        .alert-danger {
            background: var(--danger-dim);
            color: var(--danger);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--danger);
        }
        
        .alert-warning {
            background: var(--warning-dim);
            color: var(--warning);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--warning);
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--info);
        }
        
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        @media (max-width: 768px) {
            .status-select {
                width: 100%;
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
