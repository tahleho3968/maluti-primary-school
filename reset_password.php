<?php
session_start();
require_once 'includes/db_connect.php';

$message = '';
$error = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: login.php');
    exit();
}

// Verify token
$stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE reset_token = ? AND reset_expires > NOW() AND is_active = 1");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    $error = "Invalid or expired reset link. Please request a new password reset.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $updateStmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?");
        $updateStmt->execute([$hashed_password, $user['user_id']]);
        
        logActivity($user['user_id'], 'password_reset', "Password reset successfully");
        $message = "Password reset successfully! You can now login with your new password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Maluti Primary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <video autoplay loop muted playsinline>
        <source src="assets/videos/paki.mp4" type="video/mp4">
    </video>

    <div class="content">
        <div class="text">🔐 Reset Password</div>
        <div class="subtitle">Create a new password for <?php echo htmlspecialchars($user['username'] ?? ''); ?></div>

        <?php if ($message): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
            <div style="margin-top: 20px; text-align: center;">
                <a href="login.php" class="home-button" style="position: relative; display: inline-block; top: 0; right: 0;">Go to Login</a>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!$error && !$message && $user): ?>
            <form method="POST" action="reset_password.php?token=<?php echo urlencode($token); ?>">
                <div class="field">
                    <span class="fas fa-lock"></span>
                    <input type="password" name="password" id="password" placeholder="New Password (min. 8 characters)" required>
                    <span class="toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>

                <div class="field">
                    <span class="fas fa-lock"></span>
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm New Password" required>
                    <span class="toggle-password" onclick="toggleConfirmPassword()">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>

                <button type="submit">
                    <i class="fas fa-save"></i> Reset Password
                </button>
            </form>
            
            <div class="back-to-login">
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Back to Login</a>
            </div>
        <?php endif; ?>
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
        
        function toggleConfirmPassword() {
            var confirmField = document.getElementById("confirm_password");
            var toggleIcon = document.querySelectorAll(".toggle-password")[1].querySelector("i");
            
            if (confirmField.type === "password") {
                confirmField.type = "text";
                toggleIcon.classList.remove("fa-eye");
                toggleIcon.classList.add("fa-eye-slash");
            } else {
                confirmField.type = "password";
                toggleIcon.classList.remove("fa-eye-slash");
                toggleIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
