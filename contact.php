<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
require_once 'includes/send_mail.php';

secure_session_start();

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = htmlspecialchars(trim($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $message = htmlspecialchars(trim($_POST['message'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (empty($full_name) || empty($email) || empty($message)) {
        $errorMsg = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Please enter a valid email address.";
    } elseif (strlen($message) < 10) {
        $errorMsg = "Message must be at least 10 characters long.";
    } else {
        try {
            // Save to database
            $stmt = $pdo->prepare("INSERT INTO contact_messages (full_name, email, message, is_read, date_sent) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$full_name, $email, $message]);
            
            $messageId = $pdo->lastInsertId();
            
            // Send email notification (won't break the page if it fails)
            $adminSubject = "New Contact Message from " . APP_NAME;
            $adminBody = "
                <html>
                <body>
                    <h2>New Contact Form Submission</h2>
                    <p><strong>Name:</strong> {$full_name}</p>
                    <p><strong>Email:</strong> {$email}</p>
                    <p><strong>Message ID:</strong> #{$messageId}</p>
                    <p><strong>Message:</strong><br>{$message}</p>
                    <p><strong>Submitted:</strong> " . date('Y-m-d H:i:s') . "</p>
                    <hr>
                    <p>View in admin panel: " . APP_URL . "/admin/view_messages.php</p>
                </body>
                </html>
            ";
            
            // Try to send email - don't let it break the page
            try {
                sendEmail(MAIL_FROM, $adminSubject, $adminBody);
            } catch (Exception $e) {
                error_log("Email sending failed: " . $e->getMessage());
            }
            
            $successMsg = "Thank you for your message! We've received it and will get back to you soon.";
            
        } catch (PDOException $e) {
            error_log("Contact form error: " . $e->getMessage());
            $errorMsg = "An error occurred. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Maluti Primary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="menu_bar">
        <h1 class="logo">Maluti<span> Primary School</span></h1>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="services.php">Services</a></li>
            <li class="active"><a href="contact.php">Contact Us</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <section class="contact">
        <div class="content">
            <h2>Contact Us</h2>
            <p>We value your questions, feedback, and suggestions. Our team is always here to help — reach out anytime!</p>
            
            <?php if ($successMsg): ?>
                <div class="alert alert-success" style="margin-top: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $successMsg; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($errorMsg): ?>
                <div class="alert alert-danger" style="margin-top: 20px;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $errorMsg; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="contact-layout">
            <div class="contactInfo">
                <div class="contact-box">
                    <div class="icon-wrap">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="text">
                        <h3>Our Address</h3>
                        <p>Main Street, Teyateyaneng,<br>Lesotho</p>
                    </div>
                </div>

                <div class="contact-box">
                    <div class="icon-wrap">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="text">
                        <h3>Phone Numbers</h3>
                        <p>+266 5000 1234 (Office)</p>
                        <p>+266 5000 5678 (Principal)</p>
                    </div>
                </div>

                <div class="contact-box">
                    <div class="icon-wrap">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="text">
                        <h3>Email Addresses</h3>
                        <p>info@malutiprimary.edu.ls</p>
                        <p>principal@malutiprimary.edu.ls</p>
                    </div>
                </div>

                <div class="contact-box">
                    <div class="icon-wrap">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="text">
                        <h3>Office Hours</h3>
                        <p>Monday - Friday: 8:00 AM - 4:00 PM</p>
                        <p>Saturday: 9:00 AM - 12:00 PM</p>
                        <p>Sunday: Closed</p>
                    </div>
                </div>

                <h3 style="color: #fff; margin-top: 28px; margin-bottom: 10px;">Connect With Us</h3>
                <ul class="sci">
                    <li><a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a></li>
                    <li><a href="#" target="_blank"><i class="fab fa-twitter"></i></a></li>
                    <li><a href="#" target="_blank"><i class="fab fa-instagram"></i></a></li>
                    <li><a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a></li>
                </ul>
            </div>

            <div class="contactForm">
                <h2>Send Us a Message</h2>
                <form method="POST" action="contact.php">
                    <?= csrf_field() ?>
                    <div class="inputBox">
                        <input type="text" name="full_name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        <span>Full Name</span>
                    </div>
                    <div class="inputBox">
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <span>Email Address</span>
                    </div>
                    <div class="inputBox">
                        <textarea name="message" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        <span>Your Message</span>
                    </div>
                    <div class="inputBox">
                        <input type="submit" value="Send Message">
                    </div>
                    <p style="color: #aaa; font-size: 12px; margin-top: 10px; text-align: center;">
                        <i class="fas fa-lock"></i> Your information is safe with us
                    </p>
                </form>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Main Street, Teyateyaneng, Lesotho</p>
                    <p><i class="fas fa-phone"></i> +266 5000 1234</p>
                    <p><i class="fas fa-envelope"></i> info@malutiprimary.edu.ls</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <p><a href="index.php">Home</a></p>
                    <p><a href="about.php">About Us</a></p>
                    <p><a href="services.php">Services</a></p>
                    <p><a href="contact.php">Contact Us</a></p>
                </div>
                <div class="footer-section">
                    <h3>Follow Us</h3>
                    <p><a href="#"><i class="fab fa-facebook"></i> Facebook</a></p>
                    <p><a href="#"><i class="fab fa-twitter"></i> Twitter</a></p>
                    <p><a href="#"><i class="fab fa-instagram"></i> Instagram</a></p>
                    <p><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></p>
                </div>
                <div class="footer-section">
                    <h3>School Hours</h3>
                    <p>Monday - Friday: 7:30 AM - 3:30 PM</p>
                    <p>Saturday: Closed</p>
                    <p>Sunday: Closed</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Maluti Primary School. All rights reserved.</p>
                <p>Designed with <i class="fas fa-heart"></i> for education | Developed by Tahleho Paki</p>
            </div>
        </div>
    </footer>

    <style>
        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
            border: 1px solid #22c55e;
            padding: 12px 16px;
            border-radius: 8px;
        }
        
        .alert-danger {
            background: rgba(244, 63, 94, 0.15);
            color: #f43f5e;
            border: 1px solid #f43f5e;
            padding: 12px 16px;
            border-radius: 8px;
        }
    </style>
</body>
</html>
