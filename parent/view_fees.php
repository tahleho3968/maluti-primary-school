<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_parent();

// Get parent details
$stmt = $pdo->prepare("SELECT full_name FROM parent_profiles WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$parent = $stmt->fetch();

// Get children
$children = $pdo->prepare("
    SELECT sp.user_id AS uid, sp.full_name, sp.class, sp.student_id 
    FROM student_profiles sp 
    JOIN parent_student_links psl ON sp.user_id = psl.student_id 
    WHERE psl.parent_id = ?
");
$children->execute([$_SESSION['user_id']]);
$children = $children->fetchAll();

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
    <title>Fee Status — Parent Dashboard</title>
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
                    <i class="fas fa-user-friends"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($parent['full_name'] ?? $_SESSION['username']); ?></div>
                <div class="user-role">Parent</div>
                <div class="user-class">Children: <?php echo count($children); ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="parent_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_attendance.php">
                        <i class="fas fa-clock"></i>
                        <span>Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_results.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Exam Results</span>
                    </a>
                </div>
                <div class="nav-item active">
                    <a href="view_fees.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Fee Status</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_schedule.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Schedule</span>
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
                <h1><i class="fas fa-money-bill-wave"></i> Children Fee Status</h1>
                <a href="parent_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if (!$children): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No children linked to your account. Please contact the school administrator.
                </div>
            <?php endif; ?>

            <?php foreach ($children as $child): 
                $fees = $pdo->prepare("
                    SELECT term, year, total_due, amount_paid, payment_date, payment_method, notes 
                    FROM fees 
                    WHERE student_id = ? 
                    ORDER BY year DESC, 
                        CASE term 
                            WHEN 'Term 1' THEN 1 
                            WHEN 'Term 2' THEN 2 
                            WHEN 'Term 3' THEN 3 
                            WHEN 'Term 4' THEN 4 
                        END
                ");
                $fees->execute([$child['uid']]);
                $records = $fees->fetchAll();
                
                $totalDue = 0;
                $totalPaid = 0;
                foreach ($records as $record) {
                    $totalDue += $record['total_due'];
                    $totalPaid += $record['amount_paid'];
                }
                $balance = $totalDue - $totalPaid;
                $balanceColor = $balance > 0 ? 'var(--danger)' : 'var(--success)';
            ?>
                <!-- Child Stats Card -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-value"><?php echo htmlspecialchars($child['full_name']); ?></div>
                        <div class="stat-label">Student Name</div>
                        <div class="stat-change">
                            <i class="fas fa-id-card"></i> ID: <?php echo htmlspecialchars($child['student_id'] ?? 'N/A'); ?>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-value"><?php echo htmlspecialchars($child['class']); ?></div>
                        <div class="stat-label">Class</div>
                        <div class="stat-change">
                            <i class="fas fa-book"></i> Grade Level
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-value" style="color: <?php echo $balanceColor; ?>;">
                            M <?php echo number_format($balance, 2); ?>
                        </div>
                        <div class="stat-label">Outstanding Balance</div>
                        <div class="stat-change">
                            <i class="fas fa-percent"></i> Due amount
                        </div>
                    </div>
                </div>

                <!-- Fee Summary Cards -->
                <div class="fee-summary">
                    <div class="fee-card total-due">
                        <div class="fee-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="fee-details">
                            <span class="fee-label">Total Due</span>
                            <span class="fee-amount">M <?php echo number_format($totalDue, 2); ?></span>
                        </div>
                    </div>
                    <div class="fee-card total-paid">
                        <div class="fee-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="fee-details">
                            <span class="fee-label">Total Paid</span>
                            <span class="fee-amount">M <?php echo number_format($totalPaid, 2); ?></span>
                        </div>
                    </div>
                    <div class="fee-card balance <?php echo $balance > 0 ? 'balance-owed' : 'balance-paid'; ?>">
                        <div class="fee-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="fee-details">
                            <span class="fee-label">Balance</span>
                            <span class="fee-amount">M <?php echo number_format($balance, 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Fee Details Table -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h3><i class="fas fa-list"></i> <?php echo htmlspecialchars($child['full_name']); ?> - Fee Payment History</h3>
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    
                    <?php if ($records): ?>
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-calendar-alt"></i> Term</th>
                                        <th><i class="fas fa-calendar-year"></i> Year</th>
                                        <th><i class="fas fa-receipt"></i> Total Due</th>
                                        <th><i class="fas fa-check-circle"></i> Amount Paid</th>
                                        <th><i class="fas fa-coins"></i> Balance</th>
                                        <th><i class="fas fa-calendar-day"></i> Payment Date</th>
                                        <th><i class="fas fa-credit-card"></i> Payment Method</th>
                                        <th><i class="fas fa-sticky-note"></i> Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($records as $f): 
                                        $recordBalance = $f['total_due'] - $f['amount_paid'];
                                        $recordBalanceColor = $recordBalance > 0 ? 'var(--danger)' : 'var(--success)';
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($f['term']); ?></strong></td>
                                            <td><?php echo $f['year']; ?></td>
                                            <td>M <?php echo number_format($f['total_due'], 2); ?></td>
                                            <td>M <?php echo number_format($f['amount_paid'], 2); ?></td>
                                            <td style="color: <?php echo $recordBalanceColor; ?>; font-weight: 600;">
                                                M <?php echo number_format($recordBalance, 2); ?>
                                            </td
                                            <td><?php echo date('d M Y', strtotime($f['payment_date'])); ?></td>
                                            <td>
                                                <?php if ($f['payment_method'] == 'Cash'): ?>
                                                    <i class="fas fa-money-bill"></i> Cash
                                                <?php elseif ($f['payment_method'] == 'Ecocash'): ?>
                                                    <i class="fas fa-mobile-alt"></i> Ecocash
                                                <?php else: ?>
                                                    <i class="fas fa-credit-card"></i> <?php echo htmlspecialchars($f['payment_method']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($f['notes'] ?: '—'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2"><strong>Totals</strong></td>
                                        <td><strong>M <?php echo number_format($totalDue, 2); ?></strong></td>
                                        <td><strong>M <?php echo number_format($totalPaid, 2); ?></strong></td>
                                        <td colspan="4"><strong style="color: <?php echo $balanceColor; ?>;">Balance: M <?php echo number_format($balance, 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <!-- Payment Status Indicator -->
                        <div style="margin-top: 20px;">
                            <div class="payment-status">
                                <span>Payment Progress: <?php echo $totalDue > 0 ? round(($totalPaid / $totalDue) * 100, 1) : 100; ?>%</span>
                                <?php if ($balance > 0): ?>
                                    <span style="color: var(--warning);"><i class="fas fa-exclamation-triangle"></i> Pending payment</span>
                                <?php else: ?>
                                    <span style="color: var(--success);"><i class="fas fa-check-circle"></i> Fully paid</span>
                                <?php endif; ?>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: <?php echo $totalDue > 0 ? ($totalPaid / $totalDue) * 100 : 100; ?>%; background: <?php echo $balance > 0 ? 'var(--warning)' : 'var(--success)'; ?>;"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No fee records found for <?php echo htmlspecialchars($child['full_name']); ?>.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Payment Information -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Payment Information</h3>
                    <i class="fas fa-credit-card"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-building" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Payment Methods</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Cash at school office, Ecocash, or Bank Transfer.</p>
                    </div>
                    <div>
                        <i class="fas fa-clock" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Payment Hours</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Monday - Friday: 8:00 AM - 3:00 PM</p>
                    </div>
                    <div>
                        <i class="fas fa-phone" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Contact Bursar</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">Call +266 5000 1234 for fee inquiries.</p>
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
                    <a href="view_attendance.php" class="quick-action-btn">
                        <i class="fas fa-clock"></i>
                        <span>View Attendance</span>
                    </a>
                    <a href="view_results.php" class="quick-action-btn">
                        <i class="fas fa-chart-line"></i>
                        <span>Exam Results</span>
                    </a>
                    <a href="view_schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>View Schedule</span>
                    </a>
                    <a href="parent_dashboard.php" class="quick-action-btn">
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
        .user-class {
            font-size: 0.75rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        .fee-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .fee-card {
            background: var(--bg-elevated);
            border-radius: var(--radius-lg);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 4px solid;
        }
        
        .total-due {
            border-left-color: var(--info);
        }
        
        .total-paid {
            border-left-color: var(--success);
        }
        
        .balance-owed {
            border-left-color: var(--danger);
        }
        
        .balance-paid {
            border-left-color: var(--success);
        }
        
        .fee-icon {
            width: 50px;
            height: 50px;
            background: var(--bg-hover);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .fee-icon i {
            font-size: 1.5rem;
        }
        
        .total-due .fee-icon i { color: var(--info); }
        .total-paid .fee-icon i { color: var(--success); }
        .balance-owed .fee-icon i { color: var(--danger); }
        .balance-paid .fee-icon i { color: var(--success); }
        
        .fee-details {
            flex: 1;
        }
        
        .fee-label {
            display: block;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .fee-amount {
            display: block;
            font-size: 1.3rem;
            font-weight: 700;
        }
        
        .total-due .fee-amount { color: var(--info); }
        .total-paid .fee-amount { color: var(--success); }
        .balance-owed .fee-amount { color: var(--danger); }
        .balance-paid .fee-amount { color: var(--success); }
        
        .payment-status {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .progress-bar-container {
            background: var(--border);
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        tfoot td {
            background: var(--bg-elevated);
            font-weight: 600;
        }
        
        .alert-info {
            background: var(--info-dim);
            color: var(--info);
            padding: 15px;
            border-radius: var(--radius-md);
            border-left: 3px solid var(--info);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .fee-summary {
                grid-template-columns: 1fr;
            }
            
            .fee-card {
                padding: 15px;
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
