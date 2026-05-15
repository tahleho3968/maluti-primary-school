<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin();

if (!isset($_GET['user_id'])) {
    header("Location: manage_students.php");
    exit();
}

$user_id = $_GET['user_id'];

// Fetch student info
$stmt = $pdo->prepare("
    SELECT u.username, u.email, u.phone, sp.full_name, sp.class, sp.gender, sp.address, sp.student_id, sp.date_of_birth, sp.parent_contact
    FROM users u
    JOIN student_profiles sp ON u.user_id = sp.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: manage_students.php");
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_student'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $full_name = $_POST['full_name'];
    $class = $_POST['class'];
    $gender = $_POST['gender'];
    $address = $_POST['address'];
    $date_of_birth = $_POST['date_of_birth'];
    $parent_contact = $_POST['parent_contact'];

    // Update password only if provided
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $password, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $user_id]);
    }

    // Update student_profiles table
    $stmt = $pdo->prepare("UPDATE student_profiles SET full_name = ?, class = ?, gender = ?, address = ?, date_of_birth = ?, parent_contact = ? WHERE user_id = ?");
    $stmt->execute([$full_name, $class, $gender, $address, $date_of_birth, $parent_contact, $user_id]);

    // Log activity
    $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([$_SESSION['user_id'], 'edit_student', "Edited student ID: $user_id"]);

    header("Location: manage_students.php");
    exit();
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
    <title>Edit Student - Admin Dashboard</title>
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
                <div class="nav-item active">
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
                <div class="nav-item">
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
                <h1><i class="fas fa-user-edit"></i> Edit Student</h1>
                <a href="manage_students.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Students
                </a>
            </div>

            <!-- Edit Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-user-graduate"></i> Student Information</h3>
                    <i class="fas fa-edit"></i>
                </div>

                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Student ID</label>
                        <input type="text" value="<?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?>" disabled>
                        <small style="color: var(--text-muted);">Student ID cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($student['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Leave blank to keep current password">
                        <small style="color: var(--text-muted);">Only fill if you want to change the password</small>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Gender</label>
                        <select name="gender" required>
                            <option value="Male" <?php echo $student['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo $student['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Class</label>
                        <select name="class" required>
                            <option value="">Select Class</option>
                            <option value="Grade 1" <?php echo $student['class'] == 'Grade 1' ? 'selected' : ''; ?>>Grade 1</option>
                            <option value="Grade 2" <?php echo $student['class'] == 'Grade 2' ? 'selected' : ''; ?>>Grade 2</option>
                            <option value="Grade 3" <?php echo $student['class'] == 'Grade 3' ? 'selected' : ''; ?>>Grade 3</option>
                            <option value="Grade 4" <?php echo $student['class'] == 'Grade 4' ? 'selected' : ''; ?>>Grade 4</option>
                            <option value="Grade 5" <?php echo $student['class'] == 'Grade 5' ? 'selected' : ''; ?>>Grade 5</option>
                            <option value="Grade 6" <?php echo $student['class'] == 'Grade 6' ? 'selected' : ''; ?>>Grade 6</option>
                            <option value="Grade 7" <?php echo $student['class'] == 'Grade 7' ? 'selected' : ''; ?>>Grade 7</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-birthday"></i> Date of Birth</label>
                        <input type="date" name="date_of_birth" value="<?php echo $student['date_of_birth']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Parent Contact</label>
                        <input type="text" name="parent_contact" value="<?php echo htmlspecialchars($student['parent_contact']); ?>" placeholder="e.g., +26650001234">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" placeholder="Student's phone number">
                    </div>

                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea name="address" rows="3"><?php echo htmlspecialchars($student['address']); ?></textarea>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" name="update_student" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Student
                        </button>
                        <a href="manage_students.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Student Information Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Student Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-id-card" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Registration ID</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo $user_id; ?></p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Last Updated</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo date('d M Y, H:i'); ?></p>
                    </div>
                    <div>
                        <i class="fas fa-user-graduate" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Role</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Student</p>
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
                    <a href="manage_students.php" class="quick-action-btn">
                        <i class="fas fa-list"></i>
                        <span>All Students</span>
                    </a>
                    <a href="admin_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="../logout.php" class="quick-action-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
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
        textarea {
            width: 100%;
            padding: 10px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            color: var(--text-primary);
            resize: vertical;
        }
        
        small {
            font-size: 0.7rem;
            margin-top: 4px;
            display: block;
        }
        
        input:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
