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

// Fetch exam records
$examStmt = $pdo->prepare("
    SELECT e.subject, e.exam_type, e.term, e.total_marks, e.exam_date, tp.full_name AS teacher, e.exam_id
    FROM exams e
    JOIN teacher_profiles tp ON e.teacher_id = tp.user_id
    WHERE e.student_id = ?
    ORDER BY e.exam_date DESC
");
$examStmt->execute([$_SESSION['user_id']]);
$exams = $examStmt->fetchAll();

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

// Group exams by term
$examsByTerm = [];
foreach ($exams as $exam) {
    $term = $exam['term'];
    if (!isset($examsByTerm[$term])) {
        $examsByTerm[$term] = [];
    }
    $examsByTerm[$term][] = $exam;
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
    <title>My Exams - Maluti Primary School</title>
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
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item active">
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
                <h1><i class="fas fa-pen-alt"></i> My Exams</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Exam Stats Cards -->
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

            <!-- Exams by Term Tabs -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Exam Schedule</h3>
                    <i class="fas fa-pen"></i>
                </div>

                <?php if (count($exams) > 0): ?>
                    <!-- Term Navigation -->
                    <div class="term-nav">
                        <?php 
                        $terms = array_keys($examsByTerm);
                        foreach ($terms as $index => $term): 
                        ?>
                            <button class="term-btn <?= $index == 0 ? 'active' : '' ?>" onclick="showTerm('<?= preg_replace('/[^a-zA-Z0-9]/', '_', $term) ?>')">
                                <i class="fas fa-bookmark"></i> <?= htmlspecialchars($term) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Exams by Term -->
                    <?php foreach ($examsByTerm as $term => $termExams): 
                        $termId = preg_replace('/[^a-zA-Z0-9]/', '_', $term);
                    ?>
                        <div id="term-<?= $termId ?>" class="term-exams" style="display: <?= $term == $terms[0] ? 'block' : 'none' ?>;">
                            <h4 class="term-title"><i class="fas fa-bookmark"></i> <?= htmlspecialchars($term) ?> Exams</h4>
                            
                            <div class="table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-book"></i> Subject</th>
                                            <th><i class="fas fa-tag"></i> Exam Type</th>
                                            <th><i class="fas fa-star"></i> Total Marks</th>
                                            <th><i class="fas fa-calendar-day"></i> Exam Date</th>
                                            <th><i class="fas fa-chalkboard-teacher"></i> Teacher</th>
                                            <th><i class="fas fa-info-circle"></i> Status</th>
                                            <th><i class="fas fa-cog"></i> Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($termExams as $exam): 
                                            $isUpcoming = $exam['exam_date'] >= $today;
                                            $daysLeft = ceil((strtotime($exam['exam_date']) - time()) / 86400);
                                            $statusColor = $isUpcoming ? 'var(--warning)' : 'var(--info)';
                                            $statusText = $isUpcoming ? ($daysLeft <= 3 ? 'Coming Soon!' : 'Scheduled') : 'Completed';
                                        ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($exam['subject']) ?></strong></td>
                                                <td>
                                                    <?php if ($exam['exam_type'] == 'Test'): ?>
                                                        <span style="color: var(--info);">📝 Test</span>
                                                    <?php elseif ($exam['exam_type'] == 'Mid-Term'): ?>
                                                        <span style="color: var(--warning);">📖 Mid-Term</span>
                                                    <?php else: ?>
                                                        <span style="color: var(--danger);">🎓 Final</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($exam['total_marks']) ?></td>
                                                <td> style="color: <?= $statusColor ?>;">
                                                    <i class="fas fa-calendar"></i> <?= date("d M Y", strtotime($exam['exam_date'])) ?>
                                                    <?php if ($isUpcoming): ?>
                                                        <br><small><?= $daysLeft ?> days left</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($exam['teacher']) ?></td>
                                                <td>
                                                    <?php if ($isUpcoming): ?>
                                                        <span style="color: var(--warning);">
                                                            <i class="fas fa-hourglass-half"></i> <?= $statusText ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span style="color: var(--success);">
                                                            <i class="fas fa-check-circle"></i> <?= $statusText ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="action-buttons">
                                                    <?php if (!$isUpcoming): ?>
                                                        <a href="view_results.php?exam_id=<?= $exam['exam_id'] ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-chart-line"></i> View Results
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-secondary" disabled style="opacity:0.5;">
                                                            <i class="fas fa-clock"></i> Pending
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No exams scheduled yet. Check back later for updates.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Upcoming Exams Highlight -->
            <?php 
            $upcomingExamsList = array_filter($exams, fn($e) => $e['exam_date'] >= $today);
            if (count($upcomingExamsList) > 0): 
            ?>
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-bell"></i> Upcoming Exams (Next 7 Days)</h3>
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <div class="upcoming-exams">
                        <?php 
                        $nextWeekExams = array_filter($upcomingExamsList, function($e) use ($today) {
                            $daysDiff = ceil((strtotime($e['exam_date']) - time()) / 86400);
                            return $daysDiff <= 7 && $daysDiff >= 0;
                        });
                        ?>
                        <?php if (count($nextWeekExams) > 0): ?>
                            <?php foreach ($nextWeekExams as $exam): 
                                $daysLeft = ceil((strtotime($exam['exam_date']) - time()) / 86400);
                            ?>
                                <div class="exam-reminder">
                                    <div class="exam-reminder-icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div class="exam-reminder-details">
                                        <strong><?= htmlspecialchars($exam['subject']) ?></strong>
                                        <span><?= htmlspecialchars($exam['exam_type']) ?> - <?= htmlspecialchars($exam['term']) ?></span>
                                    </div>
                                    <div class="exam-reminder-date">
                                        <?php if ($daysLeft == 0): ?>
                                            <span style="color: var(--danger);">Today!</span>
                                        <?php elseif ($daysLeft == 1): ?>
                                            <span style="color: var(--warning);">Tomorrow</span>
                                        <?php else: ?>
                                            <span>In <?= $daysLeft ?> days</span>
                                        <?php endif; ?>
                                        <br>
                                        <small><?= date("d M", strtotime($exam['exam_date'])) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-smile"></i> No exams in the next 7 days. Keep studying!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Study Tips -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lightbulb"></i> Exam Preparation Tips</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-calendar-check" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Plan Your Study Time</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Create a study schedule and stick to it.</p>
                    </div>
                    <div>
                        <i class="fas fa-folder-open" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Review Past Papers</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Practice with previous exam papers.</p>
                    </div>
                    <div>
                        <i class="fas fa-bed" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Get Enough Rest</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Sleep well before exam day for better performance.</p>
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
        
        .term-title {
            color: var(--text-primary);
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .upcoming-exams {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .exam-reminder {
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            border-left: 4px solid var(--warning);
        }
        
        .exam-reminder-icon {
            width: 40px;
            height: 40px;
            background: var(--warning-dim);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .exam-reminder-icon i {
            color: var(--warning);
            font-size: 1.2rem;
        }
        
        .exam-reminder-details {
            flex: 1;
        }
        
        .exam-reminder-details strong {
            display: block;
            color: var(--text-primary);
        }
        
        .exam-reminder-details span {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .exam-reminder-date {
            text-align: right;
            font-weight: 600;
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 0.75rem;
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
            
            .exam-reminder {
                flex-direction: column;
                text-align: center;
            }
            
            .exam-reminder-date {
                text-align: center;
            }
            
            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 5px;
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
