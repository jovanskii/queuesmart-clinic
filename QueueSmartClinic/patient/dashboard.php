<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$patient_id = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id'] ?? 0);
$patient_name = $_SESSION['patient_name'] ?? $_SESSION['full_name'] ?? 'Patient';
$patient_email = $_SESSION['patient_email'] ?? $_SESSION['email'] ?? '';
$patient_phone = $_SESSION['patient_phone'] ?? $_SESSION['phone'] ?? '';

function countByStatus(PDO $conn, int $patient_id, ?string $status = null): int {
    if ($status === null) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ?");
        $stmt->execute([$patient_id]);
        return (int) $stmt->fetchColumn();
    }

    $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND status = ?");
    $stmt->execute([$patient_id, $status]);
    return (int) $stmt->fetchColumn();
}

function statusClass(string $status): string {
    return match (strtolower(trim($status))) {
        'pending' => 'status-pending',
        'approved', 'scheduled' => 'status-scheduled',
        'waiting' => 'status-waiting',
        'checked in', 'in consultation' => 'status-consultation',
        'completed' => 'status-completed',
        'cancelled', 'canceled' => 'status-cancelled',
        default => 'status-default',
    };
}

$totalAppointments = 0;
$pendingCount = 0;
$upcomingVisit = null;
$currentQueue = 'N/A';
$currentStatus = 'No Active Appointment';

try {
    $totalAppointments = countByStatus($conn, $patient_id);
    $pendingCount = countByStatus($conn, $patient_id, 'Pending');

    $upcomingStmt = $conn->prepare("
        SELECT *
        FROM appointments
        WHERE user_id = ?
          AND status NOT IN ('Completed', 'Cancelled', 'Canceled')
        ORDER BY appointment_date ASC, appointment_time ASC
        LIMIT 1
    ");
    $upcomingStmt->execute([$patient_id]);
    $upcomingVisit = $upcomingStmt->fetch(PDO::FETCH_ASSOC);

    if ($upcomingVisit) {
        $currentQueue = $upcomingVisit['queue_number'] ?? $upcomingVisit['queue_no'] ?? 'N/A';
        $currentStatus = $upcomingVisit['status'] ?? 'Pending';
    }
} catch (PDOException $e) {
    $totalAppointments = 0;
    $pendingCount = 0;
    $upcomingVisit = null;
}

$active = 'dashboard';
$canQueue = !empty($upcomingVisit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Dashboard | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

:root {
    --bg: #f4f8ff;
    --text: #0f172a;
    --muted: #64748b;
    --line: #dbeafe;
    --primary: #2563eb;
    --primary2: #60a5fa;
    --shadow: 0 24px 55px rgba(15, 23, 42, 0.08);
    --soft: 0 12px 26px rgba(15, 23, 42, 0.05);
}

body {
    min-height: 100vh;
    background: linear-gradient(180deg, #eef4ff 0%, #f8fbff 100%);
    color: var(--text);
}

.app {
    display: grid;
    grid-template-columns: 290px 1fr;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    background: linear-gradient(180deg, #071226, #10213d);
    color: #fff;
    padding: 28px 20px;
    display: flex;
    flex-direction: column;
    gap: 24px;
    box-shadow: 8px 0 35px rgba(15, 23, 42, 0.25);
}

.brand-box h2 {
    font-size: 34px;
    font-weight: 900;
    letter-spacing: -1.8px;
}

.brand-box h2::first-letter {
    color: #3b82f6;
}

.brand-box p {
    color: #cbd5e1;
    margin-top: 8px;
    font-size: 14px;
}

.patient-card {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 24px;
    padding: 18px;
}

.patient-card .avatar {
    width: 56px;
    height: 56px;
    border-radius: 18px;
    background: linear-gradient(135deg, #2563eb, #60a5fa);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 900;
    margin-bottom: 14px;
}

.patient-card strong {
    display: block;
    font-size: 15px;
    margin-bottom: 5px;
}

.patient-card span {
    display: block;
    color: #cbd5e1;
    font-size: 13px;
    line-height: 1.6;
}

.menu-title {
    color: #94a3b8;
    font-size: 12px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    padding: 0 8px;
}

.nav {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #e2e8f0;
    text-decoration: none;
    padding: 14px 16px;
    border-radius: 16px;
    font-size: 15px;
    font-weight: 700;
    transition: 0.2s;
}

.nav a:hover,
.nav a.active {
    background: linear-gradient(135deg, #2563eb, #3b82f6);
    color: #fff;
}

.sidebar-footer {
    margin-top: auto;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.10);
    border-radius: 20px;
    padding: 18px;
    color: #cbd5e1;
    font-size: 12px;
    line-height: 1.7;
}

/* MAIN */
.main {
    padding: 30px;
}

.hero {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 28px;
    background:
        radial-gradient(circle at right, rgba(37,99,235,0.10), transparent 35%),
        linear-gradient(135deg, rgba(255,255,255,0.96), rgba(239,246,255,0.82));
    border: 1px solid #bfdbfe;
    border-radius: 34px;
    padding: 34px;
    box-shadow: var(--shadow);
    margin-bottom: 26px;
}

.eyebrow {
    display: inline-flex;
    padding: 9px 16px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #2563eb;
    font-size: 12px;
    font-weight: 900;
    letter-spacing: .8px;
    text-transform: uppercase;
    margin-bottom: 16px;
}

.hero h1 {
    font-size: 42px;
    line-height: 1.05;
    font-weight: 900;
    letter-spacing: -2px;
    margin-bottom: 14px;
}

.hero p {
    max-width: 720px;
    color: var(--muted);
    font-size: 16px;
    line-height: 1.8;
}

.profile-panel {
    min-width: 270px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 24px;
    padding: 22px;
    box-shadow: var(--soft);
    text-align: right;
}

.profile-panel strong {
    display: block;
    font-size: 18px;
    margin-bottom: 7px;
}

.profile-panel span {
    display: block;
    font-size: 13px;
    color: var(--muted);
    line-height: 1.6;
}

/* STATS */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 24px;
}

.stat-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 28px;
    padding: 24px;
    box-shadow: var(--soft);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    height: 5px;
    width: 100%;
    background: var(--accent, #2563eb);
}

.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--icon-bg, #eff6ff);
    color: var(--accent, #2563eb);
    font-size: 22px;
    margin-bottom: 16px;
}

.stat-icon svg {
    width: 24px;
    height: 24px;
}

.stat-title {
    color: var(--muted);
    font-size: 12px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: .8px;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 34px;
    font-weight: 900;
    letter-spacing: -1.2px;
    margin-bottom: 8px;
}

.stat-desc {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.6;
}

/* PANELS */
.grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 22px;
    margin-bottom: 22px;
}

.grid-2 {
    display: grid;
    grid-template-columns: 1.35fr .95fr;
    gap: 22px;
}

.panel {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 30px;
    padding: 26px;
    box-shadow: var(--shadow);
}

.panel h3 {
    font-size: 22px;
    font-weight: 900;
    letter-spacing: -.7px;
    margin-bottom: 8px;
}

.panel p.sub {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 18px;
}

.empty-box {
    background: #f8fbff;
    border: 1px dashed #bfdbfe;
    border-radius: 22px;
    padding: 26px;
    text-align: center;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

.empty-box strong {
    display: block;
    color: var(--text);
    margin-bottom: 6px;
}

.visit-card {
    background: #f8fbff;
    border: 1px solid #dbeafe;
    border-radius: 24px;
    padding: 20px;
}

.visit-row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid rgba(148,163,184,.18);
}

.visit-row:last-child {
    border-bottom: none;
}

.visit-label {
    color: var(--muted);
    font-size: 14px;
    font-weight: 700;
}

.visit-value {
    font-size: 14px;
    font-weight: 900;
    text-align: right;
}

/* STATUS */
.status-flow {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 14px;
}

.status-step {
    background: #fff;
    border: 1px solid #dbeafe;
    border-radius: 22px;
    padding: 16px 10px;
    text-align: center;
    box-shadow: var(--soft);
}

.dot {
    width: 44px;
    height: 44px;
    border-radius: 16px;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
}

.dot svg {
    width: 24px;
    height: 24px;
}

.status-step strong {
    font-size: 12px;
    font-weight: 900;
}

.dot-pending { background: #fef3c7; color: #92400e; }
.dot-scheduled { background: #dbeafe; color: #1d4ed8; }
.dot-waiting { background: #ffedd5; color: #c2410c; }
.dot-consultation { background: #e0f2fe; color: #0369a1; }
.dot-completed { background: #dcfce7; color: #166534; }
.dot-cancelled { background: #fee2e2; color: #b91c1c; }

.status-pill {
    display: inline-flex;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
}

.status-pending { background: #fef3c7; color: #92400e; }
.status-scheduled { background: #dbeafe; color: #1d4ed8; }
.status-waiting { background: #ffedd5; color: #c2410c; }
.status-consultation { background: #e0f2fe; color: #0369a1; }
.status-completed { background: #dcfce7; color: #166534; }
.status-cancelled { background: #fee2e2; color: #b91c1c; }
.status-default { background: #e5e7eb; color: #374151; }

.notice {
    background: #f8fbff;
    border: 1px dashed #bfdbfe;
    border-radius: 22px;
    padding: 26px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

.notice strong {
    color: var(--text);
}

.notice-icon {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.notice-icon svg {
    width: 18px;
    height: 18px;
}

.footer-note {
    text-align: center;
    color: #64748b;
    font-size: 12px;
    padding: 18px 0 0;
}

/* RESPONSIVE */
@media (max-width: 1200px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .grid-2 {
        grid-template-columns: 1fr;
    }

    .hero {
        flex-direction: column;
        align-items: flex-start;
    }

    .profile-panel {
        width: 100%;
        text-align: left;
    }

    .status-flow {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 900px) {
    .app {
        grid-template-columns: 1fr;
    }

    .main {
        padding: 18px;
    }

    .hero h1 {
        font-size: 34px;
    }

    .stats,
    .status-flow {
        grid-template-columns: 1fr;
    }

    .visit-row {
        flex-direction: column;
    }

    .visit-value {
        text-align: left;
    }
}
</style>
</head>

<body>
<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <section class="hero">
            <div>
                <div class="eyebrow">Patient Dashboard</div>
                <h1>Welcome back, <?php echo e($patient_name); ?>
                    <span style="margin-left:6px; display:inline-flex; vertical-align:middle;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 11V5a2 2 0 0 1 4 0v6"></path>
                            <path d="M15 11V6a2 2 0 0 1 4 0v7"></path>
                            <path d="M7 12V7a2 2 0 0 1 4 0v5"></path>
                            <path d="M7 12V9a2 2 0 0 0-4 0v4a9 9 0 0 0 18 0v-1"></path>
                        </svg>
                    </span>
                </h1>
                <p>
                    Manage your appointments, track your queue number, view appointment status,
                    and stay updated with clinic reminders.
                </p>
            </div>

            <div class="profile-panel">
                <strong><?php echo e($patient_name); ?></strong>
                <span><?php echo e($patient_email ?: 'No email available'); ?></span>
                <span><?php echo e($patient_phone ?: 'No mobile number available'); ?></span>
            </div>
        </section>

        <section class="stats">
            <div class="stat-card" style="--accent:#2563eb; --icon-bg:#eff6ff;">
                <div class="stat-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                        <path d="M8 2v4M16 2v4M3 10h18"></path>
                    </svg>
                </div>
                <div class="stat-title">Total Appointments</div>
                <div class="stat-value"><?php echo (int)$totalAppointments; ?></div>
                <div class="stat-desc">All your appointment records in the system.</div>
            </div>

            <div class="stat-card" style="--accent:#f59e0b; --icon-bg:#fff7ed;">
                <div class="stat-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 3"></path>
                    </svg>
                </div>
                <div class="stat-title">Pending</div>
                <div class="stat-value"><?php echo (int)$pendingCount; ?></div>
                <div class="stat-desc">Appointments waiting for confirmation.</div>
            </div>

            <div class="stat-card" style="--accent:#22c55e; --icon-bg:#ecfdf5;">
                <div class="stat-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    </svg>
                </div>
                <div class="stat-title">Queue Number</div>
                <div class="stat-value"><?php echo e($currentQueue); ?></div>
                <div class="stat-desc">Your current queue assignment.</div>
            </div>

            <div class="stat-card" style="--accent:#8b5cf6; --icon-bg:#f5f3ff;">
                <div class="stat-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path d="M22 12h-4l-3 8-6-16-3 8H2"></path>
                    </svg>
                </div>
                <div class="stat-title">Current Status</div>
                <div class="stat-value" style="font-size:26px;"><?php echo e($currentStatus); ?></div>
                <div class="stat-desc">Latest appointment progress.</div>
            </div>
        </section>

        <section class="grid">
            <div class="panel">
                <h3>Upcoming Visit</h3>
                <p class="sub">Here is your nearest scheduled clinic appointment.</p>

                <?php if ($upcomingVisit) { ?>
                    <div class="visit-card">
                        <div class="visit-row">
                            <div class="visit-label">Service</div>
                            <div class="visit-value"><?php echo e($upcomingVisit['service_name'] ?? 'N/A'); ?></div>
                        </div>

                        <div class="visit-row">
                            <div class="visit-label">Date</div>
                            <div class="visit-value"><?php echo e($upcomingVisit['appointment_date'] ?? 'N/A'); ?></div>
                        </div>

                        <div class="visit-row">
                            <div class="visit-label">Time</div>
                            <div class="visit-value"><?php echo e($upcomingVisit['appointment_time'] ?? 'N/A'); ?></div>
                        </div>

                        <div class="visit-row">
                            <div class="visit-label">Queue Number</div>
                            <div class="visit-value"><?php echo e($currentQueue); ?></div>
                        </div>

                        <div class="visit-row">
                            <div class="visit-label">Status</div>
                            <div class="visit-value">
                                <span class="status-pill <?php echo statusClass($upcomingVisit['status'] ?? 'Unknown'); ?>">
                                    <?php echo e($upcomingVisit['status'] ?? 'Unknown'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="empty-box">
                        <strong>No upcoming appointment yet.</strong>
                        Book an appointment to get started.
                    </div>
                <?php } ?>
            </div>
        </section>

        <section class="grid-2">
            <div class="panel">
                <h3>Appointment Status Tracking</h3>
                <p class="sub">View status: Scheduled, Waiting, In Consultation, Completed, Cancelled.</p>

                <div class="status-flow">
                    <div class="status-step">
                        <div class="dot dot-pending">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 3"></path>
                            </svg>
                        </div>
                        <strong>Pending</strong>
                    </div>

                    <div class="status-step">
                        <div class="dot dot-scheduled">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                                <path d="M8 2v4M16 2v4M3 10h18"></path>
                            </svg>
                        </div>
                        <strong>Scheduled</strong>
                    </div>

                    <div class="status-step">
                        <div class="dot dot-waiting">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            </svg>
                        </div>
                        <strong>Waiting</strong>
                    </div>

                    <div class="status-step">
                        <div class="dot dot-consultation">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                                <path d="M12 11v4M10 13h4"></path>
                            </svg>
                        </div>
                        <strong>In Consultation</strong>
                    </div>

                    <div class="status-step">
                        <div class="dot dot-completed">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M8 12l3 3 5-6"></path>
                            </svg>
                        </div>
                        <strong>Completed</strong>
                    </div>

                    <div class="status-step">
                        <div class="dot dot-cancelled">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M15 9l-6 6M9 9l6 6"></path>
                            </svg>
                        </div>
                        <strong>Cancelled</strong>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h3>Notifications & Reminders</h3>
                <p class="sub">Receive alerts for appointment schedules and queue updates.</p>

                <?php if ($upcomingVisit) { ?>
                    <div class="notice">
                        You have an upcoming appointment for
                        <strong><?php echo e($upcomingVisit['service_name'] ?? 'your clinic visit'); ?></strong>
                        on
                        <strong><?php echo e($upcomingVisit['appointment_date'] ?? 'N/A'); ?></strong>
                        at
                        <strong><?php echo e($upcomingVisit['appointment_time'] ?? 'N/A'); ?></strong>.
                        Your current status is
                        <strong><?php echo e($upcomingVisit['status'] ?? 'Pending'); ?></strong>.
                    </div>
                <?php } else { ?>
                    <div class="notice">
                        <span class="notice-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 7h18s-3 0-3-7"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <strong>No reminders yet.</strong>
                        </span><br>
                        Book an appointment to receive schedule and queue updates.
                    </div>
                <?php } ?>
            </div>
        </section>

        <div class="footer-note">
            © <?php echo date('Y'); ?> QueueSmart Clinic. All rights reserved.
        </div>

    </main>
</div>
</body>
</html>