<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_parent();

// Get parent details
$stmt = $pdo->prepare("SELECT full_name FROM parent_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$parent = $stmt->fetch();

// Get children
$children = $pdo->prepare("
    SELECT sp.user_id AS uid, sp.full_name, sp.class, sp.student_id 
    FROM student_profiles sp 
    JOIN parent_student_links psl ON sp.user_id = psl.student_id 
    WHERE psl.parent_id = ?
");
$children->execute([$_SESSION['user_id']]);
$children = $children->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Function to get day order
function getDayOrder($day) {
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    return array_search($day, $days);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children's Schedule — Parent Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-calendar-alt"></i> Children's Schedule</h1>
                <a href="parent_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if (!$children): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No children linked to your account. Please contact the school administrator.
                </div>
            <?php endif; ?>

            <?php foreach ($children as $child): 
                // Fetch schedule for this child's class
                $sch = $pdo->prepare("
                    SELECT s.subject_name, s.room, s.start_time, s.end_time, s.day_of_week, tp.full_name AS teacher 
                    FROM schedules s 
                    JOIN student_profiles sp ON s.student_id = sp.user_id 
                    JOIN teacher_profiles tp ON s.teacher_id = tp.user_id 
                    WHERE sp.class = ? 
                    ORDER BY FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), s.start_time
                ");
                $sch->execute([$child['class']]);
                $rows = $sch->fetchAll();
                
                // Group schedule by day
                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                $scheduleByDay = [];
                foreach ($days as $day) {
                    $scheduleByDay[$day] = array_filter($rows, function($item) use ($day) {
                        return $item['day_of_week'] == $day;
                    });
                }
                
                // Calculate total classes per week
                $totalClasses = count($rows);
            ?>
                <!-- Child Stats Card -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-value"><?php echo htmlspecialchars($child['full_name']); ?></div>
                        <div class="stat-label">Student Name</div>
                        <div class="stat-change">
                            <i class="fas fa-id-card"></i> ID: <?php echo htmlspecialchars($child['student_id'] ?? 'N/A'); ?>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-value"><?php echo htmlspecialchars($child['class']); ?></div>
                        <div class="stat-label">Class</div>
                        <div class="stat-change">
                            <i class="fas fa-book"></i> Grade Level
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-value"><?php echo $totalClasses; ?></div>
                        <div class="stat-label">Weekly Classes</div>
                        <div class="stat-change">
                            <i class="fas fa-calendar-week"></i> Sessions per week
                        </div>
                    </div>
                </div>

                <!-- Schedule Display -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-calendar-week"></i> <?php echo htmlspecialchars($child['full_name']); ?> - Weekly Schedule</h3>
                        <i class="fas fa-clock"></i>
                    </div>
                    
                    <?php if ($rows): ?>
                        <!-- Day Navigation -->
                        <div class="day-nav">
                            <?php foreach ($days as $index => $day): ?>
                                <button class="day-btn <?php echo $index == 0 ? 'active' : ''; ?>" onclick="showDay('<?php echo $child['uid']; ?>', '<?php echo $day; ?>')">
                                    <i class="fas fa-calendar-day"></i> <?php echo $day; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Schedule by Day -->
                        <?php foreach ($days as $index => $day): ?>
                            <div id="day-<?php echo $child['uid']; ?>-<?php echo $day; ?>" class="day-schedule" style="display: <?php echo $index == 0 ? 'block' : 'none'; ?>;">
                                <h4 class="day-title"><i class="fas fa-calendar-day"></i> <?php echo $day; ?> Schedule</h4>
                                
                                <?php if (count($scheduleByDay[$day]) > 0): ?>
                                    <div class="table-wrapper">
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th><i class="fas fa-clock"></i> Time</th>
                                                    <th><i class="fas fa-book"></i> Subject</th>
                                                    <th><i class="fas fa-chalkboard-teacher"></i> Teacher</th>
                                                    <th><i class="fas fa-door-open"></i> Room</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($scheduleByDay[$day] as $r): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo date("h:i A", strtotime($r['start_time'])); ?></strong>
                                                            <br>
                                                            <small>to <?php echo date("h:i A", strtotime($r['end_time'])); ?></small>
                                                        </td>
                                                        <td><strong><?php echo htmlspecialchars($r['subject_name']); ?></strong></td>
                                                        <td><?php echo htmlspecialchars($r['teacher']); ?></td>
                                                        <td><?php echo htmlspecialchars($r['room']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No classes scheduled on <?php echo $day; ?>.
                                        <br><small>Enjoy the break!</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Today's Classes Summary -->
                        <?php 
                        $today = date('l');
                        $todayClasses = $scheduleByDay[$today] ?? [];
                        ?>
                        <div class="today-summary">
                            <h4><i class="fas fa-sun"></i> Today's Classes (<?php echo $today; ?>)</h4>
                            <?php if (count($todayClasses) > 0): ?>
                                <div class="today-classes">
                                    <?php foreach ($todayClasses as $class): ?>
                                        <div class="today-class-item">
                                            <div class="class-time">
                                                <i class="fas fa-clock"></i>
                                                <?php echo date("h:i A", strtotime($class['start_time'])); ?> - <?php echo date("h:i A", strtotime($class['end_time'])); ?>
                                            </div>
                                            <div class="class-info">
                                                <strong><?php echo htmlspecialchars($class['subject_name']); ?></strong>
                                                <span class="class-detail">
                                                    <i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($class['teacher']); ?>
                                                </span>
                                                <span class="class-detail">
                                                    <i class="fas fa-door-open"></i> Room <?php echo htmlspecialchars($class['room']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-coffee"></i> No classes scheduled for today.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No schedule found for <?php echo htmlspecialchars($child['full_name']); ?>'s class.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Schedule Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Schedule Information</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">School Hours</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Monday - Friday: 7:30 AM - 3:30 PM</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Term Dates</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Contact the school for term dates and holidays.</p>
                    </div>
                    <div>
                        <i class="fas fa-bell" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Announcements</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Check notifications for schedule changes.</p>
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
                    <a href="parent_dashboard.php" class="quick-action-btn">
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
        
        .day-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--border);
            padding-bottom: 10px;
        }
        
        .day-btn {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 8px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .day-btn:hover {
            background: var(--bg-hover);
            color: var(--text-primary);
        }
        
        .day-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .day-title {
            color: var(--text-primary);
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .today-summary {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }
        
        .today-summary h4 {
            color: var(--text-primary);
            margin-bottom: 15px;
        }
        
        .today-classes {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .today-class-item {
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            padding: 12px 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            border-left: 4px solid var(--primary);
        }
        
        .class-time {
            min-width: 130px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .class-info {
            flex: 1;
        }
        
        .class-detail {
            margin-left: 15px;
            color: var(--text-secondary);
            font-size: 0.85rem;
        }
        
        .class-detail i {
            margin-right: 4px;
            color: var(--primary);
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .day-nav {
                justify-content: center;
            }
            
            .day-btn {
                font-size: 0.8rem;
                padding: 6px 12px;
            }
            
            .today-class-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .class-time {
                width: 100%;
            }
            
            .class-detail {
                display: block;
                margin-left: 0;
                margin-top: 5px;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function showDay(childId, day) {
            // Hide all day schedules for this child
            var days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            days.forEach(function(d) {
                var element = document.getElementById('day-' + childId + '-' + d);
                if (element) element.style.display = 'none';
            });
            
            // Show selected day
            var selectedDay = document.getElementById('day-' + childId + '-' + day);
            if (selectedDay) selectedDay.style.display = 'block';
            
            // Update active button
            var buttons = document.querySelectorAll('.day-btn');
            buttons.forEach(function(btn) {
                btn.classList.remove('active');
                if (btn.textContent.trim() === day) {
                    btn.classList.add('active');
                }
            });
        }
    </script>
</body>
</html>
