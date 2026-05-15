<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$class_filter = $_GET['class'] ?? '';
$student_filter = $_GET['student'] ?? '';
$teacher_filter = $_GET['teacher'] ?? '';
$date_filter = $_GET['date'] ?? '';

$query = "
    SELECT a.*, sp.full_name AS student_name, sp.class, tp.full_name AS teacher_name
    FROM attendance a
    JOIN student_profiles sp ON a.student_id = sp.user_id
    JOIN teacher_profiles tp ON a.teacher_id = tp.user_id
";

$conditions = [];
$params = [];

if ($class_filter) {
    $conditions[] = "sp.class = ?";
    $params[] = $class_filter;
}
if ($student_filter) {
    $conditions[] = "a.student_id = ?";
    $params[] = $student_filter;
}
if ($teacher_filter) {
    $conditions[] = "a.teacher_id = ?";
    $params[] = $teacher_filter;
}
if ($date_filter) {
    $conditions[] = "a.date = ?";
    $params[] = $date_filter;
}

if ($conditions) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY a.date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendances = $stmt->fetchAll();

$students = $pdo->query("SELECT user_id, full_name FROM student_profiles ORDER BY full_name")->fetchAll();
$teachers = $pdo->query("SELECT user_id, full_name FROM teacher_profiles ORDER BY full_name")->fetchAll();
$classes = $pdo->query("SELECT DISTINCT class FROM student_profiles ORDER BY class")->fetchAll();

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
    <title>Attendance Records - Admin</title>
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
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_teachers.php">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Manage Teachers</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_students.php">
                        <i class="fas fa-user-graduate"></i>
                        <span>Manage Students</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_parents.php">
                        <i class="fas fa-users"></i>
                        <span>Manage Parents</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Class Schedules</span>
                    </a>
                </div>
                <div class="nav-item active">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="reports_and_analytics.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Reports & Analytics</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="fees_dashboard.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Fees Management</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Contact Messages</span>
                        <?php if ($totalMessages > 0): ?>
                            <span class="badge"><?php echo $totalMessages; ?></span>
                        <?php endif; ?>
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
                <h1><i class="fas fa-clock"></i> Attendance Records</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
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
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['class'] ?>" <?= $class_filter === $class['class'] ? 'selected' : '' ?>>
                                    <?= $class['class'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student</label>
                        <select name="student">
                            <option value="">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['user_id'] ?>" <?= $student_filter == $student['user_id'] ? 'selected' : '' ?>>
                                    <?= $student['full_name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-chalkboard-teacher"></i> Teacher</label>
                        <select name="teacher">
                            <option value="">All Teachers</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?= $teacher['user_id'] ?>" <?= $teacher_filter == $teacher['user_id'] ? 'selected' : '' ?>>
                                    <?= $teacher['full_name'] ?>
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
                    <i class="fas fa-calendar-check"></i>
                </div>
                
                <?php if ($attendances): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Teacher</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendances as $row): ?>
                                    <tr>
                                        <td><?= date("d M Y", strtotime($row['date'])) ?></td>
                                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                                        <td><?= htmlspecialchars($row['class']) ?></td>
                                        <td><?= htmlspecialchars($row['teacher_name']) ?></td>
                                        <td>
                                            <?php if ($row['status'] == 'Present'): ?>
                                                <span style="color: var(--success);">
                                                    <i class="fas fa-check-circle"></i> Present
                                                </span>
                                            <?php elseif ($row['status'] == 'Absent'): ?>
                                                <span style="color: var(--danger);">
                                                    <i class="fas fa-times-circle"></i> Absent
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--warning);">
                                                    <i class="fas fa-clock"></i> <?= $row['status'] ?>
                                                </span>
                                            <?php endif; ?>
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

            <!-- Attendance Summary -->
            <?php
            $summary_query = "
                SELECT sp.user_id, sp.full_name, sp.class,
                       COUNT(a.id) AS total_sessions,
                       SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_sessions
                FROM student_profiles sp
                LEFT JOIN attendance a ON sp.user_id = a.student_id
            ";

            $summary_conditions = [];
            $summary_params = [];

            if ($teacher_filter) {
                $summary_query .= " LEFT JOIN teacher_profiles tp ON a.teacher_id = tp.user_id";
                $summary_conditions[] = "tp.user_id = ?";
                $summary_params[] = $teacher_filter;
            }
            if ($class_filter) {
                $summary_conditions[] = "sp.class = ?";
                $summary_params[] = $class_filter;
            }
            if ($student_filter) {
                $summary_conditions[] = "sp.user_id = ?";
                $summary_params[] = $student_filter;
            }
            if ($date_filter) {
                $summary_conditions[] = "a.date = ?";
                $summary_params[] = $date_filter;
            }

            if ($summary_conditions) {
                $summary_query .= " WHERE " . implode(" AND ", $summary_conditions);
            }

            $summary_query .= " GROUP BY sp.user_id ORDER BY sp.full_name";

            $summary_stmt = $pdo->prepare($summary_query);
            $summary_stmt->execute($summary_params);
            $summary_data = $summary_stmt->fetchAll();
            ?>

            <?php if ($summary_data): ?>
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-chart-pie"></i> Attendance Summary</h3>
                        <i class="fas fa-percent"></i>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Total Sessions</th>
                                    <th>Present</th>
                                    <th>Attendance %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($summary_data as $row): 
                                    $percentage = $row['total_sessions'] > 0
                                        ? round(($row['present_sessions'] / $row['total_sessions']) * 100, 2)
                                        : 0;
                                    $statusColor = $percentage >= 75 ? 'var(--success)' : ($percentage >= 50 ? 'var(--warning)' : 'var(--danger)');
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                        <td><?= htmlspecialchars($row['class']) ?></td>
                                        <td><?= $row['total_sessions'] ?></td>
                                        <td><?= $row['present_sessions'] ?></td>
                                        <td>
                                            <span style="color: <?= $statusColor ?>; font-weight: 600;">
                                                <?= $percentage ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <style>
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
