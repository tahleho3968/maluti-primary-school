<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Fetch student details
$stmt = $pdo->prepare("SELECT full_name, class FROM student_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student profile not found.";
    exit();
}

// Fetch notifications
$stmt = $pdo->prepare("SELECT id, title, message, created_at, priority FROM notifications WHERE recipient_group IN ('students', 'all') ORDER BY 
    CASE priority 
        WHEN 'high' THEN 1 
        WHEN 'medium' THEN 2 
        WHEN 'low' THEN 3 
    END,
    created_at DESC");
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Count unread notifications (if you have read status, otherwise count all)
$unreadCount = count($notifications);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications - Maluti Primary School</title>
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
                <div class="user-name"><?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></div>
                <div class="user-role">Student</div>
                <div class="user-class">Class: <?php echo htmlspecialchars($student['class'] ?? 'N/A'); ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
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
                <div class="nav-item active">
                    <a href="view_notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge"><?php echo $unreadCount; ?></span>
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
                <h1><i class="fas fa-bell"></i> My Notifications</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-value"><?php echo count($notifications); ?></div>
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
                        <i class="fas fa-calendar"></i> <?php echo !empty($notifications) ? date('d M Y', strtotime($notifications[0]['created_at'])) : 'No notifications'; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-flag-checkered"></i>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $highPriority = array_filter($notifications, function($n) { 
                            return $n['priority'] == 'high'; 
                        });
                        echo count($highPriority);
                        ?>
                    </div>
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
                            <div class="notification-item <?php echo $priorityClass; ?>">
                                <div class="notification-header">
                                    <h4>
                                        <?php echo $priorityIcon; ?>
                                        <?php echo htmlspecialchars($note['title']); ?>
                                    </h4>
                                    <span class="notification-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?php echo date("d M Y, H:i", strtotime($note['created_at'])); ?>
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

            <!-- Announcements Section -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bullhorn"></i> School Announcements</h3>
                    <i class="fas fa-megaphone"></i>
                </div>
                <div class="announcements">
                    <div class="announcement-item">
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <div>
                            <strong>Upcoming Events</strong>
                            <p>Check the school calendar for important dates and events.</p>
                        </div>
                    </div>
                    <div class="announcement-item">
                        <i class="fas fa-book" style="color: var(--primary);"></i>
                        <div>
                            <strong>Study Tips</strong>
                            <p>Remember to review your notes regularly and ask teachers for help when needed.</p>
                        </div>
                    </div>
                    <div class="announcement-item">
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <div>
                            <strong>Attendance Matters</strong>
                            <p>Regular attendance is key to academic success. Be on time for all classes.</p>
                        </div>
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
                    <a href="student_dashboard.php" class="quick-action-btn">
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
        
        .announcements {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .announcement-item {
            display: flex;
            gap: 15px;
            padding: 12px;
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            align-items: flex-start;
        }
        
        .announcement-item i {
            font-size: 1.2rem;
            margin-top: 2px;
        }
        
        .announcement-item strong {
            display: block;
            color: var(--text-primary);
            margin-bottom: 5px;
        }
        
        .announcement-item p {
            color: var(--text-secondary);
            font-size: 0.85rem;
            margin: 0;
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
            
            .announcement-item {
                flex-direction: column;
                text-align: center;
            }
            
            .announcement-item i {
                margin: 0 auto;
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
