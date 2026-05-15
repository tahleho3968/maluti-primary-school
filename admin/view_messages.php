<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle mark as read
if (isset($_GET['mark_read'])) {
    $id = $_GET['mark_read'];
    $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: view_messages.php");
    exit();
}

// Handle delete message
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: view_messages.php");
    exit();
}

// Handle reply (you can implement email reply functionality)
if (isset($_POST['reply']) && isset($_POST['message_id'])) {
    $message_id = $_POST['message_id'];
    $reply_text = $_POST['reply_text'];
    $stmt = $pdo->prepare("UPDATE contact_messages SET reply = ?, is_replied = 1 WHERE id = ?");
    $stmt->execute([$reply_text, $message_id]);
    header("Location: view_messages.php");
    exit();
}

// Fetch all messages
$stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY date_sent DESC");
$messages = $stmt->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$unreadCount = $totalMessages;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Contact Messages - Admin</title>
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
                <div class="nav-item active">
                    <a href="view_messages.php">
                        <i class="fas fa-envelope"></i>
                        <span>Contact Messages</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge"><?php echo $unreadCount; ?></span>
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
                <h1><i class="fas fa-envelope"></i> Contact Messages</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-value"><?= count($messages) ?></div>
                    <div class="stat-label">Total Messages</div>
                    <div class="stat-change">
                        <i class="fas fa-history"></i> All time
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope-open"></i>
                    </div>
                    <div class="stat-value" style="color: var(--warning);"><?= $unreadCount ?></div>
                    <div class="stat-label">Unread Messages</div>
                    <div class="stat-change">
                        <i class="fas fa-clock"></i> Awaiting response
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value" style="color: var(--success);">
                        <?= count(array_filter($messages, fn($m) => ($m['is_read'] ?? 0) == 1)) ?>
                    </div>
                    <div class="stat-label">Read Messages</div>
                    <div class="stat-change">
                        <i class="fas fa-check"></i> Processed
                    </div>
                </div>
            </div>

            <!-- Messages List -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> All Contact Messages</h3>
                    <i class="fas fa-comments"></i>
                </div>
                
                <?php if (count($messages) > 0): ?>
                    <div class="table-wrapper">
                        <tr>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Message</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $count = 1;
                                foreach ($messages as $row): 
                                    $isRead = isset($row['is_read']) ? $row['is_read'] : 0;
                                ?>
                                    <tr style="<?= !$isRead ? 'background: var(--accent-dim);' : '' ?>">
                                        <td><?= $count++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= htmlspecialchars($row['email']) ?>" style="color: var(--accent);">
                                                <?= htmlspecialchars($row['email']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div style="max-width: 300px; white-space: normal; word-wrap: break-word;">
                                                <?= nl2br(htmlspecialchars(substr($row['message'], 0, 100))) ?>
                                                <?= strlen($row['message']) > 100 ? '...' : '' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <small><?= date("d M Y, H:i", strtotime($row['date_sent'])) ?></small>
                                        </td>
                                        <td>
                                            <?php if (!$isRead): ?>
                                                <span style="color: var(--warning);">
                                                    <i class="fas fa-circle"></i> Unread
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--success);">
                                                    <i class="fas fa-check-circle"></i> Read
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <button onclick="viewMessage(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['full_name'])) ?>', '<?= htmlspecialchars(addslashes($row['email'])) ?>', '<?= htmlspecialchars(addslashes($row['message'])) ?>')" 
                                                    class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <?php if (!$isRead): ?>
                                                <a href="?mark_read=<?= $row['id'] ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Mark Read
                                                </a>
                                            <?php endif; ?>
                                            <a href="?delete=<?= $row['id'] ?>" 
                                               onclick="return confirm('Delete this message?')" 
                                               class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No messages found. When users contact you through the website, their messages will appear here.
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- View Message Modal -->
    <div id="messageModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: var(--bg-surface); border-radius: var(--radius-lg); max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; margin: 20px;">
            <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                <h3 id="modalTitle" style="color: var(--text-primary); margin: 0;">Message Details</h3>
                <button onclick="closeModal()" style="background: none; border: none; color: var(--text-secondary); font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 20px;">
                <p><strong><i class="fas fa-user"></i> From:</strong> <span id="modalName"></span></p>
                <p><strong><i class="fas fa-envelope"></i> Email:</strong> <span id="modalEmail"></span></p>
                <p><strong><i class="fas fa-calendar"></i> Date:</strong> <span id="modalDate"></span></p>
                <p><strong><i class="fas fa-comment"></i> Message:</strong></p>
                <div id="modalMessage" style="background: var(--bg-elevated); padding: 15px; border-radius: var(--radius-md); margin-top: 10px; white-space: pre-wrap;"></div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border); display: flex; gap: 10px; justify-content: flex-end;">
                <button onclick="closeModal()" class="btn btn-secondary">Close</button>
                <a href="#" id="replyEmailLink" class="btn btn-primary">
                    <i class="fas fa-reply"></i> Reply via Email
                </a>
            </div>
        </div>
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
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
            margin: 0 2px;
        }
        
        .btn-primary {
            background: var(--accent);
            color: white;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
        
        function viewMessage(id, name, email, message) {
            document.getElementById('modalName').innerHTML = name;
            document.getElementById('modalEmail').innerHTML = email;
            document.getElementById('modalMessage').innerHTML = message;
            document.getElementById('replyEmailLink').href = 'mailto:' + email + '?subject=Response to your inquiry - Maluti Primary School';
            document.getElementById('messageModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('messageModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('messageModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
