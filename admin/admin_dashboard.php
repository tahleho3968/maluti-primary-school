<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require '../includes/db_connect.php';

// Counts for dashboard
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
    <title>Admin Dashboard - Maluti Primary School</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
                <div class="header-actions">
                    <span class="welcome-text">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalStudents; ?></div>
                    <div class="stat-label">Total Students</div>
                    <div class="stat-change">
                        <i class="fas fa-arrow-up"></i> Enrolled this year
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalTeachers; ?></div>
                    <div class="stat-label">Total Teachers</div>
                    <div class="stat-change">
                        <i class="fas fa-chalkboard"></i> Active staff
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalParents; ?></div>
                    <div class="stat-label">Total Parents</div>
                    <div class="stat-change">
                        <i class="fas fa-heart"></i> Registered guardians
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalMessages; ?></div>
                    <div class="stat-label">Unread Messages</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Awaiting response
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3>Quick Actions</h3>
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="quick-actions">
                    <a href="manage_students.php" class="quick-action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>Add Student</span>
                    </a>
                    <a href="manage_teachers.php" class="quick-action-btn">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Add Teacher</span>
                    </a>
                    <a href="manage_parents.php" class="quick-action-btn">
                        <i class="fas fa-user-friends"></i>
                        <span>Add Parent</span>
                    </a>
                    <a href="add_schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Create Schedule</span>
                    </a>
                    <a href="notifications.php" class="quick-action-btn">
                        <i class="fas fa-bell"></i>
                        <span>Send Notification</span>
                    </a>
                    <a href="fees_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-receipt"></i>
                        <span>Record Payment</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script>
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('open');
        }
    </script>
</body>
</html>
