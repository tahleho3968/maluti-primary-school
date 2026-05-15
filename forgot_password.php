<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/send_mail.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id, username, role FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $updateStmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE user_id = ?");
            $updateStmt->execute([$token, $expires, $user['user_id']]);
            
            // Send reset email
            $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
            $subject = "Password Reset - " . APP_NAME;
            $body = "
                <h2>Password Reset Request</h2>
                <p>Hello {$user['username']},</p>
                <p>Click the link below to reset your password. This link expires in 1 hour.</p>
                <p><a href='{$resetLink}' style='background:#01dbc2; color:#2c3e50; padding:10px 20px; text-decoration:none; border-radius:5px;'>Reset Password</a></p>
                <p>If you didn't request this, please ignore this email.</p>
                <hr>
                <p style='font-size:12px; color:#888;'>Maluti Primary School - School Management System</p>
            ";
            
            if (sendEmail($email, $subject, $body)) {
                $message = "Password reset link has been sent to your email address.";
                logActivity(null, 'password_reset_request', "Reset requested for email: $email");
            } else {
                $error = "Failed to send reset email. Please try again later.";
            }
        } else {
            // Don't reveal if email exists for security reasons
            $message = "If an account exists with this email, you will receive a reset link.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Maluti Primary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <a href="login.php" class="home-button"><i class="fas fa-arrow-left"></i> Back to Login</a>

    <video autoplay loop muted playsinline>
        <source src="assets/videos/paki.mp4" type="video/mp4">
    </video>

    <div class="content">
        <div class="text">🔑 Forgot Password</div>
        <div class="subtitle">Enter your email to reset your password</div>

        <?php if ($message): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="forgot_password.php">
            <div class="field">
                <span class="fas fa-envelope"></span>
                <input type="email" name="email" placeholder="Enter your email address" required autofocus>
            </div>

            <button type="submit">
                <i class="fas fa-paper-plane"></i> Send Reset Link
            </button>
        </form>

        <div class="back-to-login">
            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Back to Login</a>
        </div>
    </div>
</body>
</html>
