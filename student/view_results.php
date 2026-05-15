<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Get student's details
$stmt = $pdo->prepare("SELECT full_name, class, student_id FROM student_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student profile not found.";
    exit();
}

// Fetch exam results with exam and teacher info
$resultStmt = $pdo->prepare("
    SELECT er.subject, er.score, er.total_marks, er.grade, er.remarks,
           tp.full_name AS teacher, e.exam_type, e.term, e.exam_date, e.exam_id
    FROM exam_results er
    JOIN exams e ON er.exam_id = e.exam_id
    JOIN teacher_profiles tp ON er.teacher_id = tp.user_id
    WHERE er.student_id = ?
    ORDER BY e.exam_date DESC
");
$resultStmt->execute([$_SESSION['user_id']]);
$results = $resultStmt->fetchAll();

// Calculate statistics
$totalResults = count($results);
$totalScore = 0;
$totalPossible = 0;
$gradeDistribution = ['A+' => 0, 'A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
$subjectScores = [];

foreach ($results as $result) {
    $totalScore += $result['score'];
    $totalPossible += $result['total_marks'];
    if (isset($gradeDistribution[$result['grade']])) {
        $gradeDistribution[$result['grade']]++;
    }
    
    // Track best subject
    $percentage = ($result['score'] / $result['total_marks']) * 100;
    if (!isset($subjectScores[$result['subject']]) || $percentage > $subjectScores[$result['subject']]) {
        $subjectScores[$result['subject']] = $percentage;
    }
}

$overallPercentage = $totalPossible > 0 ? round(($totalScore / $totalPossible) * 100, 1) : 0;
$bestSubject = !empty($subjectScores) ? array_keys($subjectScores, max($subjectScores))[0] : 'N/A';

// Group results by term
$resultsByTerm = [];
foreach ($results as $result) {
    $term = $result['term'];
    if (!isset($resultsByTerm[$term])) {
        $resultsByTerm[$term] = [];
    }
    $resultsByTerm[$term][] = $result;
}

// Function to get grade color class
function getGradeColor($grade) {
    switch($grade) {
        case 'A+':
        case 'A':
            return 'success';
        case 'B':
        case 'C':
            return 'info';
        case 'D':
            return 'warning';
        default:
            return 'danger';
    }
}

// Function to get exam type icon and color
function getExamTypeStyle($type) {
    switch($type) {
        case 'Test':
            return ['icon' => '📝', 'color' => 'info'];
        case 'Mid-Term':
            return ['icon' => '📖', 'color' => 'warning'];
        default:
            return ['icon' => '🎓', 'color' => 'danger'];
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
    <title>My Results - Maluti Primary School</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-chart-line"></i> My Exam Results</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Performance Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value" style="color: <?php echo $overallPercentage >= 70 ? 'var(--success)' : ($overallPercentage >= 50 ? 'var(--warning)' : 'var(--danger)'); ?>;">
                        <?php echo $overallPercentage; ?>%
                    </div>
                    <div class="stat-label">Overall Average</div>
                    <div class="stat-change">
                        <i class="fas fa-percent"></i> All subjects
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $totalResults; ?></div>
                    <div class="stat-label">Total Assessments</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-bar"></i> Completed
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-value"><?php echo htmlspecialchars($bestSubject); ?></div>
                    <div class="stat-label">Best Subject</div>
                    <div class="stat-change">
                        <i class="fas fa-star"></i> Highest score
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-value"><?php echo $gradeDistribution['A'] + $gradeDistribution['A+']; ?></div>
                    <div class="stat-label">A Grades</div>
                    <div class="stat-change">
                        <i class="fas fa-award"></i> Excellent work!
                    </div>
                </div>
            </div>

            <!-- Grade Distribution Chart -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-chart-pie"></i> Grade Distribution</h3>
                    <i class="fas fa-star"></i>
                </div>
                <div class="grade-distribution">
                    <div class="grade-item">
                        <span class="grade-label A">A+ / A</span>
                        <div class="grade-bar">
                            <div class="grade-fill A-fill" style="width: <?php echo ($gradeDistribution['A+'] + $gradeDistribution['A']) / max(1, $totalResults) * 100; ?>%"></div>
                        </div>
                        <span class="grade-count"><?php echo $gradeDistribution['A'] + $gradeDistribution['A+']; ?></span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-label B">B</span>
                        <div class="grade-bar">
                            <div class="grade-fill B-fill" style="width: <?php echo $gradeDistribution['B'] / max(1, $totalResults) * 100; ?>%"></div>
                        </div>
                        <span class="grade-count"><?php echo $gradeDistribution['B']; ?></span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-label C">C</span>
                        <div class="grade-bar">
                            <div class="grade-fill C-fill" style="width: <?php echo $gradeDistribution['C'] / max(1, $totalResults) * 100; ?>%"></div>
                        </div>
                        <span class="grade-count"><?php echo $gradeDistribution['C']; ?></span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-label D">D</span>
                        <div class="grade-bar">
                            <div class="grade-fill D-fill" style="width: <?php echo $gradeDistribution['D'] / max(1, $totalResults) * 100; ?>%"></div>
                        </div>
                        <span class="grade-count"><?php echo $gradeDistribution['D']; ?></span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-label F">F</span>
                        <div class="grade-bar">
                            <div class="grade-fill F-fill" style="width: <?php echo $gradeDistribution['F'] / max(1, $totalResults) * 100; ?>%"></div>
                        </div>
                        <span class="grade-count"><?php echo $gradeDistribution['F']; ?></span>
                    </div>
                </div>
            </div>

            <!-- Results by Term Tabs -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Results by Term</h3>
                    <i class="fas fa-chart-line"></i>
                </div>

                <?php if (count($results) > 0): ?>
                    <!-- Term Navigation -->
                    <div class="term-nav">
                        <?php 
                        $terms = array_keys($resultsByTerm);
                        foreach ($terms as $index => $term): 
                        ?>
                            <button class="term-btn <?php echo $index == 0 ? 'active' : ''; ?>" onclick="showTerm('<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $term); ?>')">
                                <i class="fas fa-bookmark"></i> <?php echo htmlspecialchars($term); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Results by Term -->
                    <?php foreach ($resultsByTerm as $term => $termResults): 
                        $termId = preg_replace('/[^a-zA-Z0-9]/', '_', $term);
                        $termTotal = array_sum(array_column($termResults, 'score'));
                        $termPossible = array_sum(array_column($termResults, 'total_marks'));
                        $termAverage = $termPossible > 0 ? round(($termTotal / $termPossible) * 100, 1) : 0;
                        $termColor = $termAverage >= 70 ? 'success' : ($termAverage >= 50 ? 'warning' : 'danger');
                    ?>
                        <div id="term-<?php echo $termId; ?>" class="term-results" style="display: <?php echo $term == $terms[0] ? 'block' : 'none'; ?>;">
                            <div class="term-summary">
                                <span><i class="fas fa-chart-line"></i> Term Average: <strong style="color: var(--<?php echo $termColor; ?>)"><?php echo $termAverage; ?>%</strong></span>
                                <span><i class="fas fa-file-alt"></i> Assessments: <?php echo count($termResults); ?></span>
                            </div>
                            
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-book"></i> Subject</th>
                                            <th><i class="fas fa-tag"></i> Exam Type</th>
                                            <th><i class="fas fa-star"></i> Score</th>
                                            <th><i class="fas fa-percent"></i> Percentage</th>
                                            <th><i class="fas fa-star"></i> Grade</th>
                                            <th><i class="fas fa-chalkboard-teacher"></i> Teacher</th>
                                            <th><i class="fas fa-calendar-day"></i> Date</th>
                                            <th><i class="fas fa-comment"></i> Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($termResults as $res): 
                                            $percentage = ($res['score'] / $res['total_marks']) * 100;
                                            $gradeColor = getGradeColor($res['grade']);
                                            $examType = getExamTypeStyle($res['exam_type']);
                                        ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($res['subject']); ?></strong></td>
                                                <td>
                                                    <span style="color: var(--<?php echo $examType['color']; ?>);"><?php echo $examType['icon']; ?> <?php echo htmlspecialchars($res['exam_type']); ?></span>
                                                </td>
                                                <td><?php echo $res['score']; ?> / <?php echo $res['total_marks']; ?></td>
                                                <td><?php echo round($percentage, 1); ?>%</td>
                                                <td style="color: var(--<?php echo $gradeColor; ?>); font-weight: 700;">
                                                    <?php echo $res['grade']; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($res['teacher']); ?></td>
                                                <td><?php echo date("d M Y", strtotime($res['exam_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($res['remarks'] ?: '—'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No results available yet. Results will appear here once published.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Performance Insights -->
            <?php if ($totalResults > 0): ?>
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Performance Insights</h3>
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="performance-insights">
                    <?php if ($overallPercentage >= 70): ?>
                        <div class="insight success">
                            <i class="fas fa-trophy"></i>
                            <div>
                                <strong>Excellent Performance!</strong>
                                <p>You're doing great! Keep up the hard work and maintain this momentum.</p>
                            </div>
                        </div>
                    <?php elseif ($overallPercentage >= 50): ?>
                        <div class="insight warning">
                            <i class="fas fa-chart-line"></i>
                            <div>
                                <strong>Good Progress</strong>
                                <p>You're on the right track. Focus a bit more on subjects where you can improve.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="insight danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Needs Improvement</strong>
                                <p>Don't get discouraged! Talk to your teachers and create a study plan to improve.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($gradeDistribution['F'] > 0): ?>
                        <div class="insight warning">
                            <i class="fas fa-book"></i>
                            <div>
                                <strong>Areas to Focus</strong>
                                <p>You have <?php echo $gradeDistribution['F']; ?> subject(s) that need attention. Consider extra help or tutoring.</p>
                            </div>
                        </div>
                    <?php endif; ?>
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
                    <a href="view_exams.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>View Exams</span>
                    </a>
                    <a href="view_schedule.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>View Schedule</span>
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
        
        .term-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--border);
            padding-bottom: 10px;
        }
        
        .term-btn {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 8px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .term-btn:hover {
            background: var(--bg-hover);
            color: var(--text-primary);
        }
        
        .term-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .term-summary {
            background: var(--bg-elevated);
            padding: 12px 15px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .grade-distribution {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .grade-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .grade-label {
            width: 50px;
            font-weight: 600;
        }
        
        .grade-label.A { color: var(--success); }
        .grade-label.B { color: var(--info); }
        .grade-label.C { color: var(--info); }
        .grade-label.D { color: var(--warning); }
        .grade-label.F { color: var(--danger); }
        
        .grade-bar {
            flex: 1;
            background: var(--border);
            border-radius: 10px;
            height: 10px;
            overflow: hidden;
        }
        
        .grade-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        .A-fill { background: var(--success); }
        .B-fill { background: var(--info); }
        .C-fill { background: var(--info); }
        .D-fill { background: var(--warning); }
        .F-fill { background: var(--danger); }
        
        .grade-count {
            width: 40px;
            text-align: right;
            font-weight: 600;
        }
        
        .performance-insights {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .insight {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-radius: var(--radius-md);
            align-items: flex-start;
        }
        
        .insight.success {
            background: var(--success-dim);
            border-left: 4px solid var(--success);
        }
        
        .insight.warning {
            background: var(--warning-dim);
            border-left: 4px solid var(--warning);
        }
        
        .insight.danger {
            background: var(--danger-dim);
            border-left: 4px solid var(--danger);
        }
        
        .insight i {
            font-size: 1.5rem;
        }
        
        .insight.success i { color: var(--success); }
        .insight.warning i { color: var(--warning); }
        .insight.danger i { color: var(--danger); }
        
        .insight strong {
            display: block;
            margin-bottom: 5px;
        }
        
        .insight p {
            font-size: 0.85rem;
            color: var(--text-secondary);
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
            .term-nav {
                justify-content: center;
            }
            
            .term-btn {
                font-size: 0.8rem;
                padding: 6px 12px;
            }
            
            .grade-item {
                flex-wrap: wrap;
            }
            
            .grade-bar {
                width: 100%;
                order: 1;
            }
            
            .grade-count {
                order: 2;
            }
            
            .insight {
                flex-direction: column;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function showTerm(termId) {
            // Hide all term sections
            var terms = document.querySelectorAll('[id^="term-"]');
            terms.forEach(function(term) {
                term.style.display = 'none';
            });
            
            // Show selected term
            var selectedTerm = document.getElementById('term-' + termId);
            if (selectedTerm) selectedTerm.style.display = 'block';
            
            // Update active button
            var buttons = document.querySelectorAll('.term-btn');
            buttons.forEach(function(btn) {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
