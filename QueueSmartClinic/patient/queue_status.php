<?php
session_start();
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$db = $pdo ?? $conn ?? null;

if (!$db) {
    die('Database connection not found.');
}

$patient_id = (int)($_SESSION['patient_id'] ?? $_SESSION['user_id']);
$patient_name = $_SESSION['patient_name'] ?? ($_SESSION['full_name'] ?? 'Patient');
$patient_email = $_SESSION['patient_email'] ?? ($_SESSION['email'] ?? '');

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function badgeClass(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'pending' => 'badge badge-pending',
        'scheduled' => 'badge badge-approved',
        'approved' => 'badge badge-approved',
        'checked in' => 'badge badge-checkedin',
        'waiting' => 'badge badge-pending',
        'in consultation' => 'badge badge-checkedin',
        'completed' => 'badge badge-completed',
        'cancelled' => 'badge badge-cancelled',
        default => 'badge badge-default',
    };
}

$appointment = null;
$currentServing = null;
$position = null;
$waitingAhead = null;
$message = '';
$canQueue = false;

try {
    $stmt = $db->prepare("
        SELECT *
        FROM appointments
        WHERE user_id = ?
          AND LOWER(status) IN ('pending', 'approved', 'checked in', 'scheduled', 'waiting', 'in consultation')
        ORDER BY appointment_date ASC, appointment_time ASC, id ASC
        LIMIT 1
    ");
    $stmt->execute([$patient_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        $canQueue = true;

        $queueDate = $appointment['appointment_date'];
        $queueNumber = (int)($appointment['queue_number'] ?? 0);

        if ($queueNumber <= 0) {
            $countStmt = $db->prepare("
                SELECT COUNT(*)
                FROM appointments
                WHERE appointment_date = ?
                  AND LOWER(status) IN ('pending', 'approved', 'checked in', 'scheduled', 'waiting', 'in consultation')
                  AND id <= ?
            ");
            $countStmt->execute([$queueDate, $appointment['id']]);
            $queueNumber = (int)$countStmt->fetchColumn();

            $updateStmt = $db->prepare("
                UPDATE appointments
                SET queue_number = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$queueNumber, $appointment['id']]);

            $appointment['queue_number'] = $queueNumber;
        }

        $servingStmt = $db->prepare("
            SELECT MIN(queue_number)
            FROM appointments
            WHERE appointment_date = ?
              AND LOWER(status) IN ('checked in', 'in consultation')
              AND queue_number IS NOT NULL
              AND queue_number > 0
        ");
        $servingStmt->execute([$queueDate]);
        $currentServing = $servingStmt->fetchColumn();

        $position = (int)$appointment['queue_number'];

        if ($currentServing !== null && $currentServing !== false && $currentServing !== '') {
            $waitingAhead = max(0, $position - (int)$currentServing);
        } else {
            $waitingAhead = max(0, $position - 1);
        }
    } else {
        $message = 'No active queue record available. Book or check in to an appointment first.';
    }
} catch (PDOException $e) {
    $message = 'Unable to load queue status. Please check your appointments table.';
}

$active = 'queue';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Queue Status | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    font-family: "Inter", Arial, sans-serif;
}

/* GLOBAL SIDEBAR LAYOUT */
.app {
    display: grid;
    grid-template-columns: 290px 1fr;
    min-height: 100vh;
}

/* SIDEBAR SAME AS DASHBOARD */
.sidebar{
    position:relative;
    z-index:100;
    background:linear-gradient(180deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98));
    color:#fff;
    padding:26px 20px;
    box-shadow:6px 0 30px rgba(15,23,42,0.18);
    display:flex;
    flex-direction:column;
    gap:22px;
}

.brand-box{
    padding:14px 14px 8px;
}

.brand-box h2{
    font-size:38px;
    line-height:0.95;
    font-weight:900;
    letter-spacing:-1.8px;
    color:#fff;
}

.brand-box p{
    margin-top:10px;
    color:#cbd5e1;
    font-size:14px;
}

.patient-card{
    background:rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.10);
    border-radius:22px;
    padding:16px;
    backdrop-filter:blur(8px);
}

.patient-card .avatar{
    width:52px;
    height:52px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#2563eb,#3b82f6);
    color:white;
    font-size:18px;
    font-weight:800;
    margin-bottom:12px;
    box-shadow:0 10px 20px rgba(37,99,235,0.28);
}

.patient-card strong{
    display:block;
    font-size:15px;
    color:#fff;
    margin-bottom:4px;
}

.patient-card span{
    display:block;
    font-size:13px;
    color:#cbd5e1;
    line-height:1.5;
    word-break:break-word;
}

.menu-title{
    font-size:12px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:1.2px;
    color:#94a3b8;
    padding:0 12px;
    margin-top:4px;
}

.nav{
    display:flex;
    flex-direction:column;
    gap:10px;
    position:relative;
    z-index:120;
}

.nav a{
    display:flex;
    align-items:center;
    gap:12px;
    padding:14px 16px;
    border-radius:18px;
    color:#e2e8f0;
    text-decoration:none;
    font-weight:600;
    font-size:15px;
    transition:all 0.2s ease;
    border:1px solid transparent;
    position:relative;
    z-index:130;
    pointer-events:auto;
    cursor:pointer;
}

.nav a:hover{
    background:rgba(255,255,255,0.08);
    border-color:rgba(255,255,255,0.08);
    color:#ffffff;
    transform:translateX(4px);
}

.nav a.active{
    background:linear-gradient(135deg,#2563eb,#3b82f6);
    color:#ffffff;
    box-shadow:0 12px 24px rgba(37,99,235,0.26);
}

.nav a.disabled{
    opacity:0.45;
    pointer-events:none;
}

.nav-icon{
    width:20px;
    height:20px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.sidebar-footer{
    margin-top:auto;
    padding:14px 12px 0;
    color:#94a3b8;
    font-size:12px;
    line-height:1.6;
}

/* ORIGINAL QUEUE STATUS UI */
body {
    margin: 0;
    background: #eef4fb;
    color: #0f172a;
}

.page {
    max-width: 1150px;
    margin: 32px auto;
    padding: 0 18px 32px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.topbar h1 {
    margin: 0 0 8px;
    font-size: 34px;
    font-weight: 900;
}

.topbar p {
    margin: 0;
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    padding: 12px 16px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 14px;
    transition: 0.2s ease;
    border: 1px solid transparent;
}

.btn:hover {
    transform: translateY(-1px);
}

.btn-primary {
    background: #2563eb;
    color: #ffffff;
}

.btn-light {
    background: #ffffff;
    border-color: #dbe3ee;
    color: #0f172a;
}

.hero-grid {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 18px;
    margin-bottom: 18px;
}

.card {
    background: #ffffff;
    border: 1px solid #dbe3ee;
    border-radius: 22px;
    padding: 24px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.05);
}

.card h2 {
    margin: 0 0 8px;
    font-size: 26px;
    font-weight: 900;
}

.card-sub {
    margin: 0 0 18px;
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
}

.queue-box {
    background: #f8fbff;
    border: 1px solid #dbe3ee;
    border-radius: 20px;
    padding: 24px;
    text-align: center;
}

.queue-label {
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: #64748b;
    font-weight: 800;
    margin-bottom: 10px;
}

.queue-number {
    font-size: 72px;
    line-height: 1;
    font-weight: 900;
    color: #2563eb;
    margin-bottom: 12px;
}

.queue-note {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
}

.details {
    display: grid;
    gap: 12px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 0;
    border-bottom: 1px solid #e5edf7;
    font-size: 14px;
}

.detail-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.detail-row span:first-child {
    color: #64748b;
    font-weight: 800;
}

.detail-row span:last-child {
    color: #0f172a;
    font-weight: 800;
    text-align: right;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}

.stat-card {
    background: #ffffff;
    border: 1px solid #dbe3ee;
    border-radius: 18px;
    padding: 20px;
}

.stat-label {
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .06em;
    font-weight: 800;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 38px;
    font-weight: 900;
    line-height: 1;
    margin-bottom: 8px;
    color: #0f172a;
}

.stat-note {
    font-size: 13px;
    line-height: 1.6;
    color: #64748b;
}

.notice {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    border-radius: 16px;
    padding: 18px;
    line-height: 1.7;
    font-size: 14px;
}

.empty {
    background: #ffffff;
    border: 1px dashed #cbd5e1;
    border-radius: 22px;
    padding: 40px 24px;
    text-align: center;
}

.empty h2 {
    margin: 0 0 10px;
    font-size: 28px;
}

.empty p {
    margin: 0;
    color: #64748b;
    line-height: 1.7;
    font-size: 14px;
}

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
}

.badge-pending {
    background: #fef3c7;
    color: #92400e;
}

.badge-approved {
    background: #dbeafe;
    color: #1d4ed8;
}

.badge-checkedin {
    background: #e0e7ff;
    color: #4338ca;
}

.badge-completed {
    background: #dcfce7;
    color: #166534;
}

.badge-cancelled {
    background: #fee2e2;
    color: #b91c1c;
}

.badge-default {
    background: #e2e8f0;
    color: #475569;
}

@media (max-width: 900px) {
    .app {
        grid-template-columns: 1fr;
    }

    .sidebar{
        padding:20px 16px;
    }

    .hero-grid,
    .stats {
        grid-template-columns: 1fr;
    }

    .queue-number {
        font-size: 56px;
    }
}
</style>
</head>

<body>
<div class="app">

<?php include 'sidebar.php'; ?>

<main>
<div class="page">
    <div class="topbar">
        <div>
            <h1>Queue Status</h1>
            <p>Hello, <?php echo e($patient_name); ?>. Track your current queue details and appointment status.</p>
        </div>

        <div class="actions">
            <?php if ($appointment && strtolower(trim($appointment['status'] ?? '')) !== 'checked in'): ?>
                <a href="check_in.php" class="btn btn-primary">Check In</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($appointment) { ?>
        <div class="hero-grid">
            <div class="card">
                <h2>Your Queue Number</h2>
                <p class="card-sub">This queue number is based on your active appointment schedule.</p>

                <div class="queue-box">
                    <div class="queue-label">Current Queue Number</div>
                    <div class="queue-number"><?php echo e($appointment['queue_number']); ?></div>
                    <div class="queue-note">
                        Please monitor your queue status regularly before your consultation.
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>Appointment Details</h2>
                <p class="card-sub">Your active appointment information is shown below.</p>

                <div class="details">
                    <div class="detail-row">
                        <span>Service</span>
                        <span><?php echo e($appointment['service_name'] ?? $appointment['service'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="detail-row">
                        <span>Date</span>
                        <span><?php echo e($appointment['appointment_date'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="detail-row">
                        <span>Time</span>
                        <span><?php echo e($appointment['appointment_time'] ?? 'N/A'); ?></span>
                    </div>

                    <div class="detail-row">
                        <span>Status</span>
                        <span>
                            <span class="<?php echo badgeClass($appointment['status'] ?? ''); ?>">
                                <?php echo e($appointment['status'] ?? 'N/A'); ?>
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Now Serving</div>
                <div class="stat-value">
                    <?php echo ($currentServing !== null && $currentServing !== '') ? e($currentServing) : '—'; ?>
                </div>
                <div class="stat-note">Current queue number being served in the clinic.</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Your Position</div>
                <div class="stat-value"><?php echo e($position); ?></div>
                <div class="stat-note">Your assigned position in today’s queue list.</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Patients Ahead</div>
                <div class="stat-value"><?php echo e($waitingAhead); ?></div>
                <div class="stat-note">Estimated number of patients ahead of your turn.</div>
            </div>
        </div>

        <div class="notice">
            Stay near the clinic and watch your queue progress. If your appointment is rescheduled or cancelled, your queue details may change automatically.
        </div>
    <?php } else { ?>
        <div class="empty">
            <h2>No active queue record</h2>
            <p><?php echo e($message); ?></p>
        </div>
    <?php } ?>
</div>
</main>

</div>
</body>
</html>