<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'clinic_admin') {
    header('Location: ../auth/login.php');
    exit();
}

$fullName = $_SESSION['full_name'] ?? 'Clinic Admin';
$email = $_SESSION['email'] ?? '';
$role = $_SESSION['role'] ?? 'clinic_admin';
$userId = (int)($_SESSION['user_id'] ?? 0);

$db = new SQLite3(__DIR__ . '/../database.sqlite');

$db->exec("
    CREATE TABLE IF NOT EXISTS activity_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        activity TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )
");

$db->exec("
    CREATE TABLE IF NOT EXISTS appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        service TEXT,
        service_id INTEGER,
        service_name TEXT,
        appointment_date TEXT NOT NULL,
        appointment_time TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'Scheduled',
        notes TEXT,
        queue_number INTEGER,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )
");

$lastCheck = $db->prepare("
    SELECT created_at 
    FROM activity_logs 
    WHERE user_id = :user_id 
      AND activity = 'Opened Admin Dashboard'
    ORDER BY id DESC 
    LIMIT 1
");
$lastCheck->bindValue(':user_id', $userId, SQLITE3_INTEGER);
$lastResult = $lastCheck->execute();
$lastRow = $lastResult->fetchArray(SQLITE3_ASSOC);

$shouldLog = true;

if ($lastRow && isset($lastRow['created_at'])) {
    $lastTime = strtotime($lastRow['created_at']);
    if ($lastTime !== false && (time() - $lastTime) < 60) {
        $shouldLog = false;
    }
}

if ($shouldLog) {
    $logStmt = $db->prepare("
        INSERT INTO activity_logs (user_id, activity)
        VALUES (:user_id, :activity)
    ");
    $logStmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $logStmt->bindValue(':activity', 'Opened Admin Dashboard', SQLITE3_TEXT);
    $logStmt->execute();
}

$activityStmt = $db->prepare("
    SELECT activity, created_at
    FROM activity_logs
    WHERE user_id = :user_id
    ORDER BY id DESC
    LIMIT 6
");
$activityStmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
$activities = $activityStmt->execute();

$totalToday = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE appointment_date = date('now')
");

$patientsInQueue = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE LOWER(status) IN ('waiting', 'scheduled', 'pending', 'approved')
");

$activeDoctors = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM sqlite_master 
    WHERE type = 'table' 
      AND name = 'staff_doctors'
");

$doctorCount = 0;
$tableExists = $db->querySingle("
    SELECT COUNT(*) 
    FROM sqlite_master 
    WHERE type = 'table' 
      AND name = 'staff_doctors'
");

if ($tableExists) {
    $doctorCount = (int)$db->querySingle("
        SELECT COUNT(*) 
        FROM staff_doctors 
        WHERE LOWER(role) LIKE '%doctor%' 
          AND LOWER(status) = 'active'
    ");
}

$openCounters = 3;

$totalAppointments = (int)$db->querySingle("SELECT COUNT(*) FROM appointments");

$pendingAppointments = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE LOWER(status) IN ('pending', 'scheduled', 'approved', 'waiting')
");

$completedAppointments = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE LOWER(status) = 'completed'
");

$inConsultation = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE LOWER(status) = 'in consultation'
");

$cancelledAppointments = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE LOWER(status) = 'cancelled'
");

$bottleneck = 'Normal';

if ($pendingAppointments >= 10) {
    $bottleneck = 'High Queue';
} elseif ($pendingAppointments >= 5) {
    $bottleneck = 'Moderate';
}

$currentQueue = $db->query("
    SELECT *
    FROM appointments
    WHERE LOWER(status) IN ('waiting', 'scheduled', 'pending', 'approved', 'in consultation')
    ORDER BY appointment_date ASC, appointment_time ASC
    LIMIT 8
");

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clinic Admin Dashboard | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

:root{
    --bg:#eef4ff;
    --bg2:#f8fbff;
    --sidebar:#0f172a;
    --panel:#ffffff;
    --line:#dbeafe;
    --text:#0f172a;
    --muted:#64748b;
    --primary:#2563eb;
    --primary2:#3b82f6;
    --primary-soft:#eff6ff;
    --success:#16a34a;
    --warning:#f59e0b;
    --danger:#dc2626;
    --shadow:0 18px 45px rgba(37,99,235,0.10);
    --shadow-soft:0 10px 24px rgba(15,23,42,0.06);
}

body{
    min-height:100vh;
    color:var(--text);
    background:
        radial-gradient(circle at top left, rgba(37,99,235,0.12), transparent 22%),
        radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
        linear-gradient(180deg,var(--bg) 0%,var(--bg2) 100%);
}

a{
    text-decoration:none;
    color:inherit;
}

.app{
    display:grid;
    grid-template-columns:290px 1fr;
    min-height:100vh;
}

.sidebar{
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
    font-size:34px;
    line-height:0.95;
    font-weight:900;
    letter-spacing:-1.8px;
}

.brand-box p{
    margin-top:10px;
    color:#cbd5e1;
    font-size:14px;
}

.admin-card{
    background:rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.10);
    border-radius:22px;
    padding:16px;
}

.admin-card .avatar{
    width:52px;
    height:52px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:white;
    font-size:18px;
    font-weight:800;
    margin-bottom:12px;
}

.admin-card strong{
    display:block;
    font-size:15px;
    margin-bottom:4px;
}

.admin-card span{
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
}

.nav{
    display:flex;
    flex-direction:column;
    gap:10px;
}

.nav a{
    display:flex;
    align-items:center;
    gap:12px;
    padding:14px 16px;
    border-radius:18px;
    color:#e2e8f0;
    font-weight:700;
    font-size:15px;
    transition:.2s ease;
    border:1px solid transparent;
}

.nav a:hover{
    background:rgba(255,255,255,0.08);
    color:#fff;
    transform:translateX(4px);
}

.nav a.active{
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:#fff;
    box-shadow:0 12px 24px rgba(37,99,235,0.26);
}

.sidebar-footer{
    margin-top:auto;
    padding:14px 12px 0;
    color:#94a3b8;
    font-size:12px;
    line-height:1.6;
}

.main{
    padding:28px;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    margin-bottom:24px;
    flex-wrap:wrap;
}

.brand-pill{
    display:inline-flex;
    width:max-content;
    padding:10px 16px;
    border-radius:999px;
    background:var(--primary-soft);
    border:1px solid #bfdbfe;
    color:var(--primary);
    font-size:12px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:46px;
    padding:12px 18px;
    border-radius:16px;
    border:1px solid var(--line);
    background:#fff;
    color:var(--text);
    font-size:14px;
    font-weight:800;
    box-shadow:var(--shadow-soft);
    cursor:pointer;
    transition:.2s ease;
}

.btn:hover{
    transform:translateY(-1px);
}

.btn-danger{
    background:#fff;
    color:var(--danger);
    border:1px solid #fecaca;
}

.card,
.stat-card{
    background:#fff;
    border:1px solid var(--line);
    border-radius:28px;
    box-shadow:var(--shadow-soft);
}

.card{
    padding:24px;
}

.card h3{
    font-size:22px;
    font-weight:900;
    margin-bottom:16px;
}

.welcome-card{
    margin-bottom:20px;
}

.welcome-card h2{
    font-size:30px;
    font-weight:900;
    letter-spacing:-.04em;
}

.welcome-card p{
    color:var(--muted);
    margin-top:8px;
    line-height:1.7;
}

.stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:16px;
    margin-bottom:24px;
}

.stat-card{
    padding:22px 20px;
}

.stat-label{
    font-size:13px;
    color:var(--muted);
    font-weight:700;
    margin-bottom:10px;
}

.stat-value{
    font-size:32px;
    font-weight:900;
    letter-spacing:-.04em;
    margin-bottom:8px;
}

.stat-note{
    font-size:13px;
    color:var(--muted);
}

.list{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:12px;
}

.list-item{
    border:1px solid var(--line);
    border-radius:18px;
    padding:16px;
    background:#fff;
}

.list-item strong{
    display:block;
    margin-bottom:6px;
    font-size:15px;
}

.list-item span{
    color:var(--muted);
    font-size:14px;
    line-height:1.7;
}

.badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:6px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    margin-top:10px;
}

.badge-success{
    color:#166534;
    background:#dcfce7;
}

.badge-warning{
    color:#92400e;
    background:#fef3c7;
}

.badge-primary{
    color:#1d4ed8;
    background:#dbeafe;
}

.badge-danger{
    color:#991b1b;
    background:#fee2e2;
}

.monitor-table{
    width:100%;
    border-collapse:collapse;
}

.monitor-table th,
.monitor-table td{
    padding:14px;
    border-bottom:1px solid var(--line);
    text-align:left;
    font-size:14px;
}

.monitor-table th{
    color:var(--muted);
    text-transform:uppercase;
    font-size:12px;
    letter-spacing:.08em;
}

.table-wrap{
    overflow-x:auto;
}
.section-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    margin-bottom:18px;
}

.section-head h3 {
    margin-bottom:6px;
}

.section-head p {
    color:var(--muted);
    font-size:14px;
}

.activity-card {
    overflow:hidden;
}

.activity-timeline {
    position:relative;
    display:grid;
    gap:14px;
}

.activity-timeline::before {
    content:"";
    position:absolute;
    left:11px;
    top:12px;
    bottom:12px;
    width:2px;
    background:#dbeafe;
}

.activity-item {
    position:relative;
    display:grid;
    grid-template-columns:24px 1fr auto;
    gap:16px;
    align-items:center;
    padding:16px;
    border:1px solid var(--line);
    border-radius:18px;
    background:#fff;
}

.activity-dot {
    width:24px;
    height:24px;
    border-radius:999px;
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    border:5px solid var(--primary-soft);
}

.activity-content strong {
    display:block;
    font-size:15px;
    font-weight:900;
}

.activity-content span {
    color:var(--muted);
    font-size:13px;
}

.activity-badge {
    padding:6px 10px;
    border-radius:999px;
    background:var(--primary-soft);
    color:var(--primary);
    font-size:12px;
    font-weight:800;
}

.activity-empty {
    padding:20px;
    border-radius:18px;
    border:1px dashed #bfdbfe;
    text-align:center;
    color:var(--muted);
}
@media (max-width:1100px){
    .app{
        grid-template-columns:1fr;
    }

    .stats{
        grid-template-columns:1fr 1fr;
    }

    .list{
        grid-template-columns:1fr;
    }
}

@media (max-width:700px){
    .main{
        padding:18px;
    }

    .stats{
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>

<div class="app">
    <aside class="sidebar">
        <div class="brand-box">
            <h2>QueueSmart</h2>
            <p>Clinic Admin Portal</p>
        </div>

        <div class="admin-card">
            <div class="avatar">
                <?php echo e(strtoupper(substr($fullName, 0, 1))); ?>
            </div>
            <strong><?php echo e($fullName); ?></strong>
            <span><?php echo e($email !== '' ? $email : 'No email available'); ?></span>
            <span><?php echo e($role); ?></span>
        </div>

        <div class="menu-title">Admin Navigation</div>

        <nav class="nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="schedule_config.php">Appointment Scheduling</a>
            <a href="manage_staff.php">Staff & Doctors</a>
            <a href="reports.php">Reports</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>

        <div class="sidebar-footer">
            Clinic Administrator Panel<br>
            Manage schedules, staff, reports, and queue monitoring.
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div class="brand-pill">Clinic Admin Dashboard</div>
            <a href="../auth/logout.php" class="btn btn-danger">Logout</a>
        </div>

        <div class="card welcome-card">
            <h2>Welcome, <?php echo e($fullName); ?> </h2>
            <p>Here's an overview of your clinic today.</p>
        </div>

        

        <section class="card" style="margin-bottom:20px;">
            <h3>System Monitor</h3>

            <section class="stats">
                <div class="stat-card">
                    <div class="stat-label">Total Appointments</div>
                    <div class="stat-value"><?php echo e($totalAppointments); ?></div>
                    <div class="stat-note">All appointment records</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Active / Waiting</div>
                    <div class="stat-value"><?php echo e($pendingAppointments); ?></div>
                    <div class="stat-note">Pending queue movement</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">In Consultation</div>
                    <div class="stat-value"><?php echo e($inConsultation); ?></div>
                    <div class="stat-note">Currently being served</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Bottleneck Status</div>
                    <div class="stat-value"><?php echo e($bottleneck); ?></div>
                    <div class="stat-note">Queue health indicator</div>
                </div>
            </section>

            <h3>Current Queue / Active Appointments</h3>

            <div class="table-wrap">
                <table class="monitor-table">
                    <thead>
                        <tr>
                            <th>Queue #</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $hasQueue = false;
                        while ($row = $currentQueue->fetchArray(SQLITE3_ASSOC)):
                            $hasQueue = true;
                        ?>
                            <tr>
                                <td><?php echo e($row['queue_number'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['service_name'] ?? $row['service'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['appointment_date'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['appointment_time'] ?? 'N/A'); ?></td>
                                <td><?php echo e($row['status'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (!$hasQueue): ?>
                            <tr>
                                <td colspan="5">No active queue records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card activity-card" style="margin-bottom:20px;">
    <div class="section-head">
        <div>
            <h3>Recent Activity</h3>
            <p>Latest admin actions recorded in the system.</p>
        </div>
    </div>

    <div class="activity-timeline">
        <?php
        $hasActivities = false;
        while ($row = $activities->fetchArray(SQLITE3_ASSOC)):
            $hasActivities = true;
        ?>
            <div class="activity-item">
                <div class="activity-dot"></div>

                <div class="activity-content">
                    <strong><?php echo e($row['activity']); ?></strong>
                    <span><?php echo e(date('M d, Y h:i A', strtotime($row['created_at']))); ?></span>
                </div>

                <div class="activity-badge">Activity</div>
            </div>
        <?php endwhile; ?>

        <?php if (!$hasActivities): ?>
            <div class="activity-empty">
                No recent activity yet.
            </div>
        <?php endif; ?>
    </div>
</section>
    </main>
</div>

</body>
</html>