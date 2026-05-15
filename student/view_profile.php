<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_student();

// Fetch student profile
$stmt = $pdo->prepare("
    SELECT sp.full_name, sp.gender, sp.date_of_birth, sp.class, sp.parent_contact, sp.address, sp.student_id, sp.registered_at,
           u.email, u.phone, u.username
    FROM student_profiles sp
    JOIN users u ON sp.user_id = u.user_id
    WHERE sp.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student profile not found.";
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
    <title>My Profile - Maluti Primary School</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                <a href="student_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Profile Overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div class="stat-value"><?= htmlspecialchars($student['student_id'] ?? 'N/A') ?></div>
                    <div class="stat-label">Student ID</div>
                    <div class="stat-change">
                        <i class="fas fa-barcode"></i> Registration Number
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-value"><?= date('d M Y', strtotime($student['registered_at'] ?? 'now')) ?></div>
                    <div class="stat-label">Registered Since</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Enrollment Date
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-value"><?= htmlspecialchars($student['class'] ?? 'N/A') ?></div>
                    <div class="stat-label">Current Class</div>
                    <div class="stat-change">
                        <i class="fas fa-book"></i> Grade Level
                    </div>
                </div>
            </div>

            <!-- Profile Details -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-address-card"></i> Personal Information</h3>
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-details">
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-user"></i> Full Name
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['full_name']) ?></div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-venus-mars"></i> Gender
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['gender']) ?></div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-calendar-birthday"></i> Date of Birth
                        </div>
                        <div class="profile-value"><?= date('d F Y', strtotime($student['date_of_birth'])) ?> (<?= date_diff(date_create($student['date_of_birth']), date_create('today'))->y ?> years old)</div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-graduation-cap"></i> Class
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['class']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                    <i class="fas fa-phone"></i>
                </div>
                <div class="profile-details">
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-envelope"></i> Email Address
                        </div>
                        <div class="profile-value">
                            <a href="mailto:<?= htmlspecialchars($student['email']) ?>" style="color: var(--primary);">
                                <?= htmlspecialchars($student['email']) ?>
                            </a>
                        </div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-phone"></i> Phone Number
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['phone'] ?? 'Not provided') ?></div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-user-friends"></i> Guardian Contact
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['parent_contact'] ?? 'Not provided') ?></div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-map-marker-alt"></i> Address
                        </div>
                        <div class="profile-value"><?= nl2br(htmlspecialchars($student['address'] ?? 'Not provided')) ?></div>
                    </div>
                </div>
            </div>

            <!-- Account Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-lock"></i> Account Information</h3>
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="profile-details">
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-user"></i> Username
                        </div>
                        <div class="profile-value"><?= htmlspecialchars($student['username']) ?></div>
                    </div>
                    <div class="profile-row">
                        <div class="profile-label">
                            <i class="fas fa-calendar-check"></i> Registration Date
                        </div>
                        <div class="profile-value"><?= date('d F Y, h:i A', strtotime($student['registered_at'])) ?></div>
                    </div>
                </div>
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--border);">
                    <p style="color: var(--text-secondary); font-size: 0.85rem;">
                        <i class="fas fa-shield-alt"></i> For security reasons, please do not share your login credentials with anyone.
                    </p>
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
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>View Results</span>
                    </a>
                    <a href="change_password.php" class="quick-action-btn">
                        <i class="fas fa-key"></i>
                        <span>Change Password</span>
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
        .profile-details {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        
        .profile-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .profile-row:last-child {
            border-bottom: none;
        }
        
        .profile-label {
            width: 180px;
            font-weight: 600;
            color: var(--text-secondary);
            flex-shrink: 0;
        }
        
        .profile-label i {
            width: 25px;
            color: var(--primary);
            margin-right: 8px;
        }
        
        .profile-value {
            flex: 1;
            color: var(--text-primary);
        }
        
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .profile-row {
                flex-direction: column;
                gap: 8px;
                padding: 15px 0;
            }
            
            .profile-label {
                width: 100%;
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
