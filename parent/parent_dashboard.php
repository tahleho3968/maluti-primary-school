<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_parent();

$stmt = $pdo->prepare("SELECT * FROM parent_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$parent = $stmt->fetch();

// Linked children
$stmt = $pdo->prepare("
    SELECT sp.user_id AS uid, sp.full_name, sp.class, sp.student_id 
    FROM student_profiles sp 
    JOIN parent_student_links psl ON sp.user_id = psl.student_id 
    WHERE psl.parent_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$children = $stmt->fetchAll();

// Recent notifications
$notes = $pdo->query("SELECT * FROM notifications WHERE recipient_group IN ('parents','all') ORDER BY created_at DESC LIMIT 5")->fetchAll();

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
    <title>Parent Dashboard — Maluti Primary School</title>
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
                <div class="user-class">Children: <?php echo count($children); ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item active">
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
                <h1><i class="fas fa-tachometer-alt"></i> Parent Dashboard</h1>
                <div class="welcome-text">
                    <i class="fas fa-heart"></i> Welcome back, <?php echo htmlspecialchars($parent['full_name'] ?? $_SESSION['username']); ?>!
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-child"></i>
                    </div>
                    <div class="stat-value"><?php echo count($children); ?></div>
                    <div class="stat-label">My Children</div>
                    <div class="stat-change">
                        <i class="fas fa-users"></i> Enrolled students
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-value"><?php echo count($notes); ?></div>
                    <div class="stat-label">New Notifications</div>
                    <div class="stat-change">
                        <i class="fas fa-envelope"></i> Recent updates
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo date('d M Y'); ?></div>
                    <div class="stat-label">Today's Date</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Stay updated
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
                        <span>Check Attendance</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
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

            <!-- My Children Section -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-child"></i> My Children</h3>
                    <i class="fas fa-users"></i>
                </div>
                
                <?php if ($children): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-id-card"></i> Student ID</th>
                                    <th><i class="fas fa-user"></i> Full Name</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($children as $c): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($c['student_id'] ?? 'N/A'); ?></td>
                                        <td><strong><?php echo htmlspecialchars($c['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c['class']); ?></td>
                                        <td class="action-buttons">
                                            <a href="view_attendance.php?student_id=<?php echo $c['uid']; ?>" class="btn btn-sm">
                                                <i class="fas fa-clock"></i> Attendance
                                            </a>
                                            <a href="view_results.php?student_id=<?php echo $c['uid']; ?>" class="btn btn-sm">
                                                <i class="fas fa-chart-line"></i> Results
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No children linked to your account yet. Please contact the school administrator.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Notifications -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bell"></i> Recent Notifications</h3>
                    <i class="fas fa-envelope"></i>
                </div>
                
                <?php if ($notes): ?>
                    <div class="notifications-list">
                        <?php foreach ($notes as $n): 
                            $priorityClass = '';
                            $priorityIcon = '';
                            if ($n['priority'] == 'high') {
                                $priorityClass = 'priority-high';
                                $priorityIcon = '<i class="fas fa-exclamation-circle"></i>';
                            } elseif ($n['priority'] == 'medium') {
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
                                        <?php echo htmlspecialchars($n['title']); ?>
                                    </h4>
                                    <span class="notification-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?php echo date('d M Y, H:i', strtotime($n['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="notification-body">
                                    <p><?php echo nl2br(htmlspecialchars($n['message'])); ?></p>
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

            <!-- Parent Resources -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Parent Resources</h3>
                    <i class="fas fa-life-ring"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-phone" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Contact School</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Call us at +266 5000 1234 for any inquiries.</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">School Calendar</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Check important dates and events.</p>
                    </div>
                    <div>
                        <i class="fas fa-envelope" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Contact Teachers</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Reach out to teachers via email.</p>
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
            .notification-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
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
