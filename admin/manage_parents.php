<?php 
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ADD parent
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_parent'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'parent';
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    // Insert into users table
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, email, phone) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $password, $role, $email, $phone]);
    $user_id = $pdo->lastInsertId(); // New parent's user_id

    // Insert into parent_profiles 
    $full_name = $_POST['full_name'];
    $relationship = $_POST['relationship'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];

    try {
        $stmt = $pdo->prepare("INSERT INTO parent_profiles (user_id, full_name, relationship, contact_number, address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $full_name, $relationship, $contact_number, $address]);

        // Optional: Link parent to student if selected
        if (!empty($_POST['student_id'])) {
            $student_id = $_POST['student_id']; // this is student's user_id
            $link_stmt = $pdo->prepare("INSERT INTO parent_student_links (parent_id, student_id) VALUES (?, ?)");
            $link_stmt->execute([$user_id, $student_id]);
        }

        header("Location: manage_parents.php");
        exit();
    } catch (PDOException $e) {
        echo "<p style='color:red;'>Error inserting parent profile: " . $e->getMessage() . "</p>";
        exit();
    }
}

// DELETE parent
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];

    // Delete links first
    $pdo->prepare("DELETE FROM parent_student_links WHERE parent_id = ?")->execute([$user_id]);

    // Delete profile and user
    $pdo->prepare("DELETE FROM parent_profiles WHERE user_id = ?")->execute([$user_id]);
    $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$user_id]);

    header("Location: manage_parents.php");
    exit();
}

// Get all parents (and fetch linked student names - multiple possible)
$parents = $pdo->query("
    SELECT 
        pp.id, u.user_id, u.username, pp.full_name, pp.relationship, 
        pp.contact_number, pp.address, u.email, u.phone, 
        GROUP_CONCAT(s.full_name SEPARATOR ', ') AS student_names
    FROM parent_profiles pp
    JOIN users u ON pp.user_id = u.user_id
    LEFT JOIN parent_student_links psl ON pp.user_id = psl.parent_id
    LEFT JOIN student_profiles s ON psl.student_id = s.user_id
    GROUP BY pp.id, u.user_id, u.username, pp.full_name, pp.relationship, pp.contact_number, pp.address, u.email, u.phone
    ORDER BY pp.registered_at DESC
")->fetchAll();

// Get counts for sidebar
$totalStudents = $pdo->query("SELECT COUNT(*) FROM student_profiles")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM teacher_profiles")->fetchColumn();
$totalParents = $pdo->query("SELECT COUNT(*) FROM parent_profiles")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Fetch students for dropdown
$students = $pdo->query("SELECT user_id, full_name FROM student_profiles ORDER BY full_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Parents - Admin Dashboard</title>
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
                <h1><i class="fas fa-users"></i> Manage Parents</h1>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Add Parent Form -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-user-plus"></i> Add New Parent/Guardian</h3>
                    <i class="fas fa-family"></i>
                </div>
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" placeholder="Username" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Full Name</label>
                        <input type="text" name="full_name" placeholder="Full Name" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-heart"></i> Relationship</label>
                        <select name="relationship" required>
                            <option value="">Select Relationship</option>
                            <option value="Father">Father</option>
                            <option value="Mother">Mother</option>
                            <option value="Guardian">Guardian</option>
                            <option value="Grandfather">Grandfather</option>
                            <option value="Grandmother">Grandmother</option>
                            <option value="Aunt">Aunt</option>
                            <option value="Uncle">Uncle</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-child"></i> Link to Student</label>
                        <select name="student_id">
                            <option value="">-- Optional: Link to Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['user_id'] ?>">
                                    <?= htmlspecialchars($student['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Contact Number</label>
                        <input type="text" name="contact_number" placeholder="e.g., +26650001234" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" placeholder="Email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> Phone (Alternative)</label>
                        <input type="text" name="phone" placeholder="Alternative Phone">
                    </div>
                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea name="address" placeholder="Address" rows="3"></textarea>
                    </div>
                    <div class="form-group full-width">
                        <button type="submit" name="add_parent" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Parent
                        </button>
                    </div>
                </form>
            </div>

            <!-- Parents List -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h3><i class="fas fa-list"></i> Parents List</h3>
                    <i class="fas fa-users"></i>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Relationship</th>
                                <th>Linked Student(s)</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($parents as $parent): ?>
                            <tr>
                                <td><?= $parent['user_id'] ?></td>
                                <td><?= htmlspecialchars($parent['username']) ?></td>
                                <td><?= htmlspecialchars($parent['full_name']) ?></td>
                                <td><?= htmlspecialchars($parent['relationship']) ?></td>
                                <td><?= htmlspecialchars($parent['student_names'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($parent['contact_number']) ?></td>
                                <td><?= htmlspecialchars($parent['email']) ?></td>
                                <td class="action-buttons">
                                    <a href="edit_parent.php?user_id=<?= $parent['user_id'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="manage_parents.php?delete=<?= $parent['user_id'] ?>" 
                                       onclick="return confirm('Delete this parent? This will also remove all linked students.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                
    
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>
