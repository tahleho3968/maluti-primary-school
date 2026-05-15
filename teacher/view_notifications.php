<?php
session_start();
require_once '../includes/db_connect.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

// Fetch teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Fetch all notifications for teachers or all
$notificationsStmt = $pdo->query("
    SELECT id, title, message, created_at, priority 
    FROM notifications 
    WHERE recipient_group IN ('teachers', 'all') 
    ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END,
        created_at DESC
");
$notifications = $notificationsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread count (you can implement read status tracking)
$unreadCount = count($notifications);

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
    <title>Notifications - Teacher Dashboard</title>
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
                <div class="nav-item active">
                    <a href="view_notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge"><?= $unreadCount ?></span>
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
                <h1><i class="fas fa-bell"></i> Notifications</h1>
                <a href="teacher_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-value"><?= count($notifications) ?></div>
                    <div class="stat-label">Total Notifications</div>
                    <div class="stat-change">
                        <i class="fas fa-envelope"></i> Received
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value">Latest</div>
                    <div class="stat-label">Updates</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar"></i> <?= !empty($notifications) ? date('d M Y', strtotime($notifications[0]['created_at'])) : 'No notifications' ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-flag-checkered"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $highPriority = array_filter($notifications, fn($n) => $n['priority'] == 'high');
                        echo count($highPriority);
                        ?>
                    </div>
                    <div class="stat-label">High Priority</div>
                    <div class="stat-change">
                        <i class="fas fa-exclamation-triangle"></i> Requires attention
                    </div>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> All Notifications</h3>
                    <i class="fas fa-bell"></i>
                </div>
                
                <?php if (count($notifications) > 0): ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $note): 
                            $priorityClass = '';
                            $priorityIcon = '';
                            if ($note['priority'] == 'high') {
                                $priorityClass = 'priority-high';
                                $priorityIcon = '<i class="fas fa-exclamation-circle"></i>';
                            } elseif ($note['priority'] == 'medium') {
                                $priorityClass = 'priority-medium';
                                $priorityIcon = '<i class="fas fa-minus-circle"></i>';
                            } else {
                                $priorityClass = 'priority-low';
                                $priorityIcon = '<i class="fas fa-info-circle"></i>';
                            }
                        ?>
                            <div class="notification-item <?= $priorityClass ?>">
                                <div class="notification-header">
                                    <h4>
                                        <?= $priorityIcon ?>
                                        <?= htmlspecialchars($note['title']) ?>
                                    </h4>
                                    <span class="notification-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?= date('d M Y, H:i', strtotime($note['created_at'])) ?>
                                    </span>
                                </div>
                                <div class="notification-body">
                                    <p><?= nl2br(htmlspecialchars($note['message'])) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No notifications at this time. Check back later for updates.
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
                    <a href="teacher_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="mark_attendance.php" class="quick-action-btn">
                        <i class="fas fa-check-circle"></i>
                        <span>Mark Attendance</span>
                    </a>
                    <a href="add_results.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Results</span>
                    </a>
                    <a href="manage_schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>View Schedule</span>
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
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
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
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }
        
        .notification-header h4 i {
            margin-right: 8px;
        }
        
        .notification-date {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .notification-date i {
            margin-right: 4px;
        }
        
        .notification-body p {
            color: var(--text-secondary);
            font-size: 0.9rem;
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
            
            .notification-date {
                font-size: 0.7rem;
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
