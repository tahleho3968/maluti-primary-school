<?php
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get filter values
$classFilter = $_GET['class'] ?? '';
$termFilter = $_GET['term'] ?? '';

// Build query
$query = "
    SELECT s.user_id, sp.full_name, sp.class, 
           COALESCE(SUM(f.total_due), 0) AS total_due,
           COALESCE(SUM(f.amount_paid), 0) AS total_paid
    FROM student_profiles sp
    JOIN users s ON sp.user_id = s.user_id
    LEFT JOIN fees f ON s.user_id = f.student_id
";

// Add filters
$where = [];
$params = [];

if ($classFilter !== '') {
    $where[] = "sp.class = ?";
    $params[] = $classFilter;
}

if ($termFilter !== '') {
    $where[] = "f.term = ?";
    $params[] = $termFilter;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " GROUP BY s.user_id, sp.full_name, sp.class ORDER BY sp.class, sp.full_name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Calculate totals
$totalAllDue = array_sum(array_column($students, 'total_due'));
$totalAllPaid = array_sum(array_column($students, 'total_paid'));
$totalAllBalance = $totalAllDue - $totalAllPaid;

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
    <title>Fee Management Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-money-bill-wave"></i> Fee Management Dashboard</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-value">M <?= number_format($totalAllDue, 2) ?></div>
                    <div class="stat-label">Total Fees Due</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> All students combined
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-value">M <?= number_format($totalAllPaid, 2) ?></div>
                    <div class="stat-label">Total Fees Paid</div>
                    <div class="stat-change">
                        <i class="fas fa-check-circle" style="color: var(--success);"></i> Received payments
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-simple"></i>
                    </div>
                    <div class="stat-value" style="color: <?= $totalAllBalance > 0 ? 'var(--danger)' : 'var(--success)' ?>;">
                        M <?= number_format($totalAllBalance, 2) ?>
                    </div>
                    <div class="stat-label">Outstanding Balance</div>
                    <div class="stat-change">
                        <?php if ($totalAllBalance > 0): ?>
                            <i class="fas fa-exclamation-triangle"></i> Needs collection
                        <?php else: ?>
                            <i class="fas fa-check"></i> Fully paid
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter Fees</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Class</label>
                        <select name="class">
                            <option value="">All Classes</option>
                            <option value="Grade 1" <?= $classFilter == 'Grade 1' ? 'selected' : '' ?>>Grade 1</option>
                            <option value="Grade 2" <?= $classFilter == 'Grade 2' ? 'selected' : '' ?>>Grade 2</option>
                            <option value="Grade 3" <?= $classFilter == 'Grade 3' ? 'selected' : '' ?>>Grade 3</option>
                            <option value="Grade 4" <?= $classFilter == 'Grade 4' ? 'selected' : '' ?>>Grade 4</option>
                            <option value="Grade 5" <?= $classFilter == 'Grade 5' ? 'selected' : '' ?>>Grade 5</option>
                            <option value="Grade 6" <?= $classFilter == 'Grade 6' ? 'selected' : '' ?>>Grade 6</option>
                            <option value="Grade 7" <?= $classFilter == 'Grade 7' ? 'selected' : '' ?>>Grade 7</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Term</label>
                        <select name="term">
                            <option value="">All Terms</option>
                            <option value="Term 1" <?= $termFilter == 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                            <option value="Term 2" <?= $termFilter == 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                            <option value="Term 3" <?= $termFilter == 'Term 3' ? 'selected' : '' ?>>Term 3</option>
                            <option value="Term 4" <?= $termFilter == 'Term 4' ? 'selected' : '' ?>>Term 4</option>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="fees_dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="add_fee_payment.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Record Payment</span>
                    </a>
                    <a href="view_fee_history.php" class="quick-action-btn">
                        <i class="fas fa-history"></i>
                        <span>View All History</span>
                    </a>
                </div>
            </div>

            <!-- Fees Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Student Fee Summary</h3>
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                
                <?php if (count($students) > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Class</th>
                                    <th>Total Due</th>
                                    <th>Total Paid</th>
                                    <th>Balance</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): 
                                    $balance = $student['total_due'] - $student['total_paid'];
                                ?>
                                    <tr>
                                        <td><?= $student['user_id'] ?></td>
                                        <td><?= htmlspecialchars($student['full_name']) ?></td>
                                        <td><?= htmlspecialchars($student['class']) ?></td>
                                        <td>M <?= number_format($student['total_due'], 2) ?></td>
                                        <td>M <?= number_format($student['total_paid'], 2) ?></td>
                                        <td style="color: <?= $balance > 0 ? 'var(--danger)' : 'var(--success)' ?>; font-weight: 600;">
                                            M <?= number_format($balance, 2) ?>
                                            <?php if ($balance <= 0): ?>
                                                <i class="fas fa-check-circle"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="view_fee_history.php?student_id=<?= $student['user_id'] ?>">
                                                <i class="fas fa-history"></i> History
                                            </a>
                                            <a href="add_fee_payment.php?student_id=<?= $student['user_id'] ?>">
                                                <i class="fas fa-plus-circle"></i> Payment
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No fee records found for the selected filters.
                    </div>
                <?php endif; ?>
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
