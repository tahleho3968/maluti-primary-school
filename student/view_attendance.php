<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Fetch student's details
$stmt = $pdo->prepare("SELECT full_name, class, student_id FROM student_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student profile not found.";
    exit();
}

// Fetch attendance records for the logged-in student
$attendanceStmt = $pdo->prepare("
    SELECT a.date, a.status, tp.full_name AS teacher
    FROM attendance a
    JOIN teacher_profiles tp ON a.teacher_id = tp.user_id
    WHERE a.student_id = ?
    ORDER BY a.date DESC
");
$attendanceStmt->execute([$_SESSION['user_id']]);
$records = $attendanceStmt->fetchAll();

// Calculate attendance statistics
$totalDays = count($records);
$presentDays = count(array_filter($records, fn($r) => $r['status'] == 'Present'));
$absentDays = count(array_filter($records, fn($r) => $r['status'] == 'Absent'));
$lateDays = count(array_filter($records, fn($r) => $r['status'] == 'Late'));
$attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;

// Group attendance by month
$attendanceByMonth = [];
foreach ($records as $record) {
    $month = date('F Y', strtotime($record['date']));
    if (!isset($attendanceByMonth[$month])) {
        $attendanceByMonth[$month] = [];
    }
    $attendanceByMonth[$month][] = $record;
}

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
    <title>My Attendance - Maluti Primary School</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-clock"></i> My Attendance Record</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Attendance Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value" style="color: <?= $attendanceRate >= 75 ? 'var(--success)' : ($attendanceRate >= 50 ? 'var(--warning)' : 'var(--danger)') ?>;">
                        <?= $attendanceRate ?>%
                    </div>
                    <div class="stat-label">Attendance Rate</div>
                    <div class="stat-change">
                        <i class="fas fa-percent"></i> Overall
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value" style="color: var(--success);"><?= $presentDays ?></div>
                    <div class="stat-label">Present Days</div>
                    <div class="stat-change">
                        <i class="fas fa-check-circle"></i> Attended
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <div class="stat-value" style="color: var(--danger);"><?= $absentDays ?></div>
                    <div class="stat-label">Absent Days</div>
                    <div class="stat-change">
                        <i class="fas fa-times-circle"></i> Missed
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-value" style="color: var(--warning);"><?= $lateDays ?></div>
                    <div class="stat-label">Late Arrivals</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Came late
                    </div>
                </div>
            </div>

            <!-- Recent Attendance Records -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Recent Attendance Records</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                
                <?php if (count($records) > 0): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-calendar-day"></i> Date</th>
                                    <th><i class="fas fa-check-circle"></i> Status</th>
                                    <th><i class="fas fa-chalkboard-teacher"></i> Marked By</th>
                                    <th><i class="fas fa-info-circle"></i> Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $row): 
                                    $statusColor = match($row['status']) {
                                        'Present' => 'var(--success)',
                                        'Absent' => 'var(--danger)',
                                        'Late' => 'var(--warning)',
                                        default => 'var(--text-secondary)'
                                    };
                                    $statusIcon = match($row['status']) {
                                        'Present' => 'fa-check-circle',
                                        'Absent' => 'fa-times-circle',
                                        'Late' => 'fa-clock',
                                        default => 'fa-question-circle'
                                    };
                                ?>
                                    <tr>
                                        <td><?= date("d M Y", strtotime($row['date'])) ?></td>
                                        <td style="color: <?= $statusColor ?>; font-weight: 600;">
                                            <i class="fas <?= $statusIcon ?>"></i> <?= $row['status'] ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['teacher']) ?></td>
                                        <td>
                                            <?php if ($row['status'] == 'Present'): ?>
                                                <span style="color: var(--success);">Present for class</span>
                                            <?php elseif ($row['status'] == 'Absent'): ?>
                                                <span style="color: var(--danger);">Absent - Please check with teacher</span>
                                            <?php else: ?>
                                                <span style="color: var(--warning);">Arrived late to class</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No attendance records found. Your attendance will appear here once recorded.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Monthly Attendance Summary -->
            <?php if (count($attendanceByMonth) > 0): ?>
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-chart-bar"></i> Monthly Attendance Summary</h3>
                        <i class="fas fa-calendar-month"></i>
                    </div>
                    <div class="monthly-summary">
                        <?php foreach ($attendanceByMonth as $month => $monthRecords): 
                            $monthTotal = count($monthRecords);
                            $monthPresent = count(array_filter($monthRecords, fn($r) => $r['status'] == 'Present'));
                            $monthRate = $monthTotal > 0 ? round(($monthPresent / $monthTotal) * 100, 1) : 0;
                            $barColor = $monthRate >= 75 ? 'var(--success)' : ($monthRate >= 50 ? 'var(--warning)' : 'var(--danger)');
                        ?>
                            <div class="month-card">
                                <div class="month-header">
                                    <span class="month-name"><i class="fas fa-calendar-alt"></i> <?= $month ?></span>
                                    <span class="month-rate" style="color: <?= $barColor ?>;"><?= $monthRate ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $monthRate ?>%; background: <?= $barColor ?>;"></div>
                                </div>
                                <div class="month-stats">
                                    <span><i class="fas fa-check-circle" style="color: var(--success);"></i> Present: <?= $monthPresent ?></span>
                                    <span><i class="fas fa-times-circle" style="color: var(--danger);"></i> Absent: <?= $monthTotal - $monthPresent ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Attendance Tips -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Attendance Tips</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Be on Time</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Arrive before class starts to avoid being marked late.</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-check" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Regular Attendance</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Regular attendance helps you stay on top of your studies.</p>
                    </div>
                    <div>
                        <i class="fas fa-notes-medical" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Absence Notification</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Inform your teacher in advance if you'll be absent.</p>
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
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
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
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        .monthly-summary {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .month-card {
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            padding: 15px;
        }
        
        .month-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .month-name {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .month-rate {
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .progress-bar {
            background: var(--border);
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        .month-stats {
            display: flex;
            gap: 20px;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .month-stats i {
            margin-right: 5px;
        }
        
        @media (max-width: 768px) {
            .month-stats {
                flex-direction: column;
                gap: 5px;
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
