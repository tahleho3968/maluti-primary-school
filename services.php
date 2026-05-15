<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Services — Maluti Primary School</title>
  <link rel="stylesheet" href="assets/css/styles.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
</head>
<body>
  <nav class="menu_bar">
    <h1 class="logo">Maluti<span> Primary School</span></h1>
    <ul>
      <li><a href="index.php">Home</a></li>
      <li><a href="login.php">Login</a></li>
      <li><a href="about.php">About Us</a></li>
      <li class="active"><a href="services.php">Services</a></li>
      <li><a href="contact.php">Contact Us</a></li>
    </ul>
  </nav>

  <div class="services-section">
    <h2 data-aos="fade-down">Our Services</h2>
    <div class="services-list">

      <div class="service-box" data-aos="fade-up">
        <i class="fas fa-user-shield"></i>
        <h3>Role-Based Portals</h3>
        <p>Secure, personalised portals for Admins, Teachers, Students, and Parents with dedicated access and features.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="80">
        <i class="fas fa-user-graduate"></i>
        <h3>Student Management</h3>
        <p>Monitor attendance, grades, schedules, and behaviour records using a clean and intuitive interface.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="160">
        <i class="fas fa-chalkboard-teacher"></i>
        <h3>Teacher Management</h3>
        <p>Track schedules, subject allocations, classroom performance, and evaluations with ease.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="240">
        <i class="fas fa-comments"></i>
        <h3>Parent Communication</h3>
        <p>Keep parents informed with student updates, notifications, attendance records, and exam results.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="320">
        <i class="fas fa-file-alt"></i>
        <h3>Report Generation</h3>
        <p>Generate academic reports, attendance summaries, and printable report cards at the click of a button.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="400">
        <i class="fas fa-lock"></i>
        <h3>Secure Authentication</h3>
        <p>CSRF-protected login with session hardening ensures only verified users access the system.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="480">
        <i class="fas fa-money-bill-wave"></i>
        <h3>Fees Management</h3>
        <p>Record and track student fee payments, outstanding balances, and generate fee history receipts.</p>
      </div>

      <div class="service-box" data-aos="fade-up" data-aos-delay="560">
        <i class="fas fa-bell"></i>
        <h3>Notification System</h3>
        <p>Send instant email notifications to students, teachers, or all school members from the admin panel.</p>
      </div>

    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
  <script>AOS.init({ duration: 900, once: true });</script>
</body>
</html>
