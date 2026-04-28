<?php
session_start();
$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($baseUrl === '/' || $baseUrl === '\\') {
  $baseUrl = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>QueueSmart Clinic | Smart Queue Management System</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }

    html {
      scroll-behavior: smooth;
    }

    body {
      line-height: 1.6;
      background: #f8fbff;
      color: #1e293b;
    }

    a {
      text-decoration: none;
      color: inherit;
    }

    .container {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 24px;
    }

    .section {
      padding: 90px 0;
    }

    .section-sm {
      padding: 70px 0;
    }

    .section-title {
      text-align: center;
      margin-bottom: 50px;
    }

    .section-title span {
      display: inline-block;
      font-size: 13px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 1.2px;
      margin-bottom: 10px;
      color: #2563eb;
    }

    .section-title h2 {
      font-size: 38px;
      line-height: 1.15;
      margin-bottom: 12px;
      font-weight: 800;
      color: #0f172a;
    }

    .section-title p {
      max-width: 720px;
      margin: 0 auto;
      font-size: 15px;
      color: #64748b;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 999px;
      font-size: 14px;
      font-weight: 700;
      transition: 0.2s ease;
      cursor: pointer;
      border: 1px solid transparent;
      position: relative;
      z-index: 10001;
      pointer-events: auto;
      white-space: nowrap;
    }

    .btn i {
      pointer-events: none;
    }

    .btn-login {
      background: transparent;
      border: 1px solid rgba(255,255,255,0.35);
      color: #ffffff;
    }

    .btn-login:hover {
      background: rgba(255,255,255,0.08);
    }

    .btn-primary,
    .btn-patient {
      background: linear-gradient(135deg, #2563eb, #0ea5e9);
      color: #ffffff;
      border: none;
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.20);
    }

    .btn-primary:hover,
    .btn-patient:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 24px rgba(37, 99, 235, 0.28);
    }

    .btn-secondary,
    .btn-staff {
      background: #ffffff;
      color: #2563eb;
      border-color: #bfdbfe;
    }

    .btn-secondary:hover,
    .btn-staff:hover {
      background: #eff6ff;
    }

    .navbar {
      position: sticky;
      top: 0;
      z-index: 9999;
      background: rgba(15, 23, 42, 0.96);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }

    .nav-wrapper {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 0;
      gap: 20px;
      position: relative;
      z-index: 10000;
    }

    .brand {
      position: relative;
      z-index: 10000;
    }

    .brand h1 {
      font-size: 22px;
      font-weight: 800;
      line-height: 1.1;
      color: #ffffff;
    }

    .brand p {
      font-size: 13px;
      margin-top: 2px;
      color: #bfdbfe;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 28px;
      position: relative;
      z-index: 10000;
    }

    .nav-links a {
      font-size: 15px;
      font-weight: 500;
      color: #ffffff;
      transition: 0.2s ease;
      position: relative;
      z-index: 10001;
    }

    .nav-links a:hover {
      color: #7dd3fc;
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      position: relative;
      z-index: 10000;
      pointer-events: auto;
    }

    .nav-actions a {
      position: relative;
      z-index: 10001;
      pointer-events: auto;
    }

    .hero {
      padding: 110px 0 80px;
      background:
        radial-gradient(circle at top left, rgba(14,165,233,0.10), transparent 30%),
        radial-gradient(circle at top right, rgba(37,99,235,0.12), transparent 28%),
        linear-gradient(to bottom, #f8fbff, #eef6ff);
      position: relative;
      z-index: 1;
      overflow: hidden;
    }

    .hero::before,
    .hero::after {
      pointer-events: none;
    }

    .hero-simple {
      max-width: 980px;
      margin: 0 auto;
      text-align: center;
      position: relative;
      z-index: 1;
    }

    .hero-badge {
      display: inline-block;
      padding: 10px 16px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      letter-spacing: 1px;
      text-transform: uppercase;
      margin-bottom: 22px;
      background: #ffffff;
      border: 1px solid #dbeafe;
      color: #2563eb;
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
    }

    .hero h2 {
      font-size: 60px;
      line-height: 1.02;
      font-weight: 800;
      max-width: 850px;
      margin: 0 auto 18px;
      color: #0f172a;
    }

    .hero h2 .accent {
      color: #2563eb;
    }

    .hero p {
      font-size: 18px;
      max-width: 780px;
      margin: 0 auto 40px;
      color: #64748b;
    }

    .hero-stats {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 18px;
      max-width: 980px;
      margin: 0 auto;
      position: relative;
      z-index: 1;
    }

    .stat-card {
      background: rgba(255,255,255,0.85);
      border: 1px solid #dbeafe;
      border-radius: 22px;
      padding: 28px 22px;
      box-shadow: 0 18px 40px rgba(37, 99, 235, 0.08);
      backdrop-filter: blur(8px);
      transition: 0.25s ease;
      position: relative;
      z-index: 1;
    }

    .stat-card:hover {
      transform: translateY(-6px);
    }

    .stat-card h3 {
      font-size: 30px;
      font-weight: 800;
      margin-bottom: 8px;
      color: #0f172a;
    }

    .stat-card p {
      font-size: 14px;
      color: #64748b;
    }

    .about,
    .contact,
    .steps {
      background: #f8fbff;
    }

    .services,
    .info-strip,
    .footer {
      background: #0f172a;
    }

    .about-grid,
    .contact-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
    }

    .about-card,
    .contact-card {
      border-radius: 24px;
      padding: 30px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      box-shadow: 0 18px 35px rgba(15, 23, 42, 0.06);
      transition: 0.25s ease;
    }

    .about-card:hover,
    .contact-card:hover,
    .step-card:hover {
      transform: translateY(-4px);
    }

    .about-card h3,
    .contact-card h3 {
      font-size: 24px;
      margin-bottom: 14px;
      font-weight: 700;
      color: #0f172a;
    }

    .about-card p,
    .contact-card p,
    .about-card ul {
      font-size: 15px;
      color: #64748b;
    }

    .about-card ul {
      padding-left: 18px;
    }

    .about-card li {
      margin-bottom: 8px;
    }

    .service-grid,
    .steps-grid,
    .info-grid {
      display: grid;
    }

    .service-grid {
      grid-template-columns: repeat(4, 1fr);
      gap: 22px;
    }

    .steps-grid {
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
    }

    .info-grid {
      grid-template-columns: repeat(4, 1fr);
      gap: 18px;
      align-items: center;
    }

    .service-card,
    .step-card,
    .info-box {
      border-radius: 22px;
      transition: 0.25s ease;
    }

    .service-card {
      padding: 28px 22px;
      background: linear-gradient(180deg, #172554, #0f172a);
      border: 1px solid #1d4ed8;
    }

    .service-card:hover {
      transform: translateY(-6px);
      border-color: #60a5fa;
    }

    .step-card {
      padding: 26px 22px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      box-shadow: 0 14px 30px rgba(15, 23, 42, 0.05);
    }

    .info-box {
      padding: 22px;
      height: 100%;
      background: linear-gradient(180deg, #172554, #0f172a);
      border: 1px solid #1d4ed8;
    }

    .icon-box {
      width: 58px;
      height: 58px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 23px;
      margin-bottom: 18px;
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(147,197,253,0.25);
      color: #93c5fd;
    }

    .service-card h3,
    .info-box h3 {
      color: #ffffff;
      font-size: 20px;
      margin-bottom: 10px;
      font-weight: 700;
    }

    .service-card p,
    .info-box p {
      color: #cbd5e1;
      font-size: 14px;
    }

    .step-number {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      font-weight: 800;
      margin-bottom: 16px;
      background: linear-gradient(135deg, #2563eb, #0ea5e9);
      color: #ffffff;
      box-shadow: 0 8px 18px rgba(37, 99, 235, 0.18);
    }

    .step-card h3 {
      font-size: 19px;
      margin-bottom: 10px;
      font-weight: 700;
      color: #0f172a;
    }

    .step-card p {
      font-size: 14px;
      color: #64748b;
    }

    .info-box.cta-box {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .contact-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .contact-item {
      display: flex;
      gap: 14px;
      align-items: flex-start;
    }

    .contact-item i {
      font-size: 18px;
      margin-top: 2px;
      color: #2563eb;
    }

    .contact-item div {
      font-size: 15px;
      color: #64748b;
    }

    .contact-item strong {
      display: block;
      margin-bottom: 2px;
      color: #0f172a;
    }

    .services .section-title h2 {
      color: #ffffff;
    }

    .services .section-title p {
      color: #cbd5e1;
    }

    .footer {
      padding: 26px 0;
    }

    .footer-wrap {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
    }

    .footer p,
    .footer a {
      font-size: 14px;
      color: #ffffff;
      transition: 0.2s ease;
    }

    .footer a:hover {
      color: #7dd3fc;
    }

    .footer-links {
      display: flex;
      gap: 18px;
      flex-wrap: wrap;
    }

    @media (max-width: 1100px) {
      .about-grid,
      .contact-grid {
        grid-template-columns: 1fr;
      }

      .service-grid,
      .steps-grid,
      .info-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .hero h2 {
        font-size: 46px;
      }
    }

    @media (max-width: 768px) {
      .nav-wrapper {
        flex-direction: column;
        align-items: flex-start;
      }

      .nav-links,
      .nav-actions {
        width: 100%;
        flex-wrap: wrap;
      }

      .hero {
        padding-top: 70px;
      }

      .hero h2 {
        font-size: 36px;
      }

      .hero p {
        font-size: 16px;
      }

      .hero-stats,
      .service-grid,
      .steps-grid,
      .info-grid {
        grid-template-columns: 1fr;
      }

      .section {
        padding: 70px 0;
      }

      .section-title h2 {
        font-size: 30px;
      }
    }
  </style>
</head>
<body>

  <header class="navbar">
    <div class="container nav-wrapper">
      <div class="brand">
        <h1>QueueSmart Clinic</h1>
        <p>Smart Queue Management System</p>
      </div>

      <nav class="nav-links">
        <a href="#home">Home</a>
        <a href="#about">About</a>
        <a href="#services">Services</a>
        <a href="#steps">How It Works</a>
        <a href="#contact">Contact</a>
      </nav>

      <div class="nav-actions">
       <a href="/auth/login.php" class="btn btn-primary">
          <i class="bi bi-box-arrow-in-right"></i> Login
        </a>
      </div>
    </div>
  </header>

  <section class="hero" id="home">
    <div class="container">
      <div class="hero-simple">
        <span class="hero-badge">Welcome to QueueSmart Clinic</span>
        <h2>Smarter and Faster <span class="accent">Clinic Queue Experience</span></h2>
        <p>
          QueueSmart Clinic is a digital queue and appointment management system that helps patients register, log in, book appointments, and track their clinic visits more efficiently while giving staff better control over daily operations.
        </p>

        <div class="hero-stats">
          <div class="stat-card">
            <h3>24/7</h3>
            <p>Accessible patient portal for registration and appointment booking.</p>
          </div>
          <div class="stat-card">
            <h3>Fast</h3>
            <p>Reduces waiting time through organized scheduling and queue monitoring.</p>
          </div>
          <div class="stat-card">
            <h3>Smart</h3>
            <p>Built to improve both patient convenience and clinic workflow.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section about" id="about">
    <div class="container">
      <div class="section-title">
        <span>About the System</span>
        <h2>Why QueueSmart Clinic?</h2>
        <p>
          QueueSmart Clinic was developed to improve patient flow, reduce crowding, and provide a more organized and modern clinic experience for both patients and healthcare staff.
        </p>
      </div>

      <div class="about-grid">
        <div class="about-card">
          <h3>Our Mission</h3>
          <p>
            To provide a reliable, easy-to-use queue management platform that helps clinics handle appointments and patient visits in a more efficient and professional way.
          </p>
          <p>
            The system focuses on accessibility, faster service, and better communication between patients and clinic personnel.
          </p>
        </div>

        <div class="about-card">
          <h3>What the System Provides</h3>
          <ul>
            <li>Online patient registration and secure account login</li>
            <li>Appointment request and scheduling support</li>
            <li>Queue status viewing for patients</li>
            <li>More organized clinic-side appointment handling</li>
            <li>Better patient service experience with less waiting time</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <section class="section services" id="services">
    <div class="container">
      <div class="section-title">
        <span>Core Features</span>
        <h2>Services We Offer</h2>
        <p>
          These features are designed to make clinic visits smoother, faster, and more manageable for everyone using the system.
        </p>
      </div>

      <div class="service-grid">
        <div class="service-card">
          <div class="icon-box"><i class="bi bi-person-vcard-fill"></i></div>
          <h3>Patient Registration</h3>
          <p>Create an account to access clinic services, manage bookings, and keep your details in one secure portal.</p>
        </div>

        <div class="service-card">
          <div class="icon-box"><i class="bi bi-calendar2-check-fill"></i></div>
          <h3>Appointment Booking</h3>
          <p>Patients can request and schedule appointments in advance for better planning and convenience.</p>
        </div>

        <div class="service-card">
          <div class="icon-box"><i class="bi bi-people-fill"></i></div>
          <h3>Queue Monitoring</h3>
          <p>View current queue information and stay updated before your clinic consultation or visit.</p>
        </div>

        <div class="service-card">
          <div class="icon-box"><i class="bi bi-clipboard-data-fill"></i></div>
          <h3>Clinic Management</h3>
          <p>Helps staff manage patient flow, appointments, and overall scheduling in a more organized way.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="section steps" id="steps">
    <div class="container">
      <div class="section-title">
        <span>How It Works</span>
        <h2>Simple Steps for Patients</h2>
        <p>
          The platform is easy to use and designed for a smooth patient journey from registration to clinic visit.
        </p>
      </div>

      <div class="steps-grid">
        <div class="step-card">
          <div class="step-number">1</div>
          <h3>Open Patient Portal</h3>
          <p>Access the patient portal to register or log in to your account securely.</p>
        </div>

        <div class="step-card">
          <div class="step-number">2</div>
          <h3>Create or Access Account</h3>
          <p>Register using your details or sign in using your existing patient credentials.</p>
        </div>

        <div class="step-card">
          <div class="step-number">3</div>
          <h3>Book Appointment</h3>
          <p>Select your preferred schedule and submit an appointment request online.</p>
        </div>

        <div class="step-card">
          <div class="step-number">4</div>
          <h3>Track Queue</h3>
          <p>Monitor your queue status and arrive at the clinic with better timing and preparation.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="section contact" id="contact">
    <div class="container">
      <div class="section-title">
        <span>Contact Us</span>
        <h2>Clinic Information</h2>
        <p>
          Reach out for appointment concerns, schedule questions, or system-related assistance.
        </p>
      </div>

      <div class="contact-grid">
        <div class="contact-card">
          <h3>Get in Touch</h3>
          <div class="contact-list">
            <div class="contact-item">
              <i class="bi bi-geo-alt-fill"></i>
              <div>
                <strong>Address</strong>
                QueueSmart Clinic, Poblacion District, Sample City, Philippines
              </div>
            </div>

            <div class="contact-item">
              <i class="bi bi-telephone-fill"></i>
              <div>
                <strong>Phone</strong>
                +63 912 345 6789
              </div>
            </div>

            <div class="contact-item">
              <i class="bi bi-envelope-fill"></i>
              <div>
                <strong>Email</strong>
                support@queuesmartclinic.com
              </div>
            </div>

            <div class="contact-item">
              <i class="bi bi-clock-fill"></i>
              <div>
                <strong>Operating Hours</strong>
                Monday - Friday: 8:00 AM - 5:00 PM<br>
                Saturday: 8:00 AM - 3:00 PM
              </div>
            </div>
          </div>
        </div>

        <div class="contact-card">
          <h3>System Overview</h3>
          <p>
            QueueSmart Clinic is designed for clinics that want a more organized and modern queue management process. It combines registration, appointment scheduling, and queue tracking into one accessible platform that can improve clinic operations and patient satisfaction.
          </p>
          <br>
          <p>
            This design works well for school projects, demonstrations, and clinic systems that need a clean and professional landing page.
          </p>
        </div>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="container footer-wrap">
      <p>&copy; <?php echo date('Y'); ?> QueueSmart Clinic. All rights reserved.</p>

      <div class="footer-links">
        <a href="#home">Home</a>
        <a href="#about">About</a>
        <a href="#services">Services</a>
        <a href="#steps">How It Works</a>
        <a href="#contact">Contact</a>
      </div>
    </div>
  </footer>

</body>
</html>