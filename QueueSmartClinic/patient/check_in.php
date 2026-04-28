<?php
$current_queue = "A-104";
$estimated_wait = "12 mins";
$patients_today = 48;
$clinic_status = "Clinic Open Today • Until 8:00 PM";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Check In | QueueSmart Clinic</title>
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    :root {
      --bg: #eef4fb;
      --card: #ffffff;
      --text: #0f172a;
      --muted: #64748b;
      --line: #dbe6f2;
      --primary: #2563eb;
      --primary-2: #0ea5e9;
      --navy: #172554;
      --navy-2: #1e3a8a;
      --soft: #f8fbff;
      --success: #16a34a;
      --shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
    }

    body {
      min-height: 100vh;
      background: linear-gradient(180deg, #edf4fb 0%, #f8fbff 100%);
      color: var(--text);
    }

    .page {
      width: 92%;
      max-width: 1180px;
      margin: 26px auto 32px;
    }

    .topbar {
      background: rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(8px);
      border: 1px solid #e2e8f0;
      border-radius: 22px;
      padding: 16px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      box-shadow: var(--shadow);
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .brand-icon {
      width: 54px;
      height: 54px;
      border-radius: 16px;
      background: linear-gradient(135deg, var(--primary), var(--primary-2));
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 10px 24px rgba(37, 99, 235, 0.25);
      flex-shrink: 0;
    }

    .brand-icon i {
      width: 24px;
      height: 24px;
    }

    .brand h1 {
      font-size: 31px;
      font-weight: 800;
      line-height: 1.1;
      margin-bottom: 4px;
    }

    .brand p {
      font-size: 14px;
      color: var(--muted);
    }

    .topbar-right {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 14px;
      border-radius: 999px;
      background: #ffffff;
      border: 1px solid #dbe6f2;
      color: #334155;
      font-size: 14px;
      font-weight: 700;
    }

    .status-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: var(--success);
      box-shadow: 0 0 0 5px rgba(22, 163, 74, 0.12);
      flex-shrink: 0;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 11px 16px;
      min-height: 46px;
      border-radius: 12px;
      text-decoration: none;
      border: none;
      cursor: pointer;
      font-size: 14px;
      font-weight: 700;
      transition: all 0.2s ease;
    }

    .btn:hover {
      transform: translateY(-1px);
    }

    .btn-dashboard {
      background: #ffffff;
      color: var(--text);
      border: 1px solid #dbe6f2;
    }

    .main-grid {
      display: grid;
      grid-template-columns: 1.18fr 0.82fr;
      gap: 18px;
      align-items: stretch;
    }

    .hero-card {
      position: relative;
      overflow: hidden;
      background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
      border-radius: 28px;
      padding: 34px;
      color: white;
      box-shadow: 0 22px 48px rgba(37, 99, 235, 0.18);
      min-height: 520px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .hero-card::before {
      content: "";
      position: absolute;
      width: 230px;
      height: 230px;
      top: -42px;
      right: -36px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.08);
    }

    .hero-card::after {
      content: "";
      position: absolute;
      width: 210px;
      height: 210px;
      left: -60px;
      bottom: -80px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.08);
    }

    .hero-content {
      position: relative;
      z-index: 1;
    }

    .hero-badge {
      display: inline-block;
      padding: 8px 13px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.14);
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 18px;
    }

    .hero-card h2 {
      font-size: 58px;
      line-height: 0.98;
      font-weight: 900;
      letter-spacing: -1.6px;
      margin-bottom: 18px;
      max-width: 560px;
    }

    .hero-card p {
      color: rgba(255, 255, 255, 0.82);
      font-size: 15px;
      line-height: 1.8;
      max-width: 560px;
    }

    .hero-stats {
      position: relative;
      z-index: 1;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-top: 26px;
    }

    .hero-stat {
      padding: 18px 16px;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.14);
      backdrop-filter: blur(5px);
    }

    .hero-stat .label {
      font-size: 12px;
      color: rgba(255, 255, 255, 0.76);
      font-weight: 700;
      margin-bottom: 8px;
    }

    .hero-stat .value {
      font-size: 20px;
      font-weight: 900;
      color: white;
    }

    .hero-note {
      position: relative;
      z-index: 1;
      margin-top: 16px;
      padding: 16px 18px;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.14);
      color: rgba(255, 255, 255, 0.86);
      font-size: 14px;
      line-height: 1.7;
    }

    .checkin-card {
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid #dbe6f2;
      border-radius: 28px;
      padding: 20px;
      box-shadow: var(--shadow);
      display: flex;
      align-items: stretch;
    }

    .checkin-inner {
      width: 100%;
      border: 1px solid #e2e8f0;
      border-radius: 24px;
      background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
      padding: 28px 22px 24px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .checkin-icon {
      width: 68px;
      height: 68px;
      border-radius: 20px;
      background: #eff6ff;
      color: #1d4ed8;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 18px;
      border: 1px solid #dbeafe;
    }

    .checkin-icon i {
      width: 30px;
      height: 30px;
    }

    .checkin-title {
      text-align: center;
      font-size: 28px;
      font-weight: 900;
      margin-bottom: 10px;
      color: var(--text);
    }

    .checkin-subtitle {
      text-align: center;
      color: var(--muted);
      font-size: 15px;
      line-height: 1.7;
      max-width: 320px;
      margin: 0 auto 22px;
    }

    .mini-stats {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      margin-bottom: 16px;
    }

    .mini-stat {
      background: #f8fbff;
      border: 1px solid #dbe6f2;
      border-radius: 18px;
      padding: 16px;
      text-align: center;
    }

    .mini-stat .big {
      font-size: 19px;
      font-weight: 900;
      color: var(--text);
      margin-bottom: 4px;
    }

    .mini-stat .small {
      font-size: 13px;
      color: var(--muted);
    }

    .form-group {
      margin-top: 10px;
      margin-bottom: 12px;
    }

    .form-group label {
      display: block;
      margin-bottom: 9px;
      font-size: 14px;
      font-weight: 700;
      color: var(--text);
    }

    .form-group input {
      width: 100%;
      height: 50px;
      border-radius: 14px;
      border: 1px solid #dbe2ea;
      background: #ffffff;
      padding: 0 15px;
      font-size: 15px;
      color: var(--text);
      transition: all 0.2s ease;
    }

    .form-group input:focus {
      outline: none;
      border-color: #2563eb;
      box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.10);
    }

    .submit-btn {
      width: 100%;
      min-height: 52px;
      border: none;
      border-radius: 15px;
      background: linear-gradient(135deg, #1d4ed8, #06b6d4);
      color: #ffffff;
      font-size: 16px;
      font-weight: 800;
      cursor: pointer;
      margin-top: 6px;
      transition: all 0.2s ease;
    }

    .submit-btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 12px 24px rgba(37, 99, 235, 0.20);
    }

    .helper-text {
      text-align: center;
      margin-top: 12px;
      color: #94a3b8;
      font-size: 13px;
      line-height: 1.6;
    }

    .footer {
      text-align: center;
      font-size: 13px;
      color: #64748b;
      padding: 14px 0 2px;
    }

    @media (max-width: 1080px) {
      .main-grid {
        grid-template-columns: 1fr;
      }

      .hero-card {
        min-height: auto;
      }
    }

    @media (max-width: 768px) {
      .brand h1 {
        font-size: 26px;
      }

      .hero-card h2 {
        font-size: 42px;
        letter-spacing: -1px;
      }

      .hero-stats {
        grid-template-columns: 1fr;
      }

      .mini-stats {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 640px) {
      .page {
        width: 94%;
      }

      .topbar,
      .hero-card,
      .checkin-card {
        border-radius: 22px;
      }

      .hero-card {
        padding: 24px;
      }

      .hero-card h2 {
        font-size: 36px;
      }

      .topbar-right {
        width: 100%;
      }

      .status-pill,
      .btn-dashboard {
        width: 100%;
      }
    }
  </style>
</head>
<body>

  <div class="page">
    <header class="topbar">
      <div class="brand">
        <div class="brand-icon">
          <i data-lucide="plus"></i>
        </div>
        <div>
          <h1>QueueSmart</h1>
          <p>Professional Patient Check-In System</p>
        </div>
      </div>

      <div class="topbar-right">
        <a href="dashboard.php" class="btn btn-dashboard">
          <i data-lucide="arrow-left"></i>
          <span>Back to Dashboard</span>
        </a>

        <div class="status-pill">
          <span class="status-dot"></span>
          <span><?php echo htmlspecialchars($clinic_status); ?></span>
        </div>
      </div>
    </header>

    <section class="main-grid">
      <div class="hero-card">
        <div class="hero-content">
          <div class="hero-badge">Patient Arrival Check-In</div>
          <h2>Fast check-in, better queue flow.</h2>
          <p>
            Confirm your arrival, receive your queue number, and help the clinic
            process patients more smoothly with a cleaner and more organized check-in system.
          </p>
        </div>

        <div>
          <div class="hero-stats">
            <div class="hero-stat">
              <div class="label">Now Serving</div>
              <div class="value"><?php echo htmlspecialchars($current_queue); ?></div>
            </div>

            <div class="hero-stat">
              <div class="label">Estimated Wait</div>
              <div class="value"><?php echo htmlspecialchars($estimated_wait); ?></div>
            </div>

            <div class="hero-stat">
              <div class="label">Patients Today</div>
              <div class="value"><?php echo htmlspecialchars((string)$patients_today); ?></div>
            </div>
          </div>

          <div class="hero-note">
            Please prepare your appointment information before checking in.
            For assistance, approach the reception desk.
          </div>
        </div>
      </div>

      <div class="checkin-card">
        <div class="checkin-inner">
          <div class="checkin-icon">
            <i data-lucide="clipboard-plus"></i>
          </div>

          <div class="checkin-title">Check In</div>
          <div class="checkin-subtitle">
            Enter the patient name to receive a queue number and join today's clinic line.
          </div>

          <div class="mini-stats">
            <div class="mini-stat">
              <div class="big"><?php echo htmlspecialchars($current_queue); ?></div>
              <div class="small">Current Queue</div>
            </div>

            <div class="mini-stat">
              <div class="big"><?php echo htmlspecialchars($estimated_wait); ?></div>
              <div class="small">Estimated Wait</div>
            </div>
          </div>

          <form action="process_check_in.php" method="POST">
            <div class="form-group">
              <label for="patient_name">Patient Name</label>
              <input
                type="text"
                id="patient_name"
                name="patient_name"
                placeholder="Enter patient name"
                required
              >
            </div>

            <button type="submit" class="submit-btn">
              Confirm Check-In
            </button>
          </form>

          <div class="helper-text">
            Need help? Please approach the front desk for assistance.
          </div>
        </div>
      </div>
    </section>

    <div class="footer">
      QueueSmart © 2026 • Designed for a modern and professional clinic experience
    </div>
  </div>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>