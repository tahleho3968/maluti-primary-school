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

$success = '';
$error = '';

// Handle fee payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $student_id = $_POST['student_id'];
    $term = $_POST['term'];
    $year = $_POST['year'];
    $total_due = $_POST['total_due'];
    $amount_paid = $_POST['amount_paid'];
    $payment_method = $_POST['payment_method'];
    $notes = $_POST['notes'];
    $receipt_number = 'RCP-' . strtoupper(uniqid());

    // Validate amount paid
    if ($amount_paid > $total_due) {
        $error = "Amount paid cannot exceed total due amount.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO fees (student_id, term, year, total_due, amount_paid, payment_date, payment_method, notes, receipt_number) 
            VALUES (?, ?, ?, ?, ?, CURRENT_DATE, ?, ?, ?)
        ");
        $stmt->execute([$student_id, $term, $year, $total_due, $amount_paid, $payment_method, $notes, $receipt_number]);
        
        // Log activity
        $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
        $logStmt->execute([$_SESSION['user_id'], 'add_fee_payment', "Added fee payment for student ID: $student_id, Amount: $amount_paid"]);
        
        $success = "Fee payment recorded successfully! Receipt #: $receipt_number";
    }
}

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

$years = range(date('Y') - 1, date('Y') + 1);
$terms = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];
$paymentMethods = ['Cash', 'Ecocash', 'Bank Transfer', 'Cheque'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Fee Payment - Admin Dashboard</title>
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
                <h1><i class="fas fa-plus-circle"></i> Record Fee Payment</h1>
                <a href="fees_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Fees Dashboard
                </a>
            </div>

            <!-- Add Payment Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-receipt"></i> Payment Details</h3>
                    <i class="fas fa-money-bill-wave"></i>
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
                        <label><i class="fas fa-calendar-alt"></i> Term</label>
                        <select name="term" required>
                            <option value="">-- Select Term --</option>
                            <?php foreach ($terms as $term): ?>
                                <option value="<?php echo $term; ?>"><?php echo $term; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-year"></i> Year</label>
                        <select name="year" required>
                            <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo $year == date('Y') ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-receipt"></i> Total Due (M)</label>
                        <input type="number" step="0.01" name="total_due" placeholder="0.00" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Amount Paid (M)</label>
                        <input type="number" step="0.01" name="amount_paid" placeholder="0.00" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Payment Method</label>
                        <select name="payment_method" required>
                            <option value="">-- Select Method --</option>
                            <?php foreach ($paymentMethods as $method): ?>
                                <option value="<?php echo $method; ?>"><?php echo $method; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label><i class="fas fa-sticky-note"></i> Notes (Optional)</label>
                        <textarea name="notes" rows="3" placeholder="Additional notes about this payment..."></textarea>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" name="submit_payment" class="btn btn-primary">
                            <i class="fas fa-save"></i> Record Payment
                        </button>
                        <a href="fees_dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Recent Payments Info -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Payment Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-receipt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Receipt Number</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Auto-generated for each transaction</p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Payment Date</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Set to current date automatically</p>
                    </div>
                    <div>
                        <i class="fas fa-exclamation-triangle" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Note</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Amount paid cannot exceed total due</p>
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
                    <a href="fees_dashboard.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>Fee Dashboard</span>
                    </a>
                    <a href="view_fee_history.php" class="quick-action-btn">
                        <i class="fas fa-history"></i>
                        <span>View History</span>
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
