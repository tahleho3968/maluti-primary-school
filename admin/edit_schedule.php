<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin();

if (!isset($_GET['id'])) {
    header('Location: manage_schedule.php');
    exit();
}

$id = $_GET['id'];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = $_POST['student_id'];
    $teacher_id = $_POST['teacher_id'];
    $subject = $_POST['subject'];
    $room = $_POST['room'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $day_of_week = $_POST['day_of_week'];

    // Check for duplicate schedule (excluding current schedule)
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) FROM schedules 
        WHERE student_id = ? AND day_of_week = ? AND start_time = ? AND id != ?
    ");
    $checkStmt->execute([$student_id, $day_of_week, $start_time, $id]);
    
    if ($checkStmt->fetchColumn() > 0) {
        $error = "A schedule already exists for this student on $day_of_week at this time.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE schedules 
            SET student_id = ?, teacher_id = ?, subject_name = ?, room = ?, start_time = ?, end_time = ?, day_of_week = ? 
            WHERE id = ?
        ");
        $stmt->execute([$student_id, $teacher_id, $subject, $room, $start_time, $end_time, $day_of_week, $id]);
        
        // Log activity
        $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
        $logStmt->execute([$_SESSION['user_id'], 'edit_schedule', "Edited schedule ID: $id"]);
        
        header("Location: manage_schedule.php");
        exit();
    }
}

// Fetch current schedule details
$stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ?");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    header("Location: manage_schedule.php");
    exit();
}

// Fetch students
$students = $pdo->query("
    SELECT u.user_id, sp.full_name, sp.class
    FROM student_profiles sp
    JOIN users u ON sp.user_id = u.user_id
    ORDER BY sp.full_name ASC
")->fetchAll();

// Fetch teachers
$teachers = $pdo->query("
    SELECT u.user_id, tp.full_name, tp.subject
    FROM teacher_profiles tp
    JOIN users u ON tp.user_id = u.user_id
    ORDER BY tp.full_name ASC
")->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Schedule - Admin Dashboard</title>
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
                <div class="nav-item active">
                    <a href="manage_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Class Schedules</span>
                    </a>
                </div>
                <div class="nav-item">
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
                <h1><i class="fas fa-edit"></i> Edit Class Schedule</h1>
                <a href="manage_schedule.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Schedules
                </a>
            </div>

            <!-- Edit Schedule Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Schedule Information</h3>
                    <i class="fas fa-edit"></i>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student</label>
                        <select name="student_id" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['user_id']; ?>" <?php echo $student['user_id'] == $schedule['student_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['class']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-chalkboard-teacher"></i> Teacher</label>
                        <select name="teacher_id" required>
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['user_id']; ?>" <?php echo $teacher['user_id'] == $schedule['teacher_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($teacher['full_name']); ?> (<?php echo htmlspecialchars($teacher['subject']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Subject</label>
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($schedule['subject_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-door-open"></i> Room</label>
                        <input type="text" name="room" value="<?php echo htmlspecialchars($schedule['room']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Day of Week</label>
                        <select name="day_of_week" required>
                            <option value="">-- Select Day --</option>
                            <?php foreach ($daysOfWeek as $day): ?>
                                <option value="<?php echo $day; ?>" <?php echo $schedule['day_of_week'] == $day ? 'selected' : ''; ?>>
                                    <?php echo $day; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-hourglass-start"></i> Start Time</label>
                        <input type="time" name="start_time" value="<?php echo $schedule['start_time']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-hourglass-end"></i> End Time</label>
                        <input type="time" name="end_time" value="<?php echo $schedule['end_time']; ?>" required>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Schedule
                        </button>
                        <a href="manage_schedule.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Schedule Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Schedule Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-id-card" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Schedule ID</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo $id; ?></p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Last Updated</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo date('d M Y, H:i'); ?></p>
                    </div>
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Duration</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">
                            <?php 
                            $start = new DateTime($schedule['start_time']);
                            $end = new DateTime($schedule['end_time']);
                            $interval = $start->diff($end);
                            echo $interval->format('%h hours %i minutes');
                            ?>
                        </p>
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
                    <a href="manage_schedule.php" class="quick-action-btn">
                        <i class="fas fa-list"></i>
                        <span>All Schedules</span>
                    </a>
                    <a href="add_schedule.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New</span>
                    </a>
                    <a href="admin_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="../logout.php" class="quick-action-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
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
        .alert-danger {
            background: var(--danger-dim);
            color: var(--danger);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--danger);
        }
        
        select, input {
            width: 100%;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
