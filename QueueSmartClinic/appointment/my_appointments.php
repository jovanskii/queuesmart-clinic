<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$displayName = $_SESSION['full_name'] ?? 'Patient';

$stmt = $pdo->prepare("
    SELECT *
    FROM appointments
    WHERE user_id = ?
    ORDER BY appointment_date DESC, appointment_time DESC
");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($value) {
    return htmlspecialchars((string)$value);
}

function statusClass($status) {
    $status = strtoupper((string)$status);
    if ($status === 'BOOKED') return 'pill-booked';
    if ($status === 'DONE') return 'pill-done';
    if ($status === 'CANCELLED') return 'pill-cancelled';
    return 'pill-neutral';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - QueueSmart Clinic</title>
    <style>
        :root {
            --primary: #2F6F73;
            --primary-dark: #25595c;
            --secondary: #5FA8A8;
            --accent: #DCEEEE;
            --accent-2: #EDF7F7;
            --bg: #F7FBFB;
            --surface: #FFFFFF;
            --surface-2: #F8FCFC;
            --text: #1F2D2F;
            --muted: #667779;
            --border: #D8E7E7;
            --shadow: 0 18px 45px rgba(24, 46, 48, 0.08);
            --shadow-soft: 0 10px 24px rgba(24, 46, 48, 0.05);

            --success-bg: #EAF7EE;
            --success-text: #2F7A4F;

            --warning-bg: #FFF6E7;
            --warning-text: #9A6B16;

            --danger-bg: #FCEBEC;
            --danger-text: #A63B45;

            --neutral-bg: #EEF4F7;
            --neutral-text: #46616A;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(95,168,168,0.10), transparent 28%),
                radial-gradient(circle at bottom right, rgba(47,111,115,0.08), transparent 26%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        .navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            padding: 18px 24px 0;
        }

        .nav-inner {
            max-width: 1380px;
            margin: 0 auto;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 22px;
            box-shadow: var(--shadow-soft);
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-mark {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 700;
            box-shadow: var(--shadow-soft);
        }

        .brand-text h1 {
            font-size: 1.45rem;
            color: var(--primary);
            line-height: 1.1;
            margin-bottom: 4px;
        }

        .brand-text p {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .nav-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--primary);
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.93rem;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: var(--accent);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .user-pill {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.93rem;
            box-shadow: var(--shadow-soft);
        }

        .logout-btn {
            text-decoration: none;
            background: var(--primary);
            color: white;
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.93rem;
            font-weight: 700;
            transition: 0.25s ease;
            box-shadow: 0 12px 24px rgba(47,111,115,0.18);
        }

        .logout-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .shell {
            max-width: 1380px;
            margin: 0 auto;
            padding: 24px;
        }

        .page-header {
            background: linear-gradient(135deg, #ffffff, #f4fbfb);
            border: 1px solid var(--border);
            border-radius: 32px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
        }

        .page-header .badge {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .page-header h2 {
            font-size: 2.25rem;
            margin-bottom: 10px;
        }

        .page-header p {
            color: var(--muted);
            line-height: 1.8;
            max-width: 760px;
        }

        .empty-state {
            background: white;
            border: 1px solid var(--border);
            border-radius: 30px;
            padding: 36px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .empty-state p {
            color: var(--muted);
            line-height: 1.8;
            max-width: 620px;
            margin: 0 auto 18px;
        }

        .btn-primary {
            text-decoration: none;
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 13px 18px;
            border-radius: 16px;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .appointments-grid {
            display: grid;
            gap: 18px;
        }

        .appointment-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 24px;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 22px;
        }

        .appointment-main h3 {
            font-size: 1.35rem;
            margin-bottom: 10px;
            color: var(--primary);
        }

        .appointment-main p {
            color: var(--muted);
            line-height: 1.7;
            font-size: 0.95rem;
        }

        .detail-grid {
            margin-top: 18px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }

        .detail-box {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 14px 16px;
        }

        .detail-box strong {
            display: block;
            font-size: 0.9rem;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .detail-box span {
            color: var(--muted);
            font-size: 0.93rem;
            line-height: 1.55;
        }

        .appointment-side {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
        }

        .side-panel {
            background: linear-gradient(135deg, #ffffff, #f8fcfc);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 18px;
        }

        .side-panel h4 {
            font-size: 1rem;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .side-panel p {
            color: var(--muted);
            font-size: 0.93rem;
            line-height: 1.7;
        }

        .pill {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 999px;
            font-size: 0.83rem;
            font-weight: 700;
        }

        .pill-booked {
            background: var(--success-bg);
            color: var(--success-text);
        }

        .pill-done {
            background: var(--neutral-bg);
            color: var(--neutral-text);
        }

        .pill-cancelled {
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .pill-neutral {
            background: var(--warning-bg);
            color: var(--warning-text);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-outline {
            text-decoration: none;
            display: inline-block;
            padding: 11px 14px;
            border-radius: 14px;
            font-weight: 700;
            border: 1px solid var(--border);
            color: var(--primary);
            background: white;
            transition: 0.25s ease;
        }

        .btn-outline:hover {
            background: var(--surface-2);
            transform: translateY(-2px);
        }

        .btn-danger {
            text-decoration: none;
            display: inline-block;
            padding: 11px 14px;
            border-radius: 14px;
            font-weight: 700;
            border: 1px solid #f0c7cc;
            color: var(--danger-text);
            background: var(--danger-bg);
            transition: 0.25s ease;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
        }

        .msg {
            padding: 13px 14px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 0.94rem;
            line-height: 1.5;
            border: 1px solid transparent;
        }

        .success {
            background: var(--success-bg);
            color: var(--success-text);
            border-color: #cce9d5;
        }

        .error {
            background: var(--danger-bg);
            color: var(--danger-text);
            border-color: #f5c9ce;
        }

        @media (max-width: 980px) {
            .appointment-card {
                grid-template-columns: 1fr;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .shell {
                padding: 16px;
            }

            .navbar {
                padding: 16px 16px 0;
            }

            .page-header {
                padding: 24px;
            }

            .page-header h2 {
                font-size: 1.85rem;
            }

            .nav-links {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="nav-inner">
            <div class="brand-wrap">
                <div class="brand-mark">Q</div>
                <div class="brand-text">
                    <h1>QueueSmart Clinic</h1>
                    <p>Patient Dashboard</p>
                </div>
            </div>

            <nav class="nav-links">
                <a href="../dashboard.php">Dashboard</a>
                <a href="book.php">Book Appointment</a>
                <a href="my_appointments.php" class="active">My Appointments</a>
                <a href="../queue/checkin.php">Check-in</a>
                <a href="../queue/my_queue.php">My Queue</a>
            </nav>

            <div class="nav-right">
                <div class="user-pill"><?php echo h($displayName); ?></div>
                <a href="../auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <main class="shell">
        <section class="page-header">
            <div class="badge">Appointment Records</div>
            <h2>My Appointments</h2>
            <p>
                View your saved clinic appointments, review schedule details, and manage your
                current booking records in one organized page.
            </p>
        </section>

        <?php if (isset($_GET['success'])): ?>
            <div class="msg success"><?php echo h($_GET['success']); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="msg error"><?php echo h($_GET['error']); ?></div>
        <?php endif; ?>

        <?php if (!$appointments): ?>
            <section class="empty-state">
                <h3>No Appointments Yet</h3>
                <p>
                    You do not have any saved appointments yet. Start by booking your first
                    clinic appointment using the booking page.
                </p>
                <a href="book.php" class="btn-primary">Book Appointment</a>
            </section>
        <?php else: ?>
            <section class="appointments-grid">
                <?php foreach ($appointments as $appointment): ?>
                    <article class="appointment-card">
                        <div class="appointment-main">
                            <h3><?php echo h($appointment['service']); ?></h3>
                            <p>
                                Below are the full details of this appointment record, including the
                                schedule, provider, notes, and current appointment status.
                            </p>

                            <div class="detail-grid">
                                <div class="detail-box">
                                    <strong>Appointment Date</strong>
                                    <span><?php echo h($appointment['appointment_date']); ?></span>
                                </div>

                                <div class="detail-box">
                                    <strong>Appointment Time</strong>
                                    <span><?php echo h($appointment['appointment_time']); ?></span>
                                </div>

                                <div class="detail-box">
                                    <strong>Provider</strong>
                                    <span><?php echo h($appointment['provider_name'] ?: 'Not specified'); ?></span>
                                </div>

                                <div class="detail-box">
                                    <strong>Emergency Contact</strong>
                                    <span><?php echo h($appointment['emergency_contact'] ?: 'Not provided'); ?></span>
                                </div>

                                <div class="detail-box" style="grid-column: 1 / -1;">
                                    <strong>Notes</strong>
                                    <span><?php echo h($appointment['notes'] ?: 'No notes added'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="appointment-side">
                            <div class="side-panel">
                                <h4>Appointment Status</h4>
                                <p>
                                    Current status of this appointment record:
                                </p>
                                <div style="margin-top: 12px;">
                                    <span class="pill <?php echo statusClass($appointment['status']); ?>">
                                        <?php echo h($appointment['status']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="side-panel">
                                <h4>Available Actions</h4>
                                <p>
                                    You can manage this appointment using the buttons below.
                                </p>

                                <div class="action-buttons" style="margin-top: 14px;">
                                    <a href="reschedule.php?id=<?php echo (int)$appointment['id']; ?>" class="btn-outline">
                                        Reschedule
                                    </a>
                                    <a href="cancel.php?id=<?php echo (int)$appointment['id']; ?>" class="btn-danger">
                                        Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

</body>
</html>