<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT e.*, sp.full_name AS student_name, sp.class
    FROM exams e
    JOIN student_profiles sp ON e.student_id = sp.user_id
    WHERE e.teacher_id = ?
    ORDER BY e.exam_date DESC
");
$stmt->execute([$teacher_id]);
$exams = $stmt->fetchAll();

// Calculate statistics
$totalExams = count($exams);
$upcomingExams = 0;
$pastExams = 0;
$today = date('Y-m-d');

foreach ($exams as $exam) {
    if ($exam['exam_date'] >= $today) {
        $upcomingExams++;
    } else {
        $pastExams++;
    }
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
    <title>View Exams - Teacher Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-pen-alt"></i> View Assigned Exams</h1>
                <div class="header-actions">
                    <a href="add_exam.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Add New Exam
                    </a>
                    <a href="teacher_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?= $totalExams ?></div>
                    <div class="stat-label">Total Exams</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> All time
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <div class="stat-value" style="color: var(--warning);"><?= $upcomingExams ?></div>
                    <div class="stat-label">Upcoming Exams</div>
                    <div class="stat-change">
                        <i class="fas fa-hourglass-half"></i> Scheduled
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="stat-value" style="color: var(--info);"><?= $pastExams ?></div>
                    <div class="stat-label">Past Exams</div>
                    <div class="stat-change">
                        <i class="fas fa-check-double"></i> Completed
                    </div>
                </div>
            </div>

            <!-- Exams Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Exam List</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                
                <?php if (count($exams) > 0): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user-graduate"></i> Student</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-book"></i> Subject</th>
                                    <th><i class="fas fa-tag"></i> Exam Type</th>
                                    <th><i class="fas fa-calendar-alt"></i> Term</th>
                                    <th><i class="fas fa-star"></i> Total Marks</th>
                                    <th><i class="fas fa-calendar-day"></i> Exam Date</th>
                                    <th><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exams as $exam): 
                                    $isUpcoming = $exam['exam_date'] >= date('Y-m-d');
                                    $dateClass = $isUpcoming ? 'var(--warning)' : 'var(--info)';
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($exam['student_name']) ?></td>
                                        <td><?= htmlspecialchars($exam['class']) ?></td>
                                        <td><?= htmlspecialchars($exam['subject']) ?></td>
                                        <td>
                                            <?php if ($exam['exam_type'] == 'Test'): ?>
                                                <span style="color: var(--info);">📝 Test</span>
                                            <?php elseif ($exam['exam_type'] == 'Mid-Term'): ?>
                                                <span style="color: var(--warning);">📖 Mid-Term</span>
                                            <?php else: ?>
                                                <span style="color: var(--danger);">🎓 Final</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($exam['term']) ?></td>
                                        <td><?= htmlspecialchars($exam['total_marks']) ?></td>
                                        <td> style="color: <?= $dateClass ?>;">
                                            <i class="fas fa-calendar"></i> <?= date("d M Y", strtotime($exam['exam_date'])) ?>
                                            <?php if ($isUpcoming): ?>
                                                <br><small><?= ceil((strtotime($exam['exam_date']) - time()) / 86400) ?> days left</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="add_results.php?exam_id=<?= $exam['exam_id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-plus-circle"></i> Add Results
                                            </a>
                                            <a href="view_results.php?exam_id=<?= $exam['exam_id'] ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-chart-line"></i> View Results
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No exams have been assigned yet. 
                        <a href="add_exam.php" style="color: var(--primary);">Click here</a> to add your first exam.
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
                    <a href="add_exam.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New Exam</span>
                    </a>
                    <a href="add_results.php" class="quick-action-btn">
                        <i class="fas fa-edit"></i>
                        <span>Add Results</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
                    </a>
                    <a href="generate_report_card.php" class="quick-action-btn">
                        <i class="fas fa-print"></i>
                        <span>Generate Report</span>
                    </a>
                </div>
            </div>

            <!-- Exam Tips -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Exam Tips</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-calendar" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Plan Ahead:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Schedule exams at least 2 weeks in advance.</p>
                    </div>
                    <div>
                        <i class="fas fa-chart-line" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Record Results:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Enter exam results as soon as possible after grading.</p>
                    </div>
                    <div>
                        <i class="fas fa-file-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Generate Reports:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Use report cards to communicate progress to parents.</p>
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
        .btn-sm {
            padding: 4px 8px;
            font-size: 0.75rem;
            margin: 0 2px;
        }
        
        .btn-info {
            background: var(--info);
            color: white;
        }
        
        .btn-info:hover {
            background: #2c7cb6;
        }
        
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
        
        @media (max-width: 768px) {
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
