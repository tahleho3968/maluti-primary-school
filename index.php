<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Maluti Primary School - Excellence in Education">
    <title>Maluti Primary School - Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="menu_bar">
        <h1 class="logo">Maluti<span> Primary School</span></h1>
        <ul>
            <li class="active"><a href="index.php">Home</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="services.php">Services</a></li>
            <li><a href="contact.php">Contact Us</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="slider">
        <div class="slide active" style="background-image: url('assets/images/1.jpg');">
            <div class="slider_banner_info">
                <h3>Empowering Young Minds for a Brighter Future</h3>
            </div>
        </div>
        <div class="slide" style="background-image: url('assets/images/2.jpg');">
            <div class="slider_banner_info">
                <h3>Fostering Excellence in Education and Character</h3>
            </div>
        </div>
        <div class="slide" style="background-image: url('assets/images/3.jpg');">
            <div class="slider_banner_info">
                <h3>Nurturing Leaders of Tomorrow with Integrity</h3>
            </div>
        </div>
    </div>

    <div class="features-section">
        <div class="container">
            <h2 class="section-title">Why Choose Us?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Quality Education</h3>
                    <p>Experienced teachers and modern curriculum designed for excellence</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-laptop-code"></i>
                    <h3>Digital Learning</h3>
                    <p>State-of-the-art computer lab and online resources for modern education</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-futbol"></i>
                    <h3>Sports & Arts</h3>
                    <p>Extracurricular activities for holistic development of every child</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Safe Environment</h3>
                    <p>Secure campus with CCTV monitoring and trained security personnel</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <h3>Dedicated Teachers</h3>
                    <p>Qualified and passionate educators committed to student success</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-users"></i>
                    <h3>Parent Involvement</h3>
                    <p>Strong parent-teacher partnership for better student outcomes</p>
                </div>
            </div>
        </div>
    </div>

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

    <script>
        const slides = document.querySelectorAll('.slide');
        let currentSlide = 0;
        const intervalTime = 5000;

        function showNextSlide() {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }

        // Auto slide
        let slideInterval = setInterval(showNextSlide, intervalTime);

        // Pause on hover
        const slider = document.querySelector('.slider');
        slider.addEventListener('mouseenter', () => clearInterval(slideInterval));
        slider.addEventListener('mouseleave', () => {
            slideInterval = setInterval(showNextSlide, intervalTime);
        });
    </script>
</body>
</html>
