<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'receptionist') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new SQLite3(__DIR__ . '/../database.sqlite');

$fullName = $_SESSION['full_name'] ?? 'Clinic Staff';
$email = $_SESSION['email'] ?? 'staff@queuesmart.com';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$db->exec("
CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    service TEXT,
    service_id INTEGER,
    service_name TEXT,
    appointment_date TEXT,
    appointment_time TEXT,
    status TEXT DEFAULT 'Pending',
    notes TEXT,
    queue_number INTEGER,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['walkin_checkin'])) {
    $patientName = trim($_POST['patient_name'] ?? '');
    $serviceName = trim($_POST['service_name'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($patientName === '' || $serviceName === '') {
        $error = 'Please enter patient name and service.';
    } else {
        $today = date('Y-m-d');

        $queueNumber = ((int)$db->querySingle("
            SELECT COUNT(*) 
            FROM appointments 
            WHERE appointment_date = '$today'
        ")) + 1;

        $stmt = $db->prepare("
            INSERT INTO appointments (
                user_id, service, service_name, appointment_date,
                appointment_time, status, notes, queue_number
            ) VALUES (
                0, :service, :service_name, :appointment_date,
                :appointment_time, 'Waiting', :notes, :queue_number
            )
        ");

        $stmt->bindValue(':service', $serviceName, SQLITE3_TEXT);
        $stmt->bindValue(':service_name', $serviceName, SQLITE3_TEXT);
        $stmt->bindValue(':appointment_date', $today, SQLITE3_TEXT);
        $stmt->bindValue(':appointment_time', date('H:i'), SQLITE3_TEXT);
        $stmt->bindValue(':notes', 'Walk-in: ' . $patientName . ' | ' . $notes, SQLITE3_TEXT);
        $stmt->bindValue(':queue_number', $queueNumber, SQLITE3_INTEGER);
        $stmt->execute();

        $message = 'Walk-in patient checked in. Queue number: ' . $queueNumber;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate_appointment'])) {
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    if ($appointmentId > 0) {
        $stmt = $db->prepare("
            UPDATE appointments 
            SET status = 'Checked In'
            WHERE id = :id
        ");
        $stmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
        $stmt->execute();

        $message = 'Appointment validated and checked in successfully.';
    }
}

$today = date('Y-m-d');

$totalQueue = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('waiting','checked in','pending','approved','scheduled')
");

$waitingCount = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('waiting','pending','approved','scheduled')
");

$checkedInCount = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE appointment_date = '$today'
      AND LOWER(status) = 'checked in'
");

$completedCount = (int)$db->querySingle("
    SELECT COUNT(*) 
    FROM appointments 
    WHERE appointment_date = '$today'
      AND LOWER(status) = 'completed'
");

$currentQueue = $db->query("
    SELECT *
    FROM appointments
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('waiting','checked in','pending','approved','scheduled')
    ORDER BY queue_number ASC, appointment_time ASC
");

$scheduledAppointments = $db->query("
    SELECT *
    FROM appointments
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('pending','approved','scheduled')
    ORDER BY appointment_time ASC
    LIMIT 8
");

$recentRecords = $db->query("
    SELECT *
    FROM appointments
    ORDER BY id DESC
    LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Dashboard | QueueSmart Clinic</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

:root{
    --bg:#f3f7fb;
    --dark:#0f172a;
    --dark2:#172033;
    --panel:#ffffff;
    --soft:#f8fbff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#dbe7f3;
    --blue:#2563eb;
    --blue2:#0ea5e9;
    --blue-soft:#eff6ff;
    --green:#16a34a;
    --green-soft:#dcfce7;
    --yellow:#f59e0b;
    --yellow-soft:#fef3c7;
    --red:#dc2626;
    --red-soft:#fee2e2;
    --shadow:0 20px 55px rgba(15,23,42,0.08);
    --shadow-soft:0 10px 28px rgba(15,23,42,0.06);
}

body{
    min-height:100vh;
    background:
        radial-gradient(circle at top left, rgba(37,99,235,0.10), transparent 25%),
        linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);
    color:var(--text);
}

a{
    text-decoration:none;
    color:inherit;
}

.app{
    min-height:100vh;
    display:grid;
    grid-template-columns:310px 1fr;
}

/* SIDEBAR */
.sidebar{
    background:linear-gradient(180deg,#0f172a,#1e293b);
    color:#fff;
    padding:28px 22px;
    display:flex;
    flex-direction:column;
    gap:24px;
    box-shadow:8px 0 35px rgba(15,23,42,0.22);
}

.brand h1{
    font-size:34px;
    font-weight:900;
    letter-spacing:-1.8px;
    line-height:.95;
}

.brand p{
    margin-top:10px;
    color:#cbd5e1;
    font-size:14px;
}

.staff-profile{
    padding:18px;
    border-radius:26px;
    background:rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.10);
}

.avatar{
    width:58px;
    height:58px;
    border-radius:20px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,var(--blue),var(--blue2));
    font-size:22px;
    font-weight:900;
    margin-bottom:14px;
}

.staff-profile strong{
    display:block;
    font-size:16px;
    margin-bottom:5px;
}

.staff-profile span{
    display:block;
    font-size:13px;
    color:#cbd5e1;
    line-height:1.5;
    word-break:break-word;
}

.nav-title{
    padding:0 10px;
    color:#94a3b8;
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:1.4px;
}

.nav{
    display:grid;
    gap:10px;
}

.nav a{
    padding:14px 16px;
    border-radius:18px;
    color:#e2e8f0;
    font-size:15px;
    font-weight:800;
    transition:.2s ease;
}

.nav a:hover{
    background:rgba(255,255,255,0.08);
    transform:translateX(4px);
}

.nav a.active{
    background:linear-gradient(135deg,var(--blue),var(--blue2));
    color:#fff;
    box-shadow:0 14px 26px rgba(37,99,235,0.28);
}

.sidebar-footer{
    margin-top:auto;
    color:#94a3b8;
    font-size:12px;
    line-height:1.7;
    padding:12px 10px 0;
}

/* MAIN */
.main{
    padding:30px;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    margin-bottom:24px;
}

.page-pill{
    display:inline-flex;
    align-items:center;
    padding:10px 16px;
    border-radius:999px;
    background:#fff;
    border:1px solid var(--line);
    color:var(--blue);
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.9px;
    box-shadow:var(--shadow-soft);
}

.logout{
    padding:12px 18px;
    border-radius:16px;
    background:#fff;
    border:1px solid #fecaca;
    color:var(--red);
    font-size:14px;
    font-weight:900;
    box-shadow:var(--shadow-soft);
}

.hero{
    display:grid;
    grid-template-columns:1fr 320px;
    gap:22px;
    margin-bottom:24px;
}

.hero-main{
    border-radius:34px;
    padding:34px;
    background:linear-gradient(135deg,#111827,#1e293b);
    color:#fff;
    box-shadow:var(--shadow);
    overflow:hidden;
    position:relative;
}

.hero-main::after{
    content:"";
    position:absolute;
    width:260px;
    height:260px;
    right:-80px;
    top:-80px;
    border-radius:50%;
    background:rgba(37,99,235,0.30);
}

.hero-main .tag{
    display:inline-flex;
    padding:9px 14px;
    border-radius:999px;
    background:rgba(255,255,255,0.10);
    border:1px solid rgba(255,255,255,0.12);
    font-size:12px;
    font-weight:900;
    letter-spacing:.9px;
    text-transform:uppercase;
    margin-bottom:18px;
}

.hero-main h2{
    position:relative;
    z-index:2;
    font-size:44px;
    line-height:1.04;
    letter-spacing:-1.8px;
    font-weight:900;
    max-width:780px;
    margin-bottom:14px;
}

.hero-main p{
    position:relative;
    z-index:2;
    color:#cbd5e1;
    line-height:1.8;
    font-size:15px;
    max-width:760px;
}

.hero-side{
    background:#fff;
    border:1px solid var(--line);
    border-radius:34px;
    padding:26px;
    box-shadow:var(--shadow-soft);
}

.hero-side span{
    color:var(--muted);
    font-size:13px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.7px;
}

.hero-side strong{
    display:block;
    font-size:34px;
    font-weight:900;
    margin:10px 0 8px;
}

.hero-side p{
    color:var(--muted);
    font-size:14px;
    line-height:1.7;
}

/* STATS */
.stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:18px;
    margin-bottom:24px;
}

.stat{
    background:#fff;
    border:1px solid var(--line);
    border-radius:26px;
    padding:22px;
    box-shadow:var(--shadow-soft);
}

.stat span{
    display:block;
    color:var(--muted);
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.7px;
    margin-bottom:12px;
}

.stat strong{
    display:block;
    font-size:40px;
    font-weight:900;
    letter-spacing:-1.6px;
}

.stat p{
    color:var(--muted);
    font-size:13px;
    margin-top:8px;
}

/* ALERT */
.alert{
    padding:16px 18px;
    border-radius:18px;
    font-size:14px;
    font-weight:800;
    margin-bottom:18px;
}

.alert-success{
    background:var(--green-soft);
    color:#166534;
    border:1px solid #bbf7d0;
}

.alert-error{
    background:var(--red-soft);
    color:#991b1b;
    border:1px solid #fecaca;
}

/* CONTENT */
.workspace{
    display:grid;
    grid-template-columns:380px 1fr;
    gap:20px;
    margin-bottom:20px;
}

.card{
    background:#fff;
    border:1px solid var(--line);
    border-radius:30px;
    padding:24px;
    box-shadow:var(--shadow-soft);
}

.card-head{
    margin-bottom:18px;
}

.card-head h3{
    font-size:24px;
    font-weight:900;
    letter-spacing:-.7px;
    margin-bottom:8px;
}

.card-head p{
    color:var(--muted);
    font-size:14px;
    line-height:1.7;
}

.form-group{
    margin-bottom:15px;
}

label{
    display:block;
    font-size:13px;
    font-weight:900;
    margin-bottom:8px;
}

input,
textarea{
    width:100%;
    border:1px solid var(--line);
    background:#f8fbff;
    border-radius:16px;
    padding:14px;
    font-size:14px;
    outline:none;
}

textarea{
    min-height:110px;
    resize:vertical;
}

input:focus,
textarea:focus{
    border-color:#93c5fd;
    background:#fff;
    box-shadow:0 0 0 4px rgba(37,99,235,.10);
}

.primary-btn{
    width:100%;
    min-height:52px;
    border:none;
    border-radius:16px;
    background:linear-gradient(135deg,var(--blue),var(--blue2));
    color:#fff;
    font-weight:900;
    font-size:15px;
    cursor:pointer;
}

.table-wrap{
    overflow-x:auto;
    border:1px solid var(--line);
    border-radius:22px;
}

table{
    width:100%;
    border-collapse:collapse;
    background:#fff;
}

th{
    text-align:left;
    padding:15px;
    background:#f8fbff;
    border-bottom:1px solid var(--line);
    color:var(--muted);
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.7px;
}

td{
    padding:15px;
    border-bottom:1px solid #eef2ff;
    font-size:14px;
    font-weight:700;
}

tr:last-child td{
    border-bottom:none;
}

.status{
    display:inline-flex;
    padding:7px 11px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
}

.status-waiting,
.status-pending,
.status-scheduled{
    background:var(--yellow-soft);
    color:#92400e;
}

.status-checked{
    background:#dbeafe;
    color:#1d4ed8;
}

.status-completed{
    background:var(--green-soft);
    color:#166534;
}

.status-other{
    background:#e2e8f0;
    color:#475569;
}

.action-btn{
    border:none;
    border-radius:12px;
    background:var(--blue);
    color:#fff;
    font-size:12px;
    font-weight:900;
    padding:9px 12px;
    cursor:pointer;
}

.full-card{
    margin-bottom:20px;
}

@media(max-width:1200px){
    .app{
        grid-template-columns:1fr;
    }

    .hero,
    .workspace{
        grid-template-columns:1fr;
    }

    .stats{
        grid-template-columns:1fr 1fr;
    }
}

@media(max-width:700px){
    .main{
        padding:18px;
    }

    .topbar{
        flex-direction:column;
        align-items:flex-start;
    }

    .hero-main h2{
        font-size:34px;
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
        <div class="brand">
            <h1>QueueSmart</h1>
            <p>Clinic Staff Portal</p>
        </div>

        <div class="staff-profile">
            <div class="avatar"><?php echo e(strtoupper(substr($fullName, 0, 1))); ?></div>
            <strong><?php echo e($fullName); ?></strong>
            <span><?php echo e($email ?: 'No email available'); ?></span>
            <span>Clinic Staff / Receptionist</span>
        </div>

        <div class="nav-title">Front Desk Menu</div>

        <nav class="nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="checkin.php">Patient Check-In</a>
            <a href="queue.php">Queue Management</a>
            <a href="appointment_validation.php">Appointment Validation</a>
            <a href="patient_records.php">Patient Records</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>

        <div class="sidebar-footer">
            Front desk operations for check-ins, validation, queue monitoring, and basic patient records.
        </div>
    </aside>

    <main class="main">

        <div class="topbar">
            <div class="page-pill">Clinic Staff / Receptionist</div>
        </div>

        <section class="hero">
            <div class="hero-main">
                <div class="tag">Front Desk Control Center</div>
                <h2>Manage patient flow with a faster, cleaner reception dashboard.</h2>
                <p>
                    Register walk-in patients, validate scheduled appointments, monitor today’s queue,
                    and access recent appointment records from one professional workspace.
                </p>
            </div>

            <div class="hero-side">
                <span>Today’s Queue</span>
                <strong><?php echo e($totalQueue); ?></strong>
                <p>Active queue records for today, including waiting and checked-in patients.</p>
            </div>
        </section>

        <section class="stats">
            <div class="stat">
                <span>Total Queue Today</span>
                <strong><?php echo e($totalQueue); ?></strong>
                <p>Patients listed today.</p>
            </div>

            <div class="stat">
                <span>Waiting</span>
                <strong><?php echo e($waitingCount); ?></strong>
                <p>Pending service.</p>
            </div>

            <div class="stat">
                <span>Checked In</span>
                <strong><?php echo e($checkedInCount); ?></strong>
                <p>Validated arrivals.</p>
            </div>

            <div class="stat">
                <span>Completed</span>
                <strong><?php echo e($completedCount); ?></strong>
                <p>Finished visits.</p>
            </div>
        </section>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo e($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

    </main>
</div>
</body>
</html>