<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';
require_admin();

if (!isset($_GET['user_id'])) {
    header("Location: manage_parents.php");
    exit();
}

$user_id = $_GET['user_id'];

// Fetch parent and user info
$stmt = $pdo->prepare("
    SELECT u.username, u.email, u.phone, pp.full_name, pp.relationship, pp.contact_number, pp.address, pp.occupation
    FROM users u
    JOIN parent_profiles pp ON u.user_id = pp.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$parent = $stmt->fetch();

if (!$parent) {
    header("Location: manage_parents.php");
    exit();
}

// Fetch linked students
$linkedStmt = $pdo->prepare("
    SELECT sp.user_id, sp.full_name, sp.class
    FROM parent_student_links psl
    JOIN student_profiles sp ON psl.student_id = sp.user_id
    WHERE psl.parent_id = ?
");
$linkedStmt->execute([$user_id]);
$linkedStudents = $linkedStmt->fetchAll();

// Fetch all students for linking dropdown
$allStudents = $pdo->query("SELECT user_id, full_name, class FROM student_profiles ORDER BY full_name")->fetchAll();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_parent'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $full_name = $_POST['full_name'];
    $relationship = $_POST['relationship'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    $occupation = $_POST['occupation'];
    
    // Update password only if provided
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $password, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $phone, $user_id]);
    }

    // Update parent_profiles
    $stmt = $pdo->prepare("UPDATE parent_profiles SET full_name = ?, relationship = ?, contact_number = ?, address = ?, occupation = ? WHERE user_id = ?");
    $stmt->execute([$full_name, $relationship, $contact_number, $address, $occupation, $user_id]);

    // Handle student linking
    if (isset($_POST['link_student']) && !empty($_POST['link_student'])) {
        $student_id = $_POST['link_student'];
        // Check if link already exists
        $checkLink = $pdo->prepare("SELECT * FROM parent_student_links WHERE parent_id = ? AND student_id = ?");
        $checkLink->execute([$user_id, $student_id]);
        if ($checkLink->rowCount() == 0) {
            $linkStmt = $pdo->prepare("INSERT INTO parent_student_links (parent_id, student_id) VALUES (?, ?)");
            $linkStmt->execute([$user_id, $student_id]);
        }
    }
    
    // Handle unlinking
    if (isset($_POST['unlink_student']) && !empty($_POST['unlink_student'])) {
        $unlinkStmt = $pdo->prepare("DELETE FROM parent_student_links WHERE parent_id = ? AND student_id = ?");
        $unlinkStmt->execute([$user_id, $_POST['unlink_student']]);
    }

    // Log activity
    $logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([$_SESSION['user_id'], 'edit_parent', "Edited parent ID: $user_id"]);

    header("Location: manage_parents.php");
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
    <title>Edit Parent - Admin Dashboard</title>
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
                <div class="nav-item active">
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
                <h1><i class="fas fa-user-edit"></i> Edit Parent/Guardian</h1>
                <a href="manage_parents.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Parents
                </a>
            </div>

            <!-- Edit Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-user-friends"></i> Parent Information</h3>
                    <i class="fas fa-edit"></i>
                </div>

                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($parent['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Leave blank to keep current password">
                        <small style="color: var(--text-muted);">Only fill if you want to change the password</small>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($parent['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-heart"></i> Relationship</label>
                        <select name="relationship" required>
                            <option value="">Select Relationship</option>
                            <option value="Father" <?php echo $parent['relationship'] == 'Father' ? 'selected' : ''; ?>>Father</option>
                            <option value="Mother" <?php echo $parent['relationship'] == 'Mother' ? 'selected' : ''; ?>>Mother</option>
                            <option value="Guardian" <?php echo $parent['relationship'] == 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                            <option value="Grandfather" <?php echo $parent['relationship'] == 'Grandfather' ? 'selected' : ''; ?>>Grandfather</option>
                            <option value="Grandmother" <?php echo $parent['relationship'] == 'Grandmother' ? 'selected' : ''; ?>>Grandmother</option>
                            <option value="Aunt" <?php echo $parent['relationship'] == 'Aunt' ? 'selected' : ''; ?>>Aunt</option>
                            <option value="Uncle" <?php echo $parent['relationship'] == 'Uncle' ? 'selected' : ''; ?>>Uncle</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Occupation</label>
                        <input type="text" name="occupation" value="<?php echo htmlspecialchars($parent['occupation'] ?? ''); ?>" placeholder="e.g., Teacher, Doctor, Business">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Contact Number</label>
                        <input type="text" name="contact_number" value="<?php echo htmlspecialchars($parent['contact_number']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($parent['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Alternative Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($parent['phone']); ?>" placeholder="Alternative contact number">
                    </div>

                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea name="address" rows="3"><?php echo htmlspecialchars($parent['address']); ?></textarea>
                    </div>

                    <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px;">
                        <button type="submit" name="update_parent" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Parent
                        </button>
                        <a href="manage_parents.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Linked Students Section -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-child"></i> Linked Students</h3>
                    <i class="fas fa-link"></i>
                </div>

                <?php if (count($linkedStudents) > 0): ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-id-card"></i> Student ID</th>
                                    <th><i class="fas fa-user"></i> Student Name</th>
                                    <th><i class="fas fa-graduation-cap"></i> Class</th>
                                    <th><i class="fas fa-trash"></i> Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($linkedStudents as $student): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="unlink_student" value="<?php echo $student['user_id']; ?>">
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['user_id']); ?></td>
                                            <td><?php echo htmlspecialchars($student['full_name']); ?></td
                                            <td><?php echo htmlspecialchars($student['class']); ?></td
                                            <td class="action-buttons">
                                                <button type="submit" name="update_parent" class="btn btn-sm btn-danger" onclick="return confirm('Remove this student from parent\'s linked list?')">
                                                    <i class="fas fa-unlink"></i> Unlink
                                                </button>
                                            </td
                                        </tr>
                                    </form>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No students linked to this parent yet.
                    </div>
                <?php endif; ?>

                <!-- Add Student Link -->
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--border);">
                    <h4><i class="fas fa-plus-circle"></i> Link Additional Student</h4>
                    <form method="POST" class="form-grid" style="margin-top: 10px;">
                        <div class="form-group">
                            <label><i class="fas fa-user-graduate"></i> Select Student</label>
                            <select name="link_student">
                                <option value="">-- Select Student --</option>
                                <?php 
                                $linkedIds = array_column($linkedStudents, 'user_id');
                                foreach ($allStudents as $student):
                                    if (!in_array($student['user_id'], $linkedIds)):
                                ?>
                                    <option value="<?php echo $student['user_id']; ?>">
                                        <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['class']); ?>)
                                    </option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                        </div>
                        <div class="form-group full-width" style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="submit" name="update_parent" class="btn btn-primary">
                                <i class="fas fa-link"></i> Link Student
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Parent Information Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-info-circle"></i> Parent Information</h3>
                    <i class="fas fa-question-circle"></i>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-id-card" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Parent ID</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo $user_id; ?></p>
                    </div>
                    <div>
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Last Updated</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo date('d M Y, H:i'); ?></p>
                    </div>
                    <div>
                        <i class="fas fa-users" style="color: var(--primary);"></i>
                        <strong style="color: var(--text-primary);">Linked Students</strong>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;"><?php echo count($linkedStudents); ?> student(s)</p>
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
                    <a href="manage_parents.php" class="quick-action-btn">
                        <i class="fas fa-list"></i>
                        <span>All Parents</span>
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
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 0.75rem;
        }
        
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
