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

// Get filter values
$subject_filter = $_GET['subject'] ?? '';
$grade_filter = $_GET['grade'] ?? '';

// Fetch results for this teacher with filters
$sql = "SELECT er.*, sp.full_name AS student_name, sp.class, e.subject, e.exam_type, e.term
        FROM exam_results er
        JOIN student_profiles sp ON er.student_id = sp.user_id
        JOIN exams e ON er.exam_id = e.exam_id
        WHERE er.teacher_id = ?";

$params = [$teacher_id];

if ($subject_filter) {
    $sql .= " AND e.subject = ?";
    $params[] = $subject_filter;
}
if ($grade_filter) {
    $sql .= " AND er.grade = ?";
    $params[] = $grade_filter;
}

$sql .= " ORDER BY e.subject, sp.full_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

// Get unique subjects for filter
$subjectsStmt = $pdo->prepare("SELECT DISTINCT subject FROM exams WHERE teacher_id = ?");
$subjectsStmt->execute([$teacher_id]);
$subjects = $subjectsStmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$totalResults = count($results);
$averageScore = 0;
$gradeDistribution = ['A+' => 0, 'A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

foreach ($results as $result) {
    $averageScore += $result['score'];
    if (isset($gradeDistribution[$result['grade']])) {
        $gradeDistribution[$result['grade']]++;
    }
}
$averageScore = $totalResults > 0 ? round($averageScore / $totalResults, 1) : 0;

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
    <title>View Results - Teacher Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-chart-line"></i> Exam Results</h1>
                <div class="header-actions">
                    <a href="add_results.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Add Results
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
                    <div class="stat-value"><?= $totalResults ?></div>
                    <div class="stat-label">Total Results</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> Submitted
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-simple"></i>
                    </div>
                    <div class="stat-value"><?= $averageScore ?>%</div>
                    <div class="stat-label">Average Score</div>
                    <div class="stat-change">
                        <i class="fas fa-percent"></i> Class average
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-value"><?= $gradeDistribution['A'] + $gradeDistribution['A+'] ?></div>
                    <div class="stat-label">A Grades</div>
                    <div class="stat-change">
                        <i class="fas fa-trophy"></i> Excellent performance
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter Results</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Subject</label>
                        <select name="subject">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?= htmlspecialchars($subject) ?>" <?= $subject_filter == $subject ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Grade</label>
                        <select name="grade">
                            <option value="">All Grades</option>
                            <option value="A+" <?= $grade_filter == 'A+' ? 'selected' : '' ?>>A+ (90-100)</option>
                            <option value="A" <?= $grade_filter == 'A' ? 'selected' : '' ?>>A (80-89)</option>
                            <option value="B" <?= $grade_filter == 'B' ? 'selected' : '' ?>>B (70-79)</option>
                            <option value="C" <?= $grade_filter == 'C' ? 'selected' : '' ?>>C (60-69)</option>
                            <option value="D" <?= $grade_filter == 'D' ? 'selected' : '' ?>>D (50-59)</option>
                            <option value="F" <?= $grade_filter == 'F' ? 'selected' : '' ?>>F (Below 50)</option>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="view_results.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Exam Results</h3>
                    <i class="fas fa-chart-line"></i>
                </div>
                
                <?php if (count($results) > 0): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user-graduate"></i> Student</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-book"></i> Subject</th>
                                    <th><i class="fas fa-tag"></i> Exam Type</th>
                                    <th><i class="fas fa-calendar-alt"></i> Term</th>
                                    <th><i class="fas fa-star"></i> Score</th>
                                    <th><i class="fas fa-percent"></i> Percentage</th>
                                    <th><i class="fas fa-star"></i> Grade</th>
                                    <th><i class="fas fa-comment"></i> Remarks</th>
                                    <th><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $row): 
                                    $percentage = ($row['score'] / $row['total_marks']) * 100;
                                    $gradeColor = match($row['grade']) {
                                        'A+', 'A' => 'var(--success)',
                                        'B', 'C' => 'var(--info)',
                                        'D' => 'var(--warning)',
                                        default => 'var(--danger)'
                                    };
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                                        <td><?= htmlspecialchars($row['class']) ?></td>
                                        <td><?= htmlspecialchars($row['subject']) ?></td>
                                        <td><?= htmlspecialchars($row['exam_type']) ?></td>
                                        <td><?= htmlspecialchars($row['term']) ?></td>
                                        <td><?= $row['score'] ?> / <?= $row['total_marks'] ?></td>
                                        <td><?= round($percentage, 1) ?>%</td>
                                        <td style="color: <?= $gradeColor ?>; font-weight: 600;">
                                            <?= $row['grade'] ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['remarks'] ?: '—') ?></td>
                                        <td class="action-buttons">
                                            <a href="edit_result.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="generate_report_card.php?student_id=<?= $row['student_id'] ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-print"></i> Report
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No results found. 
                        <a href="add_results.php" style="color: var(--primary);">Click here</a> to add your first exam results.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Grade Distribution Summary -->
            <?php if ($totalResults > 0): ?>
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-chart-pie"></i> Grade Distribution</h3>
                    <i class="fas fa-star"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--success);"><?= $gradeDistribution['A+'] + $gradeDistribution['A'] ?></div>
                        <div style="color: var(--text-secondary);">A Grades</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--info);"><?= $gradeDistribution['B'] + $gradeDistribution['C'] ?></div>
                        <div style="color: var(--text-secondary);">B-C Grades</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--warning);"><?= $gradeDistribution['D'] ?></div>
                        <div style="color: var(--text-secondary);">D Grade</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--danger);"><?= $gradeDistribution['F'] ?></div>
                        <div style="color: var(--text-secondary);">F Grade</div>
                    </div>
                </div>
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
                    <a href="generate_report_card.php" class="quick-action-btn">
                        <i class="fas fa-print"></i>
                        <span>Generate Report</span>
                    </a>
                    <a href="view_exams.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>View Exams</span>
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
