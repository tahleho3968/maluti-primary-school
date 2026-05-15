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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children Attendance — Parent Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-clock"></i> Children Attendance</h1>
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
                $recs = $pdo->prepare("
                    SELECT a.date, a.status, tp.full_name AS teacher 
                    FROM attendance a 
                    JOIN teacher_profiles tp ON a.teacher_id = tp.user_id 
                    WHERE a.student_id = ? 
                    ORDER BY a.date DESC
                ");
                $recs->execute([$child['uid']]);
                $records = $recs->fetchAll();

                // Calculate statistics
                $total = count($records);
                $present = 0;
                $absent = 0;
                $late = 0;
                
                foreach ($records as $r) {
                    if ($r['status'] === 'Present') $present++;
                    elseif ($r['status'] === 'Absent') $absent++;
                    elseif ($r['status'] === 'Late') $late++;
                }
                
                $pct = $total > 0 ? round($present / $total * 100, 1) : 0;
                $attendanceColor = $pct >= 75 ? 'var(--success)' : ($pct >= 50 ? 'var(--warning)' : 'var(--danger)');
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
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-value" style="color: <?php echo $attendanceColor; ?>;"><?php echo $pct; ?>%</div>
                        <div class="stat-label">Attendance Rate</div>
                        <div class="stat-change">
                            <i class="fas fa-calendar-check"></i> <?php echo $present; ?> / <?php echo $total; ?> days
                        </div>
                    </div>
                </div>

                <!-- Attendance Details -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-list"></i> <?php echo htmlspecialchars($child['full_name']); ?> - Attendance Records</h3>
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    
                    <?php if ($records): ?>
                        <div class="attendance-summary">
                            <div class="summary-item">
                                <span class="summary-label">Present:</span>
                                <span class="summary-value" style="color: var(--success);"><?php echo $present; ?> days</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Absent:</span>
                                <span class="summary-value" style="color: var(--danger);"><?php echo $absent; ?> days</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Late:</span>
                                <span class="summary-value" style="color: var(--warning);"><?php echo $late; ?> days</span>
                            </div>
                        </div>
                        
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-calendar-day"></i> Date</th>
                                        <th><i class="fas fa-check-circle"></i> Status</th>
                                        <th><i class="fas fa-chalkboard-teacher"></i> Marked By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($records as $r): ?>
                                        <tr>
                                            <td><?php echo date("d M Y", strtotime($r['date'])); ?></td>
                                            <td style="color: <?php echo $r['status'] === 'Present' ? 'var(--success)' : ($r['status'] === 'Absent' ? 'var(--danger)' : 'var(--warning)'); ?>; font-weight: 600;">
                                                <?php if ($r['status'] === 'Present'): ?>
                                                    <i class="fas fa-check-circle"></i> Present
                                                <?php elseif ($r['status'] === 'Absent'): ?>
                                                    <i class="fas fa-times-circle"></i> Absent
                                                <?php else: ?>
                                                    <i class="fas fa-clock"></i> Late
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($r['teacher']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Attendance Progress Bar -->
                        <div style="margin-top: 20px;">
                            <div class="progress-label">
                                <span>Overall Attendance: <?php echo $pct; ?>%</span>
                                <?php if ($pct >= 75): ?>
                                    <span style="color: var(--success);">Good Standing</span>
                                <?php elseif ($pct >= 50): ?>
                                    <span style="color: var(--warning);">Needs Improvement</span>
                                <?php else: ?>
                                    <span style="color: var(--danger);">At Risk</span>
                                <?php endif; ?>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $attendanceColor; ?>;"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No attendance records found for <?php echo htmlspecialchars($child['full_name']); ?>.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Attendance Tips for Parents -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Attendance Tips for Parents</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Punctuality Matters</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Ensure your child arrives at school on time every day.</p>
                    </div>
                    <div>
                        <i class="fas fa-notes-medical" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Report Absences</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Notify the school when your child is absent due to illness.</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-check" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Regular Attendance</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Consistent attendance leads to better academic performance.</p>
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
        
        .attendance-summary {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            flex-wrap: wrap;
        }
        
        .summary-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .summary-label {
            font-weight: 600;
            color: var(--text-secondary);
        }
        
        .summary-value {
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .progress-bar-container {
            background: var(--border);
            border-radius: 10px;
            height: 10px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .attendance-summary {
                flex-direction: column;
                gap: 10px;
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
