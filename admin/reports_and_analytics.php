<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch classes from student_profiles
$classStmt = $pdo->query("SELECT DISTINCT class FROM student_profiles ORDER BY class");
$classes = $classStmt->fetchAll();

// Define available terms
$terms = ['Term 1', 'Term 2', 'Term 3'];

// Filter variables
$class = $_GET['class'] ?? '';
$term = $_GET['term'] ?? '';
$student_id = $_GET['student_id'] ?? '';

// Fetch students for selected class
$students = [];
if ($class) {
    $studentStmt = $pdo->prepare("SELECT user_id, student_id, full_name FROM student_profiles WHERE class = ?");
    $studentStmt->execute([$class]);
    $students = $studentStmt->fetchAll();
}

// Student report data
$studentReport = null;
$classPosition = null;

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
    <title>Reports & Analytics - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            border-bottom: 1px solid var(--border);
            padding-bottom: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .report-header h2 {
            color: var(--text-primary);
            font-size: 1.2rem;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .report-table th, .report-table td {
            padding: 12px;
            border: 1px solid var(--border);
            text-align: left;
        }

        .report-table th {
            background-color: var(--bg-elevated);
            color: var(--text-secondary);
        }

        .report-table td {
            color: var(--text-primary);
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

        .charts-container {
            display: grid;
            gap: 30px;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            margin-top: 30px;
        }

        canvas {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
        }
    </style>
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
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_teachers.php">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Manage Teachers</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_students.php">
                        <i class="fas fa-user-graduate"></i>
                        <span>Manage Students</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_parents.php">
                        <i class="fas fa-users"></i>
                        <span>Manage Parents</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="manage_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Class Schedules</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item active">
                    <a href="reports_and_analytics.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Reports & Analytics</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="fees_dashboard.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Fees Management</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="notifications.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Contact Messages</span>
                        <?php if ($totalMessages > 0): ?>
                            <span class="badge"><?php echo $totalMessages; ?></span>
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
                <h1><i class="fas fa-chart-line"></i> Reports & Analytics</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Report Generation Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-chart-bar"></i> Generate Academic Report</h3>
                    <i class="fas fa-file-alt"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Class</label>
                        <select name="class" required onchange="this.form.submit()">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['class'] ?>" <?= $class === $c['class'] ? 'selected' : '' ?>>
                                    <?= $c['class'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Term</label>
                        <select name="term" required>
                            <option value="">-- Select Term --</option>
                            <?php foreach ($terms as $t): ?>
                                <option value="<?= $t ?>" <?= $term === $t ? 'selected' : '' ?>>
                                    <?= $t ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student (Optional)</label>
                        <select name="student_id" <?= !$class ? 'disabled' : '' ?>>
                            <option value="">-- All Students (Class Analytics) --</option>
                            <?php foreach ($students as $s): ?>
                                <option value="<?= $s['user_id'] ?>" <?= $student_id == $s['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['full_name']) ?> (<?= $s['student_id'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($class && $term): ?>
                <?php
                // Fetch individual student report if selected
                if ($student_id) {
                    // Get student details
                    $stmt = $pdo->prepare("
                        SELECT student_id, full_name, class 
                        FROM student_profiles 
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$student_id]);
                    $studentReport = $stmt->fetch();

                    // Get exam results
                    $examStmt = $pdo->prepare("
                        SELECT r.subject, e.exam_type, r.score, r.grade 
                        FROM exam_results r
                        JOIN exams e ON r.exam_id = e.exam_id
                        WHERE r.student_id = ? AND e.term = ?
                    ");
                    $examStmt->execute([$student_id, $term]);
                    $exams = $examStmt->fetchAll();

                    // Calculate average
                    $total = 0;
                    foreach ($exams as $exam) {
                        $total += $exam['score'];
                    }
                    $average = count($exams) ? round($total / count($exams), 0) : 0;

                    // Get class position
                    $rankStmt = $pdo->prepare("
                        SELECT sp.user_id, AVG(er.score) as avg_score
                        FROM exam_results er
                        JOIN exams e ON er.exam_id = e.exam_id
                        JOIN student_profiles sp ON er.student_id = sp.user_id
                        WHERE e.term = ? AND sp.class = ?
                        GROUP BY sp.user_id
                        ORDER BY avg_score DESC
                    ");
                    $rankStmt->execute([$term, $class]);
                    $rankings = $rankStmt->fetchAll();
                    
                    $position = array_search($student_id, array_column($rankings, 'user_id')) + 1;
                }
                ?>

                <?php if ($studentReport): ?>
                    <!-- Individual Student Report -->
                    <div class="report-card">
                        <div class="report-header">
                            <h2><i class="fas fa-user-graduate"></i> Report & Analysis - <?= $term ?> <?= date('Y') ?></h2>
                            <button class="print-btn" onclick="window.print()">
                                <i class="fas fa-print"></i> Print Report
                            </button>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                            <div><strong>Student:</strong> <?= htmlspecialchars($studentReport['full_name']) ?></div>
                            <div><strong>Student ID:</strong> <?= htmlspecialchars($studentReport['student_id']) ?></div>
                            <div><strong>Class:</strong> <?= htmlspecialchars($studentReport['class']) ?></div>
                            <div><strong>Average Score:</strong> <?= $average ?>%</div>
                            <div><strong>Class Position:</strong> <?= $position ?> / <?= count($rankings) ?></div>
                        </div>

                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Exam Type</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exams as $exam): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($exam['subject']) ?></td>
                                        <td><?= htmlspecialchars($exam['exam_type']) ?></td>
                                        <td><?= $exam['score'] ?> / 100</td>
                                        <td>
                                            <?php 
                                            $gradeColor = match($exam['grade']) {
                                                'A+', 'A' => 'var(--success)',
                                                'B', 'C' => 'var(--info)',
                                                'D' => 'var(--warning)',
                                                default => 'var(--danger)'
                                            };
                                            ?>
                                            <span style="color: <?= $gradeColor ?>; font-weight: 600;">
                                                <?= $exam['grade'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <p><strong>Remarks:</strong> 
                            <?php if ($average >= 80): ?>
                                <span style="color: var(--success);">🏆 Excellent performance! Keep up the great work!</span>
                            <?php elseif ($average >= 60): ?>
                                <span style="color: var(--info);">👍 Good work! You're on the right track.</span>
                            <?php elseif ($average >= 40): ?>
                                <span style="color: var(--warning);">⚠️ Needs improvement. More effort required.</span>
                            <?php else: ?>
                                <span style="color: var(--danger);">🔴 At risk - urgent support needed. Please see your teacher.</span>
                            <?php endif; ?>
                        </p>
                        <p><em><i class="fas fa-calendar-alt"></i> Generated on <?= date('d M Y, H:i') ?></em></p>
                    </div>
                <?php else: ?>
                    <!-- Class Analytics Charts -->
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <h3><i class="fas fa-chart-pie"></i> Class Analytics - <?= htmlspecialchars($class) ?> | <?= htmlspecialchars($term) ?></h3>
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="charts-container">
                            <canvas id="examBarChart" width="400" height="300"></canvas>
                            <canvas id="attendancePieChart" width="400" height="300"></canvas>
                            <canvas id="feePieChart" width="400" height="300"></canvas>
                        </div>
                    </div>
                <?php endif; ?>

                <?php
                // Analytics code for class reports
                if (!$student_id) {
                    include 'class_analytics.php'; 
                }
                ?>
                
            <?php elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && ($class || $term)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> Please select both class and term to generate analytics.
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script>
        // Enable student dropdown when class is selected
        const classSelect = document.querySelector('select[name="class"]');
        const studentSelect = document.querySelector('select[name="student_id"]');
        
        if (classSelect) {
            classSelect.addEventListener('change', function() {
                if (studentSelect) {
                    studentSelect.disabled = !this.value;
                }
                this.form.submit();
            });
        }
        
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
