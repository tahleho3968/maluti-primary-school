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
    <title>Exam Results — Parent Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-chart-line"></i> Children Exam Results</h1>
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
                $res = $pdo->prepare("
                    SELECT er.subject, er.score, er.total_marks, er.grade, er.remarks, 
                           e.exam_type, e.term, e.exam_date, e.exam_id
                    FROM exam_results er 
                    JOIN exams e ON er.exam_id = e.exam_id 
                    WHERE er.student_id = ? 
                    ORDER BY e.exam_date DESC
                ");
                $res->execute([$child['uid']]);
                $results = $res->fetchAll();
                
                // Calculate statistics
                $totalResults = count($results);
                $totalScore = 0;
                $totalPossible = 0;
                $gradeCount = ['A+' => 0, 'A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
                
                foreach ($results as $result) {
                    $totalScore += $result['score'];
                    $totalPossible += $result['total_marks'];
                    if (isset($gradeCount[$result['grade']])) {
                        $gradeCount[$result['grade']]++;
                    }
                }
                
                $averageScore = $totalPossible > 0 ? round(($totalScore / $totalPossible) * 100, 1) : 0;
                $averageColor = $averageScore >= 70 ? 'var(--success)' : ($averageScore >= 50 ? 'var(--warning)' : 'var(--danger)');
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
                        <div class="stat-value" style="color: <?php echo $averageColor; ?>;"><?php echo $averageScore; ?>%</div>
                        <div class="stat-label">Overall Average</div>
                        <div class="stat-change">
                            <i class="fas fa-file-alt"></i> <?php echo $totalResults; ?> assessments
                        </div>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-list"></i> <?php echo htmlspecialchars($child['full_name']); ?> - Exam Results</h3>
                        <i class="fas fa-chart-line"></i>
                    </div>
                    
                    <?php if ($results): ?>
                        <!-- Grade Summary -->
                        <div class="grade-summary">
                            <div class="grade-item">
                                <span class="grade-label A">A+/A</span>
                                <span class="grade-count"><?php echo $gradeCount['A'] + $gradeCount['A+']; ?></span>
                            </div>
                            <div class="grade-item">
                                <span class="grade-label B">B</span>
                                <span class="grade-count"><?php echo $gradeCount['B']; ?></span>
                            </div>
                            <div class="grade-item">
                                <span class="grade-label C">C</span>
                                <span class="grade-count"><?php echo $gradeCount['C']; ?></span>
                            </div>
                            <div class="grade-item">
                                <span class="grade-label D">D</span>
                                <span class="grade-count"><?php echo $gradeCount['D']; ?></span>
                            </div>
                            <div class="grade-item">
                                <span class="grade-label F">F</span>
                                <span class="grade-count"><?php echo $gradeCount['F']; ?></span>
                            </div>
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
                                        <th><i class="fas fa-calendar-alt"></i> Term</th>
                                        <th><i class="fas fa-calendar-day"></i> Date</th>
                                        <th><i class="fas fa-comment"></i> Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $r): 
                                        $percentage = ($r['score'] / $r['total_marks']) * 100;
                                        $gradeColor = matchGradeColor($r['grade']);
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($r['subject']); ?></strong></td>
                                            <td>
                                                <?php if ($r['exam_type'] == 'Test'): ?>
                                                    <span style="color: var(--info);">📝 Test</span>
                                                <?php elseif ($r['exam_type'] == 'Mid-Term'): ?>
                                                    <span style="color: var(--warning);">📖 Mid-Term</span>
                                                <?php else: ?>
                                                    <span style="color: var(--danger);">🎓 Final</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $r['score']; ?> / <?php echo $r['total_marks']; ?></td>
                                            <td><?php echo round($percentage, 1); ?>%</td>
                                            <td style="color: <?php echo $gradeColor; ?>; font-weight: 700;">
                                                <?php echo $r['grade']; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($r['term']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($r['exam_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($r['remarks'] ?: '—'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Performance Message -->
                        <div class="performance-message" style="margin-top: 20px; padding: 15px; background: var(--bg-elevated); border-radius: var(--radius-md);">
                            <?php if ($averageScore >= 70): ?>
                                <i class="fas fa-trophy" style="color: var(--success);"></i>
                                <strong style="color: var(--success);">Excellent Performance!</strong>
                                <p style="color: var(--text-secondary); margin-top: 5px;">Your child is doing great! Keep encouraging them to maintain this excellent performance.</p>
                            <?php elseif ($averageScore >= 50): ?>
                                <i class="fas fa-chart-line" style="color: var(--warning);"></i>
                                <strong style="color: var(--warning);">Good Progress</strong>
                                <p style="color: var(--text-secondary); margin-top: 5px;">Your child is making good progress. Encourage them to focus on subjects that need improvement.</p>
                            <?php else: ?>
                                <i class="fas fa-exclamation-triangle" style="color: var(--danger);"></i>
                                <strong style="color: var(--danger);">Needs Improvement</strong>
                                <p style="color: var(--text-secondary); margin-top: 5px;">Please discuss with your child's teachers to create a plan for improvement.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No exam results found for <?php echo htmlspecialchars($child['full_name']); ?>.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Parent Tips -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Tips for Supporting Your Child</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-home" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Create a Study Space</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Set up a quiet, well-lit area for homework and studying.</p>
                    </div>
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Establish a Routine</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Set regular study times each day to build good habits.</p>
                    </div>
                    <div>
                        <i class="fas fa-comments" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Communicate with Teachers</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Stay in touch with teachers to monitor progress.</p>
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
        
        .grade-summary {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .grade-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .grade-label {
            font-weight: 600;
            padding: 4px 8px;
            border-radius: var(--radius-sm);
        }
        
        .grade-label.A { color: var(--success); }
        .grade-label.B { color: var(--info); }
        .grade-label.C { color: var(--info); }
        .grade-label.D { color: var(--warning); }
        .grade-label.F { color: var(--danger); }
        
        .grade-count {
            font-weight: 700;
            font-size: 1.1rem;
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
            
            .grade-summary {
                gap: 10px;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function matchGradeColor(grade) {
            switch(grade) {
                case 'A+':
                case 'A':
                    return 'var(--success)';
                case 'B':
                case 'C':
                    return 'var(--info)';
                case 'D':
                    return 'var(--warning)';
                default:
                    return 'var(--danger)';
            }
        }
    </script>
</body>
</html>
