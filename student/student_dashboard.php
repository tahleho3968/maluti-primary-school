<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

$stmt = $pdo->prepare("SELECT full_name, class FROM student_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

$notes = $pdo->query("SELECT id, title, message, created_at, priority FROM notifications WHERE recipient_group IN ('students','all') ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Quick stats
$attCount = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ?");
$attCount->execute([$_SESSION['user_id']]);
$totalAtt = $attCount->fetchColumn();

$presentCount = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = 'Present'");
$presentCount->execute([$_SESSION['user_id']]);
$presentAtt = $presentCount->fetchColumn();
$attPct = $totalAtt ? round($presentAtt / $totalAtt * 100, 1) : 0;

// Get exam count
$examCount = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE student_id = ?");
$examCount->execute([$_SESSION['user_id']]);
$totalExams = $examCount->fetchColumn();

// Get result count
$resultCount = $pdo->prepare("SELECT COUNT(*) FROM exam_results WHERE student_id = ?");
$resultCount->execute([$_SESSION['user_id']]);
$totalResults = $resultCount->fetchColumn();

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
    <title>Student Dashboard — Maluti Primary School</title>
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
                <div class="user-name"><?= htmlspecialchars($student['full_name'] ?? $_SESSION['username']) ?></div>
                <div class="user-role">Student</div>
                <div class="user-class">Class: <?= htmlspecialchars($student['class'] ?? 'N/A') ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item active">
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
                <div class="nav-item">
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
                <h1><i class="fas fa-tachometer-alt"></i> Student Dashboard</h1>
                <div class="welcome-text">
                    <i class="fas fa-graduation-cap"></i> Welcome back, <?= htmlspecialchars($student['full_name'] ?? $_SESSION['username']) ?>!
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value" style="color: <?= $attPct >= 75 ? 'var(--success)' : ($attPct >= 50 ? 'var(--warning)' : 'var(--danger)') ?>;">
                        <?= $attPct ?>%
                    </div>
                    <div class="stat-label">Attendance Rate</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-check"></i> Overall attendance
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?= $totalExams ?></div>
                    <div class="stat-label">Total Exams</div>
                    <div class="stat-change">
                        <i class="fas fa-pen"></i> Scheduled for you
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value"><?= $totalResults ?></div>
                    <div class="stat-label">Results Published</div>
                    <div class="stat-change">
                        <i class="fas fa-star"></i> Available to view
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
                    <a href="view_schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>View Schedule</span>
                    </a>
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
                    </a>
                    <a href="view_profile.php" class="quick-action-btn">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </div>
            </div>

            <!-- Recent Notifications -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bell"></i> Recent Notifications</h3>
                    <i class="fas fa-envelope"></i>
                </div>
                
                <?php if ($notes): ?>
                    <div class="notifications-list">
                        <?php foreach ($notes as $n): ?>
                            <div class="notification-item <?= $n['priority'] == 'high' ? 'priority-high' : ($n['priority'] == 'medium' ? 'priority-medium' : 'priority-low') ?>">
                                <div class="notification-header">
                                    <h4>
                                        <?php if ($n['priority'] == 'high'): ?>
                                            <i class="fas fa-exclamation-circle"></i>
                                        <?php elseif ($n['priority'] == 'medium'): ?>
                                            <i class="fas fa-minus-circle"></i>
                                        <?php else: ?>
                                            <i class="fas fa-info-circle"></i>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($n['title']) ?>
                                    </h4>
                                    <span class="notification-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?= date('d M Y, H:i', strtotime($n['created_at'])) ?>
                                    </span>
                                </div>
                                <div class="notification-body">
                                    <p><?= nl2br(htmlspecialchars($n['message'])) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 15px; text-align: center;">
                        <a href="view_notifications.php" class="btn btn-primary">
                            <i class="fas fa-bell"></i> View All Notifications
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No notifications at this time. Check back later for updates.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Tips -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Quick Tips</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Check Attendance Regularly</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Monitor your attendance to ensure you're on track.</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Review Your Schedule</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Check your daily schedule to stay organized.</p>
                    </div>
                    <div>
                        <i class="fas fa-chart-line" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Track Your Progress</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Regularly review your exam results and performance.</p>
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
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .notification-item {
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            padding: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .notification-item:hover {
            transform: translateX(5px);
        }
        
        .priority-high {
            border-left-color: var(--danger);
            background: var(--danger-dim);
        }
        
        .priority-medium {
            border-left-color: var(--warning);
        }
        
        .priority-low {
            border-left-color: var(--info);
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .notification-header h4 {
            color: var(--text-primary);
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
        }
        
        .notification-header h4 i {
            margin-right: 8px;
        }
        
        .notification-date {
            font-size: 0.7rem;
            color: var(--text-muted);
        }
        
        .notification-body p {
            color: var(--text-secondary);
            font-size: 0.85rem;
            line-height: 1.5;
            margin: 0;
        }
        
        .priority-high .notification-header h4 {
            color: var(--danger);
        }
        
        .priority-medium .notification-header h4 {
            color: var(--warning);
        }
        
        .priority-low .notification-header h4 {
            color: var(--info);
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .notification-header {
                flex-direction: column;
                align-items: flex-start;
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
