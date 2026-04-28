<?php
session_start();

if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true) {
    header("Location: forgot_password.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - QueueSmart Clinic</title>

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

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      transition: background 0.25s ease, color 0.25s ease;
    }

    a {
      text-decoration: none;
      color: inherit;
    }

    .page-shell {
      width: 100%;
      max-width: 1260px;
      border-radius: 28px;
      padding: 24px;
      transition: 0.25s ease;
    }

    .auth-layout {
      display: grid;
      grid-template-columns: 1.05fr 0.95fr;
      min-height: 720px;
      border-radius: 28px;
      overflow: hidden;
      transition: 0.25s ease;
    }

    .showcase-panel {
      padding: 42px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
    }

    .showcase-panel::before,
    .showcase-panel::after {
      content: "";
      position: absolute;
      border-radius: 50%;
      pointer-events: none;
    }

    .showcase-panel::before {
      width: 240px;
      height: 240px;
      top: -70px;
      right: -60px;
    }

    .showcase-panel::after {
      width: 180px;
      height: 180px;
      left: -50px;
      bottom: -50px;
    }

    .showcase-content,
    .showcase-footer {
      position: relative;
      z-index: 2;
    }

    .top-tools {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 18px;
    }

    .brand-title {
      font-size: 28px;
      font-weight: 800;
      line-height: 1.1;
      margin-bottom: 6px;
    }

    .brand-subtitle {
      font-size: 14px;
      font-weight: 500;
    }

    .theme-toggle {
      width: 46px;
      height: 46px;
      border-radius: 50%;
      border: 1px solid transparent;
      font-size: 18px;
      cursor: pointer;
      transition: 0.2s ease;
      flex-shrink: 0;
    }

    .portal-badge {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      border-radius: 999px;
      padding: 10px 16px;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 28px;
      transition: 0.25s ease;
    }

    .showcase-title {
      font-size: 52px;
      line-height: 1.02;
      font-weight: 800;
      max-width: 560px;
      margin-bottom: 20px;
      letter-spacing: -1.5px;
    }

    .showcase-desc {
      font-size: 16px;
      line-height: 1.8;
      max-width: 520px;
      margin-bottom: 28px;
    }

    .feature-list {
      display: grid;
      gap: 14px;
      max-width: 520px;
    }

    .feature-card {
      border-radius: 18px;
      padding: 18px 18px;
      display: flex;
      gap: 12px;
      align-items: flex-start;
      transition: 0.25s ease;
    }

    .feature-card i {
      font-size: 18px;
      margin-top: 2px;
    }

    .feature-card div {
      font-size: 14px;
      line-height: 1.6;
      font-weight: 500;
    }

    .showcase-footer {
      margin-top: 28px;
      font-size: 13px;
      font-weight: 600;
    }

    .form-panel {
      padding: 48px 46px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: 0.25s ease;
    }

    .form-wrap {
      width: 100%;
      max-width: 390px;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 16px;
    }

    .eyebrow {
      font-size: 12px;
      letter-spacing: 2px;
      text-transform: uppercase;
      font-weight: 800;
      margin-bottom: 14px;
    }

    .form-title {
      font-size: 34px;
      line-height: 1.1;
      font-weight: 800;
      margin-bottom: 10px;
      letter-spacing: -0.8px;
    }

    .form-subtitle {
      font-size: 14px;
      line-height: 1.8;
      margin-bottom: 24px;
    }

    .alert {
      padding: 12px 14px;
      border-radius: 14px;
      font-size: 12px;
      margin-bottom: 14px;
      line-height: 1.6;
      border: 1px solid transparent;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 8px;
    }

    .input-wrap {
      position: relative;
    }

    .input-wrap .left-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      font-size: 15px;
    }

    .input-wrap input {
      width: 100%;
      height: 50px;
      border-radius: 16px;
      padding: 0 46px 0 42px;
      font-size: 14px;
      outline: none;
      transition: 0.2s ease;
      border: 1px solid transparent;
    }

    .toggle-password {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      cursor: pointer;
      font-size: 16px;
    }

    .submit-btn {
      width: 100%;
      height: 50px;
      border-radius: 16px;
      border: 1px solid transparent;
      font-size: 14px;
      font-weight: 800;
      cursor: pointer;
      transition: 0.2s ease;
    }

    .helper-text {
      margin-top: 12px;
      font-size: 12px;
      line-height: 1.7;
    }

    .signin-text {
      margin-top: 16px;
      text-align: center;
      font-size: 13px;
    }

    .signin-text a {
      font-weight: 800;
    }

    /* LIGHT MODE */
    body.light-mode {
      background: #f4f7fb;
      color: #1f2933;
    }

    body.light-mode .page-shell {
      background: #eaf0f5;
      border: 1px solid #d7e0e8;
    }

    body.light-mode .auth-layout {
      background: #ffffff;
      box-shadow: 0 12px 40px rgba(31, 41, 51, 0.06);
    }

    body.light-mode .showcase-panel {
      background: #1f2933;
      color: #ffffff;
    }

    body.light-mode .showcase-panel::before,
    body.light-mode .showcase-panel::after {
      background: rgba(255,255,255,0.05);
    }

    body.light-mode .brand-subtitle,
    body.light-mode .showcase-desc,
    body.light-mode .showcase-footer {
      color: #cbd5e1;
    }

    body.light-mode .theme-toggle {
      background: #ffffff;
      border-color: #d1d5db;
      color: #1f2933;
    }

    body.light-mode .portal-badge {
      background: rgba(255,255,255,0.10);
      border: 1px solid rgba(255,255,255,0.14);
      color: #f8fafc;
    }

    body.light-mode .feature-card {
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(255,255,255,0.12);
      color: #f8fafc;
    }

    body.light-mode .form-panel {
      background: #fcfcfd;
    }

    body.light-mode .back-link {
      color: #6b7280;
    }

    body.light-mode .eyebrow,
    body.light-mode .signin-text a {
      color: #b85c38;
    }

    body.light-mode .form-title {
      color: #1f2933;
    }

    body.light-mode .form-subtitle,
    body.light-mode .helper-text,
    body.light-mode .signin-text {
      color: #6b7280;
    }

    body.light-mode .form-group label {
      color: #28323b;
    }

    body.light-mode .input-wrap .left-icon,
    body.light-mode .toggle-password {
      color: #7c8794;
    }

    body.light-mode .input-wrap input {
      background: #ffffff;
      border-color: #d7e0e8;
      color: #1f2933;
    }

    body.light-mode .input-wrap input:focus {
      border-color: #2c8db0;
      box-shadow: 0 0 0 4px rgba(44, 141, 176, 0.10);
    }

    body.light-mode .submit-btn {
      background: #2c8db0;
      border-color: #2c8db0;
      color: #ffffff;
    }

    body.light-mode .submit-btn:hover {
      background: #256f8b;
      border-color: #256f8b;
    }

    body.light-mode .alert-error {
      background: #fff1f1;
      color: #a14b4b;
      border-color: #f1caca;
    }

    /* DARK MODE */
    body.dark-mode {
      background: #12171d;
      color: #ecf1f5;
    }

    body.dark-mode .page-shell {
      background: #171d24;
      border: 1px solid #2d3742;
    }

    body.dark-mode .auth-layout {
      background: #1a222b;
      box-shadow: none;
    }

    body.dark-mode .showcase-panel {
      background: #0f1419;
      color: #ffffff;
    }

    body.dark-mode .showcase-panel::before,
    body.dark-mode .showcase-panel::after {
      background: rgba(255,255,255,0.04);
    }

    body.dark-mode .brand-subtitle,
    body.dark-mode .showcase-desc,
    body.dark-mode .showcase-footer {
      color: #a8b3bf;
    }

    body.dark-mode .theme-toggle {
      background: #1e2630;
      border-color: #3a4654;
      color: #ffffff;
    }

    body.dark-mode .portal-badge {
      background: #1b2430;
      border: 1px solid #303b48;
      color: #d97757;
    }

    body.dark-mode .feature-card {
      background: #1b2430;
      border: 1px solid #344150;
      color: #d5dee7;
    }

    body.dark-mode .form-panel {
      background: #141b22;
    }

    body.dark-mode .back-link {
      color: #a8b3bf;
    }

    body.dark-mode .eyebrow,
    body.dark-mode .signin-text a {
      color: #d97757;
    }

    body.dark-mode .form-title {
      color: #ffffff;
    }

    body.dark-mode .form-subtitle,
    body.dark-mode .helper-text,
    body.dark-mode .signin-text {
      color: #a8b3bf;
    }

    body.dark-mode .form-group label {
      color: #e2e8f0;
    }

    body.dark-mode .input-wrap .left-icon,
    body.dark-mode .toggle-password {
      color: #94a3b8;
    }

    body.dark-mode .input-wrap input {
      background: #1a222b;
      border-color: #2d3742;
      color: #f8fafc;
    }

    body.dark-mode .input-wrap input:focus {
      border-color: #d97757;
      box-shadow: 0 0 0 4px rgba(217, 119, 87, 0.12);
    }

    body.dark-mode .submit-btn {
      background: #b85c38;
      border-color: #b85c38;
      color: #ffffff;
    }

    body.dark-mode .submit-btn:hover {
      background: #9f4e2f;
      border-color: #9f4e2f;
    }

    body.dark-mode .alert-error {
      background: #2c1919;
      color: #f1aaaa;
      border-color: #5b2c2c;
    }

    @media (max-width: 980px) {
      .auth-layout {
        grid-template-columns: 1fr;
      }

      .showcase-title,
      .showcase-desc,
      .feature-list {
        max-width: 100%;
      }
    }

    @media (max-width: 560px) {
      body {
        padding: 14px;
      }

      .page-shell {
        padding: 14px;
      }

      .showcase-panel,
      .form-panel {
        padding: 24px 18px;
      }

      .showcase-title {
        font-size: 36px;
      }

      .form-title {
        font-size: 28px;
      }
    }
  </style>
</head>
<body class="light-mode">

  <div class="page-shell">
    <div class="auth-layout">

      <div class="showcase-panel">
        <div class="showcase-content">
          <div class="top-tools">
            <div>
              <div class="brand-title">QueueSmart Clinic</div>
              <div class="brand-subtitle">Smart Queue Management System</div>
            </div>

            <button class="theme-toggle" id="themeToggle" type="button" aria-label="Toggle theme">
              <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
            </button>
          </div>

          <div class="portal-badge">
            <i class="bi bi-lock-fill"></i>
            <span>Create New Password</span>
          </div>

          <div class="showcase-title">
            Set a strong new password for your patient account.
          </div>

          <div class="showcase-desc">
            Choose a password that is secure, easy for you to remember, and different from your previous password.
          </div>

          <div class="feature-list">
            <div class="feature-card">
              <i class="bi bi-shield-lock-fill"></i>
              <div>Use a strong password to help protect your account and clinic information.</div>
            </div>

            <div class="feature-card">
              <i class="bi bi-key-fill"></i>
              <div>Your new password will replace the old one immediately after successful update.</div>
            </div>

            <div class="feature-card">
              <i class="bi bi-check2-circle"></i>
              <div>After resetting, you can sign in normally using your updated credentials.</div>
            </div>
          </div>
        </div>

        <div class="showcase-footer">
          A secure password helps protect your account access and personal details.
        </div>
      </div>

      <div class="form-panel">
        <div class="form-wrap">
          <a href="verify_otp.php" class="back-link">
            <i class="bi bi-arrow-left"></i>
            Back
          </a>

          <div class="eyebrow">Reset Password</div>
          <div class="form-title">Create a new password</div>
          <div class="form-subtitle">
            Enter your new password below to complete the recovery process.
          </div>

          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
              Passwords do not match or input is invalid.
            </div>
          <?php endif; ?>

          <form action="reset_password_process.php" method="POST">
            <div class="form-group">
              <label for="new_password">New Password</label>
              <div class="input-wrap">
                <i class="bi bi-lock-fill left-icon"></i>
                <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                <button type="button" class="toggle-password" onclick="togglePassword('new_password', this)">
                  <i class="bi bi-eye-fill"></i>
                </button>
              </div>
            </div>

            <div class="form-group">
              <label for="confirm_password">Confirm Password</label>
              <div class="input-wrap">
                <i class="bi bi-lock-fill left-icon"></i>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', this)">
                  <i class="bi bi-eye-fill"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="submit-btn">Update Password</button>

            <div class="helper-text">
              After successful reset, you will be redirected to the login page and can sign in with your new password.
            </div>

            <div class="signin-text">
              Want to return? <a href="login.php">Go to login</a>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>

  <script>
    function togglePassword(fieldId, button) {
      const input = document.getElementById(fieldId);
      const icon = button.querySelector('i');

      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye-fill');
        icon.classList.add('bi-eye-slash-fill');
      } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash-fill');
        icon.classList.add('bi-eye-fill');
      }
    }

    const body = document.body;
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');

    function setTheme(theme) {
      body.classList.remove('light-mode', 'dark-mode');
      body.classList.add(theme);

      if (theme === 'dark-mode') {
        themeIcon.className = 'bi bi-sun-fill';
      } else {
        themeIcon.className = 'bi bi-moon-stars-fill';
      }

      localStorage.setItem('theme', theme);
    }

    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark-mode' || savedTheme === 'light-mode') {
      setTheme(savedTheme);
    } else {
      setTheme('light-mode');
    }

    themeToggle.addEventListener('click', function () {
      if (body.classList.contains('light-mode')) {
        setTheme('dark-mode');
      } else {
        setTheme('light-mode');
      }
    });
  </script>

</body>
</html>
