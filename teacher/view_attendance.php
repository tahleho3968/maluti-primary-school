<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$class_filter = $_GET['class'] ?? '';
$student_filter = $_GET['student_id'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

// Fetch classes and students for dropdowns
$classStmt = $pdo->prepare("
    SELECT DISTINCT sp.class 
    FROM schedules s 
    JOIN student_profiles sp ON s.student_id = sp.user_id 
    WHERE s.teacher_id = ?
");
$classStmt->execute([$teacher_id]);
$classes = $classStmt->fetchAll();

$studentStmt = $pdo->prepare("
    SELECT DISTINCT sp.user_id, sp.full_name 
    FROM schedules s 
    JOIN student_profiles sp ON s.student_id = sp.user_id 
    WHERE s.teacher_id = ?
");
$studentStmt->execute([$teacher_id]);
$students = $studentStmt->fetchAll();

// Fetch attendance records with optional filters
$query = "
    SELECT a.*, sp.full_name, sp.class 
    FROM attendance a
    JOIN student_profiles sp ON a.student_id = sp.user_id
    WHERE a.teacher_id = ?
";
$params = [$teacher_id];

if ($class_filter) {
    $query .= " AND sp.class = ?";
    $params[] = $class_filter;
}
if ($student_filter) {
    $query .= " AND sp.user_id = ?";
    $params[] = $student_filter;
}
if ($date_filter) {
    $query .= " AND a.date = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY a.date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Calculate attendance summary
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
foreach ($records as $record) {
    if ($record['status'] == 'Present') $presentCount++;
    elseif ($record['status'] == 'Absent') $absentCount++;
    elseif ($record['status'] == 'Late') $lateCount++;
}
$totalRecords = count($records);
$attendanceRate = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0;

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
    <title>Attendance History - Teacher</title>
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
                <h1><i class="fas fa-clock"></i> Attendance History</h1>
                <div class="header-actions">
                    <a href="mark_attendance.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Take Attendance
                    </a>
                    <a href="teacher_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value"><?= $attendanceRate ?>%</div>
                    <div class="stat-label">Overall Attendance Rate</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> Present rate
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value" style="color: var(--success);"><?= $presentCount ?></div>
                    <div class="stat-label">Present</div>
                    <div class="stat-change">
                        <i class="fas fa-user-check"></i> Attended classes
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-value" style="color: var(--danger);"><?= $absentCount ?></div>
                    <div class="stat-label">Absent</div>
                    <div class="stat-change">
                        <i class="fas fa-user-slash"></i> Missed classes
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value" style="color: var(--warning);"><?= $lateCount ?></div>
                    <div class="stat-label">Late</div>
                    <div class="stat-change">
                        <i class="fas fa-hourglass-half"></i> Arrived late
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter Attendance Records</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Class</label>
                        <select name="class">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?= htmlspecialchars($cls['class']) ?>" <?= $cls['class'] === $class_filter ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cls['class']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student</label>
                        <select name="student_id">
                            <option value="">All Students</option>
                            <?php foreach ($students as $stu): ?>
                                <option value="<?= $stu['user_id'] ?>" <?= $stu['user_id'] == $student_filter ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stu['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="view_attendance.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Attendance Records Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Attendance Records</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                
                <?php if ($records): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user"></i> Student Name</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-check-circle"></i> Status</th>
                                    <th><i class="fas fa-calendar"></i> Date</th>
                                    <th><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $record): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($record['full_name']) ?></td>
                                        <td><?= htmlspecialchars($record['class']) ?></td>
                                        <td>
                                            <?php if ($record['status'] == 'Present'): ?>
                                                <span style="color: var(--success);">
                                                    <i class="fas fa-check-circle"></i> Present
                                                </span>
                                            <?php elseif ($record['status'] == 'Absent'): ?>
                                                <span style="color: var(--danger);">
                                                    <i class="fas fa-times-circle"></i> Absent
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--warning);">
                                                    <i class="fas fa-clock"></i> Late
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date("d M Y", strtotime($record['date'])) ?></td>
                                        <td class="action-buttons">
                                            <a href="mark_attendance.php?date=<?= $record['date'] ?>&student=<?= $record['student_id'] ?>" class="btn btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No attendance records found for the selected filters.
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
                    <a href="mark_attendance.php" class="quick-action-btn">
                        <i class="fas fa-check-circle"></i>
                        <span>Take Attendance</span>
                    </a>
                    <a href="view_students.php" class="quick-action-btn">
                        <i class="fas fa-users"></i>
                        <span>View Students</span>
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
