<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require '../includes/db_connect.php';
require '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $message = $_POST['message'];
    $recipient_group = strtolower(trim($_POST['recipient_group']));

    // Insert into DB
    $stmt = $pdo->prepare("INSERT INTO notifications (title, message, recipient_group) VALUES (?, ?, ?)");
    $stmt->execute([$title, $message, $recipient_group]);

    // Fetch emails based on recipient group
    if ($recipient_group === 'students') {
        $stmt = $pdo->query("SELECT u.email FROM users u JOIN student_profiles s ON u.user_id = s.user_id WHERE u.is_active = 1");
    } elseif ($recipient_group === 'teachers') {
        $stmt = $pdo->query("SELECT u.email FROM users u JOIN teacher_profiles t ON u.user_id = t.user_id WHERE u.is_active = 1");
    } elseif ($recipient_group === 'parents') {
        $stmt = $pdo->query("SELECT u.email FROM users u JOIN parent_profiles p ON u.user_id = p.user_id WHERE u.is_active = 1");
    } elseif ($recipient_group === 'all') {
        $stmt = $pdo->query("SELECT email FROM users WHERE (role = 'student' OR role = 'teacher' OR role = 'parent') AND is_active = 1");
    } else {
        $emails = [];
    }

    if (isset($stmt)) {
        $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    if (!empty($emails)) {
        $sentCount = 0;
        foreach ($emails as $email) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'spanakathata@gmail.com';
                $mail->Password = 'pxxa bbox vyxy jbud';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('spanakathata@gmail.com', 'Maluti Primary School');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = $title;
                $mail->Body = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; line-height: 1.6; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                            .header { background: #2c3e50; color: white; padding: 15px; text-align: center; }
                            .content { padding: 20px; background: #f5f5f5; }
                            .footer { text-align: center; padding: 10px; font-size: 12px; color: #888; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h2>Maluti Primary School</h2>
                            </div>
                            <div class='content'>
                                <h3>{$title}</h3>
                                <p>{$message}</p>
                                <p><small>Sent via school management system</small></p>
                            </div>
                            <div class='footer'>
                                <p>&copy; " . date('Y') . " Maluti Primary School</p>
                            </div>
                        </div>
                    </body>
                    </html>
                ";
                $mail->send();
                $sentCount++;
            } catch (Exception $e) {
                error_log("Mail error to $email: {$mail->ErrorInfo}");
            }
        }
        $success = "Notification sent successfully to $sentCount recipients!";
    } else {
        $error = "No active recipients found for the selected group.";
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
    <title>Send Notification - Maluti School</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-bell"></i> Notification System</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Notification Info Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?= $totalStudents + $totalTeachers + $totalParents ?></div>
                    <div class="stat-label">Total Recipients</div>
                    <div class="stat-change">
                        <i class="fas fa-envelope"></i> Students + Teachers + Parents
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-value"><?= $totalStudents ?></div>
                    <div class="stat-label">Students</div>
                    <div class="stat-change">
                        <i class="fas fa-graduation-cap"></i> Will receive notifications
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-value"><?= $totalTeachers ?></div>
                    <div class="stat-label">Teachers</div>
                    <div class="stat-change">
                        <i class="fas fa-chalkboard"></i> Will receive notifications
                    </div>
                </div>
            </div>

            <!-- Send Notification Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-paper-plane"></i> Send New Notification</h3>
                    <i class="fas fa-bell"></i>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="form-grid">
                    <div class="form-group full-width">
                        <label><i class="fas fa-heading"></i> Notification Title</label>
                        <input type="text" name="title" placeholder="e.g., School Holiday Announcement" required>
                    </div>

                    <div class="form-group full-width">
                        <label><i class="fas fa-comment"></i> Message Content</label>
                        <textarea name="message" rows="6" placeholder="Enter your notification message here..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Recipient Group</label>
                        <select name="recipient_group" required>
                            <option value="students">📚 All Students</option>
                            <option value="teachers">👩‍🏫 All Teachers</option>
                            <option value="parents">👨‍👩‍👧 All Parents</option>
                            <option value="all">🌍 Everyone (Students, Teachers & Parents)</option>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Notification
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-eraser"></i> Clear Form
                        </button>
                    </div>
                </form>
            </div>

            <!-- Information Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> About Notifications</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-envelope" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Email Delivery:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Notifications are sent via email to all selected recipients.</p>
                    </div>
                    <div>
                        <i class="fas fa-clock" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Instant Delivery:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Notifications are delivered immediately after sending.</p>
                    </div>
                    <div>
                        <i class="fas fa-database" style="color: var(--accent);"></i>
                        <strong style="color: var(--text-primary);">Stored Records:</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">All notifications are saved in the system for future reference.</p>
                    </div>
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
        
        textarea {
            resize: vertical;
            min-height: 120px;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
