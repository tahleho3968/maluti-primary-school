<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin();

// Fetch teacher data for editing
if (!isset($_GET['user_id'])) {
    header("Location: manage_teachers.php");
    exit();
}

$user_id = $_GET['user_id'];

$stmt = $pdo->prepare("
    SELECT u.username, u.email, u.phone, tp.full_name, tp.subject, tp.address, u.user_id
    FROM users u
    JOIN teacher_profiles tp ON u.user_id = tp.user_id 
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header("Location: manage_teachers.php");
    exit();
}

// Update teacher on form submit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_teacher'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $full_name = $_POST['full_name'];
    $subject = $_POST['subject'];
    $address = $_POST['address'];

    // Update password only if provided
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $password, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $user_id]);
    }

    // Update teacher profile
    $stmt = $pdo->prepare("UPDATE teacher_profiles SET full_name = ?, subject = ?, address = ? WHERE user_id = ?");
    $stmt->execute([$full_name, $subject, $address, $user_id]);

    // Log activity
    $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([$_SESSION['user_id'], 'edit_teacher', "Edited teacher ID: $user_id"]);

    header("Location: manage_teachers.php");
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
    <title>Edit Teacher - Admin Dashboard</title>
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
                <h1><i class="fas fa-edit"></i> Edit Teacher</h1>
                <a href="manage_teachers.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Teachers
                </a>
            </div>

            <!-- Edit Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-chalkboard-teacher"></i> Teacher Information</h3>
                    <i class="fas fa-edit"></i>
                </div>

                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($teacher['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Leave blank to keep current password">
                        <small style="color: var(--text-muted);">Only fill if you want to change the password</small>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($teacher['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Subject</label>
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($teacher['subject']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                    </div>

                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea name="address" rows="3"><?php echo htmlspecialchars($teacher['address']); ?></textarea>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" name="update_teacher" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Teacher
                        </button>
                        <a href="manage_teachers.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Teacher Information Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Teacher Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-id-card" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Teacher ID</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo $teacher['user_id']; ?></p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Last Updated</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo date('d M Y, H:i'); ?></p>
                    </div>
                    <div>
                        <i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Role</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Teacher</p>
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
                    <a href="manage_teachers.php" class="quick-action-btn">
                        <i class="fas fa-list"></i>
                        <span>All Teachers</span>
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
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
