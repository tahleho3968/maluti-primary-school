<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin();

// Fetch students for dropdown
$students = $pdo->query("
    SELECT u.user_id, u.username, sp.full_name, sp.class
    FROM users u 
    JOIN student_profiles sp ON u.user_id = sp.user_id 
    WHERE u.role = 'student'
    ORDER BY sp.full_name ASC
")->fetchAll();

// Handle filter form
$where = "1=1";
$params = [];

if (!empty($_GET['student_id'])) {
    $where .= " AND f.student_id = ?";
    $params[] = $_GET['student_id'];
}
if (!empty($_GET['term'])) {
    $where .= " AND f.term = ?";
    $params[] = $_GET['term'];
}
if (!empty($_GET['year'])) {
    $where .= " AND f.year = ?";
    $params[] = $_GET['year'];
}

// Fetch fee records
$stmt = $pdo->prepare("
    SELECT f.*, sp.full_name, sp.class
    FROM fees f 
    JOIN student_profiles sp ON f.student_id = sp.user_id 
    WHERE $where 
    ORDER BY f.payment_date DESC
");
$stmt->execute($params);
$fee_records = $stmt->fetchAll();

// Calculate totals
$totalDue = array_sum(array_column($fee_records, 'total_due'));
$totalPaid = array_sum(array_column($fee_records, 'amount_paid'));
$totalBalance = $totalDue - $totalPaid;

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

$terms = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];
$years = range(date('Y') - 2, date('Y'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Fee History - Admin Dashboard</title>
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
                <h1><i class="fas fa-history"></i> Fee Payment History</h1>
                <a href="fees_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Fees Dashboard
                </a>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-value">M <?php echo number_format($totalDue, 2); ?></div>
                    <div class="stat-label">Total Due</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i> Filtered total
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value" style="color: var(--success);">M <?php echo number_format($totalPaid, 2); ?></div>
                    <div class="stat-label">Total Paid</div>
                    <div class="stat-change">
                        <i class="fas fa-credit-card"></i> Collected
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-value" style="color: <?php echo $totalBalance > 0 ? 'var(--danger)' : 'var(--success)'; ?>;">
                        M <?php echo number_format($totalBalance, 2); ?>
                    </div>
                    <div class="stat-label">Outstanding Balance</div>
                    <div class="stat-change">
                        <?php if ($totalBalance > 0): ?>
                            <i class="fas fa-exclamation-triangle"></i> Due amount
                        <?php else: ?>
                            <i class="fas fa-check"></i> Fully paid
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo count($fee_records); ?></div>
                    <div class="stat-label">Transactions</div>
                    <div class="stat-change">
                        <i class="fas fa-history"></i> Total records
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-filter"></i> Filter Payment History</h3>
                    <i class="fas fa-search"></i>
                </div>
                <form method="GET" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Student</label>
                        <select name="student_id">
                            <option value="">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['user_id']; ?>" <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $student['user_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['class']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Term</label>
                        <select name="term">
                            <option value="">All Terms</option>
                            <?php foreach ($terms as $term): ?>
                                <option value="<?php echo $term; ?>" <?php echo (isset($_GET['term']) && $_GET['term'] == $term) ? 'selected' : ''; ?>>
                                    <?php echo $term; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-year"></i> Year</label>
                        <select name="year">
                            <option value="">All Years</option>
                            <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo (isset($_GET['year']) && $_GET['year'] == $year) ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="view_fee_history.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Fee History Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Payment Records</h3>
                    <div>
                        <?php if (count($fee_records) > 0): ?>
                            <button class="btn btn-success" onclick="printDiv('feeHistorySection')">
                                <i class="fas fa-print"></i> Print / Export
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (count($fee_records) > 0): ?>
                    <div id="feeHistorySection">
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-user"></i> Student</th>
                                        <th><i class="fas fa-graduation-cap"></i> Class</th>
                                        <th><i class="fas fa-calendar-alt"></i> Term</th>
                                        <th><i class="fas fa-calendar-year"></i> Year</th>
                                        <th><i class="fas fa-receipt"></i> Total Due</th>
                                        <th><i class="fas fa-check-circle"></i> Paid</th>
                                        <th><i class="fas fa-coins"></i> Balance</th>
                                        <th><i class="fas fa-calendar-day"></i> Payment Date</th>
                                        <th><i class="fas fa-credit-card"></i> Method</th>
                                        <th><i class="fas fa-sticky-note"></i> Notes</th>
                                        <th><i class="fas fa-barcode"></i> Receipt #</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fee_records as $record): 
                                        $balance = $record['total_due'] - $record['amount_paid'];
                                        $balanceColor = $balance > 0 ? 'var(--danger)' : 'var(--success)';
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($record['full_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($record['class']); ?></td>
                                            <td><?php echo htmlspecialchars($record['term']); ?></td>
                                            <td><?php echo $record['year']; ?></td>
                                            <td>M <?php echo number_format($record['total_due'], 2); ?></td
                                            <td>M <?php echo number_format($record['amount_paid'], 2); ?></td
                                            <td style="color: <?php echo $balanceColor; ?>; font-weight: 600;">
                                                M <?php echo number_format($balance, 2); ?>
                                            </td
                                            <td><?php echo date('d M Y', strtotime($record['payment_date'])); ?></td
                                            <td>
                                                <?php 
                                                $methodIcon = match($record['payment_method']) {
                                                    'Cash' => 'fas fa-money-bill',
                                                    'Ecocash' => 'fas fa-mobile-alt',
                                                    'Bank Transfer' => 'fas fa-university',
                                                    default => 'fas fa-credit-card'
                                                };
                                                ?>
                                                <i class="<?php echo $methodIcon; ?>"></i> <?php echo htmlspecialchars($record['payment_method']); ?>
                                            </td
                                            <td><?php echo htmlspecialchars($record['notes'] ?: '—'); ?></td
                                            <td>
                                                <small><?php echo htmlspecialchars($record['receipt_number'] ?? 'N/A'); ?></small>
                                            </td
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4"><strong>Totals</strong></td>
                                        <td><strong>M <?php echo number_format($totalDue, 2); ?></strong></td
                                        <td><strong>M <?php echo number_format($totalPaid, 2); ?></strong></td
                                        <td><strong style="color: <?php echo $totalBalance > 0 ? 'var(--danger)' : 'var(--success)'; ?>;">
                                            M <?php echo number_format($totalBalance, 2); ?>
                                        </strong></td
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No fee records found for the selected filters.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="quick-actions">
                    <a href="fees_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>Fee Dashboard</span>
                    </a>
                    <a href="add_fee_payment.php" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Payment</span>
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
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        tfoot td {
            background: var(--bg-elevated);
            font-weight: 600;
        }
        
        @media print {
            .sidebar, .menu-toggle, .content-header, .stats-grid, .filter-form, 
            .quick-actions, footer, .theme-switch, .dashboard-card-header .btn {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            
            .dashboard-card {
                box-shadow: none;
                border: 1px solid #ccc;
            }
            
            body, .dashboard-layout, .main-content {
                background: white;
            }
            
            .data-table th {
                background: #f0f0f0;
                color: #000;
            }
            
            .data-table td {
                color: #000;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function printDiv(divId) {
            var printContents = document.getElementById(divId).innerHTML;
            var originalContents = document.body.innerHTML;
            
            document.body.innerHTML = '<div style="padding: 20px;">' + printContents + '</div>';
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }
    </script>
</body>
</html>
