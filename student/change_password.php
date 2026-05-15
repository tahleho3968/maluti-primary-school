<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Get student details
$stmt = $pdo->prepare("SELECT full_name, class, student_id FROM student_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student profile not found.";
    exit();
}

$success = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($current_password, $user['password'])) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $updateStmt->execute([$hashed_password, $_SESSION['user_id']]);
            
            $success = "Your password has been changed successfully!";
            
            // Log activity
            $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
            $logStmt->execute([$_SESSION['user_id'], 'password_change', 'Student changed password']);
        } else {
            $error = "Current password is incorrect.";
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
    <title>Change Password - Maluti Primary School</title>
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
                <h1><i class="fas fa-key"></i> Change Password</h1>
                <a href="view_profile.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Profile
                </a>
            </div>

            <!-- Password Change Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lock"></i> Update Your Password</h3>
                    <i class="fas fa-shield-alt"></i>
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
                    <div class="form-group full-width">
                        <label><i class="fas fa-lock"></i> Current Password</label>
                        <input type="password" name="current_password" id="current_password" placeholder="Enter your current password" required>
                        <span class="toggle-password" onclick="togglePassword('current_password')" style="cursor: pointer; position: absolute; right: 15px; top: 38px;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-key"></i> New Password</label>
                        <input type="password" name="new_password" id="new_password" placeholder="Enter new password (min. 8 characters)" required>
                        <span class="toggle-password" onclick="togglePassword('new_password')" style="cursor: pointer; position: absolute; right: 15px; top: 38px;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your new password" required>
                        <span class="toggle-password" onclick="togglePassword('confirm_password')" style="cursor: pointer; position: absolute; right: 15px; top: 38px;">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Change Password
                        </button>
                        <a href="view_profile.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>

                <div class="password-tips" style="margin-top: 20px; padding: 15px; background: var(--bg-elevated); border-radius: var(--radius-md);">
                    <h4><i class="fas fa-lightbulb"></i> Password Tips:</h4>
                    <ul style="margin-top: 10px; padding-left: 20px; color: var(--text-secondary);">
                        <li>Use at least 8 characters</li>
                        <li>Include uppercase and lowercase letters</li>
                        <li>Include numbers and special characters</li>
                        <li>Don't use common words or personal information</li>
                        <li>Never share your password with anyone</li>
                    </ul>
                </div>
            </div>

            <!-- Security Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-shield-alt"></i> Security Information</h3>
                    <i class="fas fa-info-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Last Login</strong>
                        <?php
                        $loginStmt = $pdo->prepare("SELECT last_login FROM users WHERE user_id = ?");
                        $loginStmt->execute([$_SESSION['user_id']]);
                        $lastLogin = $loginStmt->fetchColumn();
                        ?>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo $lastLogin ? date('d M Y, H:i', strtotime($lastLogin)) : 'First login'; ?></p>
                    </div>
                    <div>
                        <i class="fas fa-envelope" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Account Email</strong>
                        <?php
                        $emailStmt = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
                        $emailStmt->execute([$_SESSION['user_id']]);
                        $email = $emailStmt->fetchColumn();
                        ?>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo htmlspecialchars($email); ?></p>
                    </div>
                    <div>
                        <i class="fas fa-calendar" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Account Created</strong>
                        <?php
                        $createdStmt = $pdo->prepare("SELECT created_at FROM users WHERE user_id = ?");
                        $createdStmt->execute([$_SESSION['user_id']]);
                        $createdAt = $createdStmt->fetchColumn();
                        ?>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo date('d M Y', strtotime($createdAt)); ?></p>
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
                    <a href="view_profile.php" class="quick-action-btn">
                        <i class="fas fa-user-circle"></i>
                        <span>View Profile</span>
                    </a>
                    <a href="student_dashboard.php" class="quick-action-btn">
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
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        .form-group {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 38px;
            cursor: pointer;
            color: var(--text-muted);
            z-index: 10;
        }
        
        .toggle-password:hover {
            color: var(--primary);
        }
        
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
        
        .password-tips ul li {
            margin-bottom: 5px;
        }
        
        @media (max-width: 768px) {
            .form-group {
                margin-bottom: 5px;
            }
            
            .toggle-password {
                top: 42px;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function togglePassword(fieldId) {
            var passwordField = document.getElementById(fieldId);
            var toggleIcon = event.currentTarget.querySelector('i');
            
            if (passwordField.type === "password") {
                passwordField.type = "text";
                toggleIcon.classList.remove("fa-eye");
                toggleIcon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                toggleIcon.classList.remove("fa-eye-slash");
                toggleIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
