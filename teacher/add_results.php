<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_teacher();

$teacher_id = $_SESSION['user_id'];
$message = "";
$error = "";

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

// Grade calculator function
function getGrade($score) {
    if ($score >= 90) return 'A+';
    if ($score >= 80) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 60) return 'C';
    if ($score >= 50) return 'D';
    return 'F';
}

// Fetch exams created by this teacher that don't have results yet
$examStmt = $pdo->prepare("
    SELECT e.exam_id, e.subject, e.total_marks, sp.full_name AS student_name, e.student_id, e.exam_date, e.term, e.exam_type
    FROM exams e 
    JOIN student_profiles sp ON e.student_id = sp.user_id
    WHERE e.teacher_id = ? 
    AND e.exam_id NOT IN (SELECT DISTINCT exam_id FROM exam_results WHERE teacher_id = ?)
    ORDER BY e.exam_date DESC
");
$examStmt->execute([$teacher_id, $teacher_id]);
$exams = $examStmt->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $exam_id = $_POST['exam_id'];
    $student_id = $_POST['student_id'];
    $subject = $_POST['subject'];
    $score = $_POST['score'];
    $total_marks = $_POST['total_marks'];
    $remarks = $_POST['remarks'];

    // Validate score
    if ($score < 0 || $score > $total_marks) {
        $error = "Score cannot be less than 0 or greater than total marks ($total_marks).";
    } else {
        $grade = getGrade(($score / $total_marks) * 100);
        
        // Check for duplicate result
        $checkStmt = $pdo->prepare("SELECT * FROM exam_results WHERE exam_id = ? AND student_id = ?");
        $checkStmt->execute([$exam_id, $student_id]);
        
        if ($checkStmt->rowCount() > 0) {
            $error = "Result already exists for this student in the selected exam.";
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO exam_results (exam_id, student_id, teacher_id, subject, score, total_marks, grade, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if ($insertStmt->execute([$exam_id, $student_id, $teacher_id, $subject, $score, $total_marks, $grade, $remarks])) {
                $message = "Result added successfully! Grade: $grade";
                
                // Log activity
                $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
                $logStmt->execute([$teacher_id, 'add_result', "Added result for student ID: $student_id, Subject: $subject, Score: $score/$total_marks"]);
            } else {
                $error = "Failed to add result. Please try again.";
            }
        }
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
    <title>Add Exam Results - Teacher Dashboard</title>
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
                <div class="user-name"><?php echo htmlspecialchars($teacher['full_name'] ?? $_SESSION['username']); ?></div>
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
                <h1><i class="fas fa-plus-circle"></i> Add Exam Results</h1>
                <a href="view_results.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Results
                </a>
            </div>

            <!-- Info Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo count($exams); ?></div>
                    <div class="stat-label">Exams Pending</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Awaiting results
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo date('d M Y'); ?></div>
                    <div class="stat-label">Today's Date</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Entering results
                    </div>
                </div>
            </div>

            <!-- Add Results Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-edit"></i> Enter Student Results</h3>
                    <i class="fas fa-chart-line"></i>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (count($exams) > 0): ?>
                    <div class="form-wrapper">
                        <form method="POST">
                            <div class="form-group">
                                <label><i class="fas fa-pen-alt"></i> Select Exam</label>
                                <select name="exam_id" id="exam_id" required onchange="updateExamDetails()">
                                    <option value="">-- Select Exam --</option>
                                    <?php foreach ($exams as $exam): ?>
                                        <option value="<?php echo $exam['exam_id']; ?>"
                                                data-student-id="<?php echo $exam['student_id']; ?>"
                                                data-student-name="<?php echo htmlspecialchars($exam['student_name']); ?>"
                                                data-subject="<?php echo htmlspecialchars($exam['subject']); ?>"
                                                data-total-marks="<?php echo $exam['total_marks']; ?>"
                                                data-exam-type="<?php echo $exam['exam_type']; ?>"
                                                data-term="<?php echo $exam['term']; ?>"
                                                data-exam-date="<?php echo $exam['exam_date']; ?>">
                                            <?php echo htmlspecialchars($exam['subject'] . " - " . $exam['student_name'] . " (" . $exam['exam_type'] . ", " . $exam['term'] . ")"); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Exam Details Display -->
                            <div id="examDetails" style="display: none; margin-bottom: 20px; padding: 15px; background: var(--bg-elevated); border-radius: var(--radius-md);">
                                <h4><i class="fas fa-info-circle"></i> Exam Information</h4>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-top: 10px;">
                                    <div><strong>Student:</strong> <span id="studentNameDisplay"></span></div>
                                    <div><strong>Subject:</strong> <span id="subjectDisplay"></span></div>
                                    <div><strong>Exam Type:</strong> <span id="examTypeDisplay"></span></div>
                                    <div><strong>Term:</strong> <span id="termDisplay"></span></div>
                                    <div><strong>Exam Date:</strong> <span id="examDateDisplay"></span></div>
                                    <div><strong>Total Marks:</strong> <span id="totalMarksDisplay"></span></div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-id-card"></i> Student ID</label>
                                <input type="text" id="student_id_display" disabled>
                                <input type="hidden" name="student_id" id="student_id">
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-book"></i> Subject</label>
                                <input type="text" name="subject" id="subject" readonly>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-star"></i> Total Marks</label>
                                <input type="number" name="total_marks" id="total_marks" readonly>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-star"></i> Score Obtained</label>
                                <input type="number" name="score" id="score" required min="0" step="1">
                                <small style="color: var(--text-muted);">Enter the score obtained by the student</small>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-comment"></i> Remarks (Optional)</label>
                                <textarea name="remarks" id="remarks" rows="3" placeholder="e.g., Excellent work, Needs improvement, etc."></textarea>
                            </div>

                            <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Submit Result
                                </button>
                                <a href="view_results.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No exams pending results. 
                        <a href="add_exam.php" style="color: var(--info);">Click here</a> to add an exam first.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Grading Scale -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-chart-line"></i> Grading Scale</h3>
                    <i class="fas fa-star"></i>
                </div>
                <div class="grading-scale">
                    <div class="grade-item">
                        <span class="grade-letter A">A+</span>
                        <span class="grade-range">90% - 100%</span>
                        <span class="grade-desc">Excellent</span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-letter A">A</span>
                        <span class="grade-range">80% - 89%</span>
                        <span class="grade-desc">Very Good</span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-letter B">B</span>
                        <span class="grade-range">70% - 79%</span>
                        <span class="grade-desc">Good</span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-letter C">C</span>
                        <span class="grade-range">60% - 69%</span>
                        <span class="grade-desc">Satisfactory</span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-letter D">D</span>
                        <span class="grade-range">50% - 59%</span>
                        <span class="grade-desc">Pass</span>
                    </div>
                    <div class="grade-item">
                        <span class="grade-letter F">F</span>
                        <span class="grade-range">0% - 49%</span>
                        <span class="grade-desc">Fail</span>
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
                        <i class="fas fa-list"></i>
                        <span>View Results</span>
                    </a>
                    <a href="add_exam.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Exam</span>
                    </a>
                    <a href="teacher_dashboard.php" class="quick-action-btn">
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
        .alert-success {
            background: var(--success-dim);
            color: var(--success);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--success);
        }
        
        .alert-danger {
            background: var(--danger-dim);
            color: var(--danger);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--danger);
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            border-left: 3px solid var(--info);
        }
        
        .grading-scale {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .grade-item {
            text-align: center;
            padding: 10px;
            background: var(--bg-elevated);
            border-radius: var(--radius-md);
        }
        
        .grade-letter {
            display: inline-block;
            font-size: 1.5rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: var(--radius-md);
        }
        
        .grade-letter.A { background: var(--success-dim); color: var(--success); }
        .grade-letter.B { background: var(--info-dim); color: var(--info); }
        .grade-letter.C { background: var(--info-dim); color: var(--info); }
        .grade-letter.D { background: var(--warning-dim); color: var(--warning); }
        .grade-letter.F { background: var(--danger-dim); color: var(--danger); }
        
        .grade-range {
            display: block;
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-top: 5px;
        }
        
        .grade-desc {
            display: block;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 3px;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            color: var(--text-primary);
            resize: vertical;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function updateExamDetails() {
            const examSelect = document.getElementById("exam_id");
            const selectedOption = examSelect.options[examSelect.selectedIndex];
            
            if (selectedOption.value) {
                const studentId = selectedOption.getAttribute("data-student-id");
                const studentName = selectedOption.getAttribute("data-student-name");
                const subject = selectedOption.getAttribute("data-subject");
                const totalMarks = selectedOption.getAttribute("data-total-marks");
                const examType = selectedOption.getAttribute("data-exam-type");
                const term = selectedOption.getAttribute("data-term");
                const examDate = selectedOption.getAttribute("data-exam-date");
                
                document.getElementById("student_id_display").value = studentId;
                document.getElementById("student_id").value = studentId;
                document.getElementById("subject").value = subject;
                document.getElementById("total_marks").value = totalMarks;
                
                document.getElementById("studentNameDisplay").innerHTML = studentName;
                document.getElementById("subjectDisplay").innerHTML = subject;
                document.getElementById("examTypeDisplay").innerHTML = examType;
                document.getElementById("termDisplay").innerHTML = term;
                document.getElementById("examDateDisplay").innerHTML = examDate;
                document.getElementById("totalMarksDisplay").innerHTML = totalMarks;
                
                document.getElementById("examDetails").style.display = "block";
                
                // Set max attribute for score input
                document.getElementById("score").max = totalMarks;
            } else {
                document.getElementById("examDetails").style.display = "none";
            }
        }
    </script>
</body>
</html>
