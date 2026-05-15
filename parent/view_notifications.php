<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_parent();

// Get parent details
$stmt = $pdo->prepare("SELECT full_name FROM parent_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$parent = $stmt->fetch();

// Get children count for sidebar
$childrenCount = $pdo->prepare("
    SELECT COUNT(*) FROM parent_student_links WHERE parent_id = ?
");
$childrenCount->execute([$_SESSION['user_id']]);
$childCount = $childrenCount->fetchColumn();

// Fetch notifications
$notes = $pdo->query("
    SELECT id, title, message, created_at, priority 
    FROM notifications 
    WHERE recipient_group IN ('parents','all') 
    ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END,
        created_at DESC
")->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Count high priority notifications
$highPriorityCount = 0;
foreach ($notes as $note) {
    if ($note['priority'] == 'high') {
        $highPriorityCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications — Parent Dashboard</title>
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
                    <i class="fas fa-user-friends"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($parent['full_name'] ?? $_SESSION['username']); ?></div>
                <div class="user-role">Parent</div>
                <div class="user-class">Children: <?php echo $childCount; ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="parent_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_results.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Exam Results</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_fees.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Fee Status</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Schedule</span>
                    </a>
                </div>
                <div class="nav-item active">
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
                <h1><i class="fas fa-bell"></i> Notifications</h1>
                <a href="parent_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-value"><?php echo count($notes); ?></div>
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
                        <i class="fas fa-calendar"></i> <?php echo !empty($notes) ? date('d M Y', strtotime($notes[0]['created_at'])) : 'No notifications'; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-flag-checkered"></i>
                    </div>
                    <div class="stat-value"><?php echo $highPriorityCount; ?></div>
                    <div class="stat-label">High Priority</div>
                    <div class="stat-change">
                        <i class="fas fa-exclamation-triangle"></i> Important
                    </div>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> All Notifications</h3>
                    <i class="fas fa-bell"></i>
                </div>
                
                <?php if ($notes): ?>
                    <div class="notifications-list">
                        <?php foreach ($notes as $note): 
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
                            <div class="notification-item <?php echo $priorityClass; ?>">
                                <div class="notification-header">
                                    <h4>
                                        <?php echo $priorityIcon; ?>
                                        <?php echo htmlspecialchars($note['title']); ?>
                                    </h4>
                                    <span class="notification-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?php echo date('d M Y, H:i', strtotime($note['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="notification-body">
                                    <p><?php echo nl2br(htmlspecialchars($note['message'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No notifications at this time. Check back later for updates from the school.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Parent Resources -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Stay Informed</h3>
                    <i class="fas fa-life-ring"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-bell" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Check Regularly</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">New notifications are posted regularly. Check back often for updates.</p>
                    </div>
                    <div>
                        <i class="fas fa-envelope" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Email Notifications</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Important notifications are also sent to your registered email.</p>
                    </div>
                    <div>
                        <i class="fas fa-phone" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Contact School</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Call +266 5000 1234 for urgent inquiries.</p>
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
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>View Attendance</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>Exam Results</span>
                    </a>
                    <a href="view_fees.php" class="quick-action-btn">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Fee Status</span>
                    </a>
                    <a href="view_schedule.php" class="quick-action-btn">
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
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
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
        
        .notification-date i {
            margin-right: 4px;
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
            
            .notification-date {
                font-size: 0.65rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
