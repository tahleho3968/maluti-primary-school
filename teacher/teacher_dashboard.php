<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_teacher();

$stmt = $pdo->prepare("SELECT full_name FROM teacher_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

$notes = $pdo->query("SELECT title, message, created_at FROM notifications WHERE recipient_group IN ('teachers','all') ORDER BY created_at DESC LIMIT 5")->fetchAll();

$myStudents = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM schedules WHERE teacher_id = ?");
$myStudents->execute([$_SESSION['user_id']]);
$studentCount = $myStudents->fetchColumn();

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
  <title>Teacher Dashboard — Maluti Primary School</title>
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
        <div class="user-name"><?= htmlspecialchars($teacher['full_name'] ?? $_SESSION['username']) ?></div>
        <div class="user-role">Teacher</div>
      </div>
      
      <nav class="sidebar-nav">
        <div class="nav-item active">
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
        <h1><i class="fas fa-chalkboard-teacher"></i> Teacher Dashboard</h1>
        <div class="header-right">
          <span class="welcome-text">Welcome, <?= htmlspecialchars($teacher['full_name'] ?? $_SESSION['username']) ?>!</span>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-user-graduate"></i>
          </div>
          <div class="stat-value"><?= $studentCount ?></div>
          <div class="stat-label">My Students</div>
          <div class="stat-change">
            <i class="fas fa-users"></i> Assigned to you
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-calendar-check"></i>
          </div>
          <div class="stat-value"><?= date('d M Y') ?></div>
          <div class="stat-label">Today's Date</div>
          <div class="stat-change">
            <i class="fas fa-clock"></i> Ready for attendance
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-bell"></i>
          </div>
          <div class="stat-value"><?= count($notes) ?></div>
          <div class="stat-label">New Notifications</div>
          <div class="stat-change">
            <i class="fas fa-envelope"></i> Latest updates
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
          <a href="mark_attendance.php" class="quick-action-btn">
            <i class="fas fa-check-circle"></i>
            <span>Mark Attendance</span>
          </a>
          <a href="add_exam.php" class="quick-action-btn">
            <i class="fas fa-plus-circle"></i>
            <span>Add Exam</span>
          </a>
          <a href="add_results.php" class="quick-action-btn">
            <i class="fas fa-edit"></i>
            <span>Add Results</span>
          </a>
          <a href="generate_report_card.php" class="quick-action-btn">
            <i class="fas fa-print"></i>
            <span>Print Report</span>
          </a>
        </div>
      </div>

      <!-- Recent Notifications -->
      <div class="dashboard-card">
        <div class="dashboard-card-header">
          <h3><i class="fas fa-bell"></i> Recent Notifications</h3>
          <i class="fas fa-envelope"></i>
        </div>
        
        <?php if ($notes): ?>
          <?php foreach ($notes as $n): ?>
            <div class="notification-card">
              <h4><i class="fas fa-bullhorn"></i> <?= htmlspecialchars($n['title']) ?></h4>
              <p><?= nl2br(htmlspecialchars($n['message'])) ?></p>
              <small><i class="fas fa-clock"></i> <?= date('d M Y H:i', strtotime($n['created_at'])) ?></small>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No notifications at this time.
          </div>
        <?php endif; ?>
      </div>

      <!-- Quick Tips -->
      <div class="dashboard-card">
        <div class="dashboard-card-header">
          <h3><i class="fas fa-lightbulb"></i> Quick Tips</h3>
          <i class="fas fa-info-circle"></i>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
          <div>
            <i class="fas fa-check-circle" style="color: var(--primary);"></i>
            <strong>Mark Attendance Daily</strong>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Record student attendance at the start of each class.</p>
          </div>
          <div>
            <i class="fas fa-chart-line" style="color: var(--primary);"></i>
            <strong>Update Results</strong>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Enter exam results promptly for accurate reporting.</p>
          </div>
          <div>
            <i class="fas fa-calendar" style="color: var(--primary);"></i>
            <strong>Check Schedule</strong>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Review your daily schedule to stay organized.</p>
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
    .alert-info {
      background: var(--info-dim);
      color: var(--info);
      padding: 15px;
      border-radius: var(--radius-md);
      border-left: 3px solid var(--info);
    }
  </style>

  <script>
    function toggleSidebar() {
      document.querySelector('.sidebar').classList.toggle('open');
    }
  </script>
</body>
</html>
