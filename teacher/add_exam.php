<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_teacher();

$teacher_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Get teacher name
$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $subject = $_POST['subject'];
    $exam_type = $_POST['exam_type'];
    $term = $_POST['term'];
    $total_marks = $_POST['total_marks'];
    $date = $_POST['date'];

    if ($student_id && $subject && $exam_type && $term && $total_marks && $date) {
        // Check if exam already exists for this student/subject/term
        $check = $pdo->prepare("
            SELECT COUNT(*) FROM exams 
            WHERE student_id = ? AND subject = ? AND term = ? AND teacher_id = ?
        ");
        $check->execute([$student_id, $subject, $term, $teacher_id]);
        
        if ($check->fetchColumn() > 0) {
            $error = "An exam for this student, subject, and term already exists!";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO exams (student_id, teacher_id, subject, exam_type, term, total_marks, exam_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$student_id, $teacher_id, $subject, $exam_type, $term, $total_marks, $date])) {
                $success = "Exam successfully added!";
                
                // Log activity
                $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
                $logStmt->execute([$teacher_id, 'add_exam', "Added exam for student ID: $student_id, Subject: $subject"]);
            } else {
                $error = "Failed to add exam. Please try again.";
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

// Fetch students assigned to this teacher
$students_stmt = $pdo->prepare("
    SELECT DISTINCT sp.user_id, sp.full_name, sp.class
    FROM schedules s
    JOIN student_profiles sp ON s.student_id = sp.user_id
    WHERE s.teacher_id = ?
    ORDER BY sp.full_name
");
$students_stmt->execute([$teacher_id]);
$students = $students_stmt->fetchAll();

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
    <title>Add Exam - Teacher Dashboard</title>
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
                <h1><i class="fas fa-plus-circle"></i> Add Exam / Test</h1>
                <a href="view_exams.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Exams
                </a>
            </div>

            <!-- Info Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo count($students); ?></div>
                    <div class="stat-label">Available Students</div>
                    <div class="stat-change">
                        <i class="fas fa-user-graduate"></i> In your classes
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo date('d M Y'); ?></div>
                    <div class="stat-label">Today's Date</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Scheduling exam
                    </div>
                </div>
            </div>

            <!-- Add Exam Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-pen-alt"></i> Exam Details</h3>
                    <i class="fas fa-plus-circle"></i>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student</label>
                        <select name="student_id" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['user_id']; ?>">
                                    <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['class']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Subject</label>
                        <input type="text" name="subject" placeholder="e.g., Mathematics, English" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Exam Type</label>
                        <select name="exam_type" required>
                            <option value="">-- Select Type --</option>
                            <option value="Test">📝 Test</option>
                            <option value="Mid-Term">📖 Mid-Term</option>
                            <option value="Final">🎓 Final</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Term</label>
                        <select name="term" required>
                            <option value="">-- Select Term --</option>
                            <option value="Term 1">Term 1</option>
                            <option value="Term 2">Term 2</option>
                            <option value="Term 3">Term 3</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Total Marks</label>
                        <input type="number" name="total_marks" placeholder="e.g., 50, 100" required min="1">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Exam Date</label>
                        <input type="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Exam
                        </button>
                        <a href="view_exams.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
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
                        <strong style="color: var(--text-primary);">Schedule in Advance</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Schedule exams at least 2 weeks in advance to allow students time to prepare.</p>
                    </div>
                    <div>
                        <i class="fas fa-chart-line" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Mark Appropriately</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Set total marks that are appropriate for the exam type and duration.</p>
                    </div>
                    <div>
                        <i class="fas fa-edit" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Add Results Promptly</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Enter exam results as soon as possible after grading.</p>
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
                    <a href="view_exams.php" class="quick-action-btn">
                        <i class="fas fa-list"></i>
                        <span>View All Exams</span>
                    </a>
                    <a href="add_results.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Results</span>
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
        
        select, input {
            width: 100%;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
