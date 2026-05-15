<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

secure_session_start();

// Already logged in — redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    $map = [
        'admin' => 'admin/admin_dashboard.php',
        'teacher' => 'teacher/teacher_dashboard.php',
        'student' => 'student/student_dashboard.php',
        'parent' => 'parent/parent_dashboard.php'
    ];
    $dest = $map[$_SESSION['role']] ?? 'index.php';
    header("Location: $dest");
    exit;
}

$error = '';
$timeout = isset($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($username) || empty($password) || empty($role)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ? AND is_active = 1");
        $stmt->execute([$username, $role]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session on login for security
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['_last_activity'] = time();
            $_SESSION['_initiated'] = true;
            
            // Update last login timestamp
            try {
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $updateStmt->execute([$user['user_id']]);
            } catch (Exception $e) {
                // Skip if column doesn't exist
            }
            
            // Redirect based on role
            $map = [
                'admin' => 'admin/admin_dashboard.php',
                'teacher' => 'teacher/teacher_dashboard.php',
                'student' => 'student/student_dashboard.php',
                'parent' => 'parent/parent_dashboard.php'
            ];
            header('Location: ' . ($map[$role] ?? 'index.php'));
            exit;
        } else {
            $error = "Invalid username, password, or role.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Maluti Primary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <a href="index.php" class="home-button"><i class="fas fa-home"></i> Home</a>

    <video autoplay loop muted playsinline>
        <source src="assets/videos/paki.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>

    <div class="content">
        <div class="text">🏫 Maluti Primary School</div>
        <div class="subtitle">School Management System</div>

        <?php if ($timeout): ?>
            <div class="alert alert-warning">
                <i class="fas fa-clock"></i> Your session expired. Please log in again.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <?= csrf_field() ?>

            <div class="field">
                <span class="fas fa-user"></span>
                <input type="text" name="username" placeholder="Username" required autofocus>
            </div>

            <div class="field">
                <span class="fas fa-lock"></span>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <span class="toggle-password" onclick="togglePassword()">
                    <i class="fas fa-eye"></i>
                </span>
            </div>

            <div class="field">
                <span class="fas fa-id-badge"></span>
                <select name="role" required>
                    <option value="">— Select Role —</option>
                    <option value="admin">Administrator</option>
                    <option value="teacher">Teacher</option>
                    <option value="student">Student</option>
                    <option value="parent">Parent / Guardian</option>
                </select>
            </div>

            <button type="submit">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div class="forgot-password">
            <a href="forgot_password.php"><i class="fas fa-key"></i> Forgot Password?</a>
        </div>
        
        <div class="or">or</div>
        
        <div class="icon-button">
            <span><i class="fab fa-google"></i></span>
            <span><i class="fab fa-facebook-f"></i></span>
            <span><i class="fab fa-twitter"></i></span>
        </div>
    </div>

    <script>
        function togglePassword() {
            var passwordField = document.getElementById("password");
            var toggleIcon = document.querySelector(".toggle-password i");
            
            if (passwordField.type === "password") {
                passwordField.type = "text";
                toggleIcon.classList.remove("fa-eye");
                toggleIcon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                toggleIcon.classList.remove("fa-eye-slash");
                toggleIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
