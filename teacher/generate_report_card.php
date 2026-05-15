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

$message = "";
$student_results = [];
$student_name = "";
$student_class = "";
$average = null;
$selected_student_id = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['student_id'])) {
    $selected_student_id = $_POST['student_id'];

    // Get student full name and class
    $nameStmt = $pdo->prepare("SELECT full_name, class FROM student_profiles WHERE user_id = ?");
    $nameStmt->execute([$selected_student_id]);
    $student = $nameStmt->fetch();
    $student_name = $student['full_name'] ?? "Unknown Student";
    $student_class = $student['class'] ?? "N/A";

    // Fetch exam results for this student by this teacher
    $stmt = $pdo->prepare("
        SELECT er.*, e.subject, e.exam_type, e.term, e.exam_date, e.total_marks as exam_total_marks
        FROM exam_results er
        JOIN exams e ON er.exam_id = e.exam_id
        WHERE er.student_id = ? AND er.teacher_id = ?
        ORDER BY e.exam_date DESC
    ");
    $stmt->execute([$selected_student_id, $teacher_id]);
    $student_results = $stmt->fetchAll();

    // Calculate average score
    if ($student_results) {
        $totalScore = 0;
        $totalSubjects = count($student_results);
        foreach ($student_results as $result) {
            $totalScore += $result['score'];
        }
        $average = round($totalScore / $totalSubjects, 2);
    }
}

// Fetch distinct students with results submitted by this teacher
$studentsStmt = $pdo->prepare("
    SELECT DISTINCT sp.user_id, sp.full_name, sp.class
    FROM student_profiles sp
    JOIN exam_results er ON sp.user_id = er.student_id
    WHERE er.teacher_id = ?
    ORDER BY sp.full_name
");
$studentsStmt->execute([$teacher_id]);
$students = $studentsStmt->fetchAll();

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
    <title>Generate Report Card - Teacher Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-file-alt"></i> Generate Report Card</h1>
                <a href="teacher_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?= count($students) ?></div>
                    <div class="stat-label">Students with Results</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> Have exam data
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-print"></i>
                    </div>
                    <div class="stat-value">Ready</div>
                    <div class="stat-label">Generate Reports</div>
                    <div class="stat-change">
                        <i class="fas fa-check-circle"></i> Select student
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-value"><?= date('d M Y') ?></div>
                    <div class="stat-label">Today's Date</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Report generation
                    </div>
                </div>
            </div>

            <!-- Student Selection Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-user-graduate"></i> Select Student</h3>
                    <i class="fas fa-file-alt"></i>
                </div>
                <form method="POST" class="form-grid">
                    <div class="form-group full-width">
                        <label><i class="fas fa-users"></i> Choose Student</label>
                        <select name="student_id" id="student_id" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['user_id'] ?>" <?= ($selected_student_id == $student['user_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($student['full_name']) ?> (<?= htmlspecialchars($student['class']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-print"></i> Generate Report Card
                        </button>
                    </div>
                </form>
            </div>

            <!-- Report Card Display -->
            <?php if (!empty($student_results)): ?>
                <div class="report-card" id="reportCard">
                    <div class="report-header">
                        <div>
                            <h2><i class="fas fa-school"></i> <?= APP_NAME ?></h2>
                            <p>Academic Progress Report</p>
                        </div>
                        <div style="text-align: right;">
                            <button class="print-btn" onclick="printReportCard()">
                                <i class="fas fa-print"></i> Print / Save as PDF
                            </button>
                        </div>
                    </div>

                    <div class="student-info">
                        <div class="info-row">
                            <strong>Student Name:</strong> <?= htmlspecialchars($student_name) ?>
                            <strong>Class:</strong> <?= htmlspecialchars($student_class) ?>
                        </div>
                        <div class="info-row">
                            <strong>Report Date:</strong> <?= date('d M Y') ?>
                            <strong>Teacher:</strong> <?= htmlspecialchars($teacher['full_name']) ?>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Exam Type</th>
                                    <th>Term</th>
                                    <th>Score</th>
                                    <th>Total Marks</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($student_results as $result): 
                                    $percentage = ($result['score'] / $result['total_marks']) * 100;
                                    $gradeColor = match($result['grade']) {
                                        'A+', 'A' => 'var(--success)',
                                        'B', 'C' => 'var(--info)',
                                        'D' => 'var(--warning)',
                                        default => 'var(--danger)'
                                    };
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($result['subject']) ?></td>
                                        <td><?= htmlspecialchars($result['exam_type']) ?></td>
                                        <td><?= htmlspecialchars($result['term']) ?></td>
                                        <td><?= $result['score'] ?> / <?= $result['total_marks'] ?></td>
                                        <td><?= round($percentage, 1) ?>%</td>
                                        <td style="color: <?= $gradeColor ?>; font-weight: 700;">
                                            <?= $result['grade'] ?>
                                        </td>
                                        <td><?= htmlspecialchars($result['remarks'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="5"><strong>Overall Average</strong></td>
                                    <td colspan="3"><strong style="color: var(--primary);"><?= $average ?>%</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="performance-summary">
                        <h3><i class="fas fa-chart-line"></i> Performance Summary</h3>
                        <?php 
                        $performanceMessage = '';
                        $performanceColor = '';
                        if ($average >= 80) {
                            $performanceMessage = 'Excellent performance! Keep up the great work!';
                            $performanceColor = 'var(--success)';
                        } elseif ($average >= 60) {
                            $performanceMessage = 'Good work! You\'re on the right track.';
                            $performanceColor = 'var(--info)';
                        } elseif ($average >= 40) {
                            $performanceMessage = 'Needs improvement. More effort required.';
                            $performanceColor = 'var(--warning)';
                        } else {
                            $performanceMessage = 'At risk - urgent support needed. Please see your teacher.';
                            $performanceColor = 'var(--danger)';
                        }
                        ?>
                        <p style="color: <?= $performanceColor ?>; font-size: 1rem;">
                            <i class="fas fa-info-circle"></i> <?= $performanceMessage ?>
                        </p>
                    </div>

                    <div class="report-footer">
                        <p>This is a computer-generated report. Please contact the school for any corrections.</p>
                        <p>&copy; <?= date('Y') ?> <?= APP_NAME ?> - All Rights Reserved</p>
                    </div>
                </div>
            <?php elseif ($_SERVER["REQUEST_METHOD"] === "POST"): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> No results found for the selected student.
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="add_results.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Results</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
                    </a>
                    <a href="view_students.php" class="quick-action-btn">
                        <i class="fas fa-users"></i>
                        <span>View Students</span>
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
        .report-card {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 25px;
            margin: 25px 0;
            box-shadow: var(--shadow-md);
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .report-header h2 {
            color: var(--text-primary);
            margin: 0;
        }

        .report-header p {
            color: var(--text-secondary);
            margin: 5px 0 0;
        }

        .student-info {
            background: var(--bg-elevated);
            padding: 15px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .info-row strong {
            color: var(--primary);
            min-width: 110px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th,
        .report-table td {
            padding: 10px;
            border: 1px solid var(--border);
            text-align: left;
        }

        .report-table th {
            background: var(--bg-elevated);
            color: var(--text-secondary);
        }

        .report-table td {
            color: var(--text-primary);
        }

        .report-table tfoot td {
            background: var(--bg-elevated);
            font-weight: bold;
        }

        .performance-summary {
            margin-top: 20px;
            padding: 15px;
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
        }

        .performance-summary h3 {
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .report-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .print-btn {
            background: var(--success);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            font-size: 0.85rem;
        }

        .print-btn:hover {
            background: #18a84f;
        }

        .alert-warning {
            background: var(--warning-dim);
            color: var(--warning);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--warning);
        }

        @media print {
            .sidebar, .menu-toggle, .content-header, .stats-grid, .dashboard-card:not(:has(.report-card)), 
            .quick-actions, footer, .print-btn, .theme-switch, .header-actions {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            
            .report-card {
                box-shadow: none;
                padding: 0;
            }
            
            body, .dashboard-layout, .main-content {
                background: white;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function printReportCard() {
            window.print();
        }
    </script>
</body>
</html>
