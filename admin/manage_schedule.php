<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Fetch existing schedules
$schedules = $pdo->query("
    SELECT s.id, s.subject_name, s.room, s.start_time, s.end_time,
           st.full_name AS student_name, t.full_name AS teacher_name
    FROM schedules s
    JOIN student_profiles st ON s.student_id = st.user_id
    JOIN teacher_profiles t ON s.teacher_id = t.user_id
    ORDER BY s.start_time ASC
")->fetchAll();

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
    <title>Manage Schedules - Admin Dashboard</title>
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
                <h1><i class="fas fa-calendar-alt"></i> Manage Class Schedules</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Action Buttons -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-tasks"></i> Schedule Actions</h3>
                    <i class="fas fa-clock"></i>
                </div>
                <div class="quick-actions" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                    <a href="add_schedule.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New Schedule</span>
                    </a>
                    <a href="manage_schedule.php" class="quick-action-btn">
                        <i class="fas fa-sync-alt"></i>
                        <span>Refresh List</span>
                    </a>
                </div>
            </div>

            <!-- Schedules List -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> All Class Schedules</h3>
                    <i class="fas fa-calendar-week"></i>
                </div>
                
                <?php if (count($schedules) > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Teacher</th>
                                    <th>Subject</th>
                                    <th>Room</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?= $schedule['id'] ?></td>
                                    <td><?= htmlspecialchars($schedule['student_name']) ?></td>
                                    <td><?= htmlspecialchars($schedule['teacher_name']) ?></td>
                                    <td><?= htmlspecialchars($schedule['subject_name']) ?></td>
                                    <td><?= htmlspecialchars($schedule['room']) ?></td>
                                    <td><?= date("h:i A", strtotime($schedule['start_time'])) ?></td>
                                    <td><?= date("h:i A", strtotime($schedule['end_time'])) ?></td>
                                    <td class="action-buttons">
                                        <a href="edit_schedule.php?id=<?= $schedule['id'] ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="delete_schedule.php?id=<?= $schedule['id'] ?>" 
                                           onclick="return confirm('Delete this schedule?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No schedules found. 
                        <a href="add_schedule.php">Click here</a> to add a new schedule.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Schedule Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Schedule Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Total Schedules:</strong>
                        <span style="color: var(--text-secondary);"><?= count($schedules) ?></span>
                    </div>
                    <div>
                        <i class="fas fa-chalkboard-teacher" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Active Teachers:</strong>
                        <span style="color: var(--text-secondary);"><?= $totalTeachers ?></span>
                    </div>
                    <div>
                        <i class="fas fa-user-graduate" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Enrolled Students:</strong>
                        <span style="color: var(--text-secondary);"><?= $totalStudents ?></span>
                    </div>
                </div>
            </div>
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
        
        .alert-info a {
            color: var(--info);
            text-decoration: underline;
        }
        
        .alert-info a:hover {
            color: var(--text-primary);
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
