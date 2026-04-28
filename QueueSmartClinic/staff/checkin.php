<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'receptionist') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new SQLite3(__DIR__ . '/../database.sqlite');

$fullName = $_SESSION['full_name'] ?? 'Receptionist User';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                user_id,
                service,
                service_name,
                appointment_date,
                appointment_time,
                status,
                notes,
                queue_number
            ) VALUES (
                0,
                :service,
                :service_name,
                :date,
                :time,
                'Waiting',
                :notes,
                :queue_number
            )
        ");

        $stmt->bindValue(':service', $serviceName, SQLITE3_TEXT);
        $stmt->bindValue(':service_name', $serviceName, SQLITE3_TEXT);
        $stmt->bindValue(':date', $today, SQLITE3_TEXT);
        $stmt->bindValue(':time', date('H:i'), SQLITE3_TEXT);
        $stmt->bindValue(':notes', 'Walk-in Patient: ' . $patientName . ' | ' . $notes, SQLITE3_TEXT);
        $stmt->bindValue(':queue_number', $queueNumber, SQLITE3_INTEGER);
        $stmt->execute();

        $message = 'Patient checked in successfully. Queue number: ' . $queueNumber;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Patient Check-In | QueueSmart Clinic</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

body{
    min-height:100vh;
    background:linear-gradient(180deg,#eef4ff,#f8fbff);
    color:#0f172a;
}

.app{
    display:grid;
    grid-template-columns:310px 1fr;
    min-height:100vh;
}

.sidebar{
    background:linear-gradient(180deg,#0f172a,#1e293b);
    color:white;
    padding:28px 22px;
    display:flex;
    flex-direction:column;
    gap:24px;
}

.brand h1{
    font-size:34px;
    font-weight:900;
    letter-spacing:-1.8px;
}

.brand p{
    color:#cbd5e1;
    margin-top:8px;
}

.profile{
    padding:18px;
    border-radius:24px;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.10);
}

.avatar{
    width:58px;
    height:58px;
    border-radius:18px;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    font-weight:900;
    margin-bottom:14px;
}

.profile strong,
.profile span{
    display:block;
}

.profile span{
    color:#cbd5e1;
    font-size:13px;
    margin-top:5px;
}

.nav-title{
    color:#94a3b8;
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:1.4px;
    padding:0 10px;
}

.nav{
    display:grid;
    gap:10px;
}

.nav a{
    text-decoration:none;
    color:#e2e8f0;
    padding:14px 16px;
    border-radius:18px;
    font-weight:800;
}

.nav a.active{
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:white;
}

.nav a:hover{
    background:rgba(255,255,255,.08);
}

.sidebar-footer{
    margin-top:auto;
    color:#94a3b8;
    font-size:12px;
    line-height:1.7;
    padding:12px 10px 0;
}

.main{
    padding:34px;
}

.hero{
    background:linear-gradient(135deg,#111827,#1e293b);
    color:white;
    border-radius:34px;
    padding:34px;
    margin-bottom:24px;
    box-shadow:0 20px 55px rgba(15,23,42,.10);
}

.hero span{
    display:inline-flex;
    padding:9px 14px;
    border-radius:999px;
    background:rgba(255,255,255,.10);
    font-size:12px;
    font-weight:900;
    letter-spacing:.8px;
    text-transform:uppercase;
    margin-bottom:18px;
}

.hero h1{
    font-size:44px;
    line-height:1.05;
    font-weight:900;
    margin-bottom:14px;
}

.hero p{
    color:#cbd5e1;
    line-height:1.8;
    max-width:760px;
}

.card{
    background:white;
    border:1px solid #dbe7f3;
    border-radius:30px;
    padding:28px;
    max-width:760px;
    box-shadow:0 16px 40px rgba(15,23,42,.08);
}

.card h2{
    font-size:28px;
    font-weight:900;
    margin-bottom:8px;
}

.card p{
    color:#64748b;
    line-height:1.7;
    margin-bottom:22px;
}

.alert{
    padding:15px 16px;
    border-radius:16px;
    margin-bottom:16px;
    font-size:14px;
    font-weight:800;
}

.alert-success{
    background:#dcfce7;
    color:#166534;
    border:1px solid #bbf7d0;
}

.alert-error{
    background:#fee2e2;
    color:#991b1b;
    border:1px solid #fecaca;
}

.form-group{
    margin-bottom:16px;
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
    border:1px solid #dbe7f3;
    background:#f8fbff;
    border-radius:16px;
    padding:15px;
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
    background:white;
    box-shadow:0 0 0 4px rgba(37,99,235,.10);
}

button{
    width:100%;
    min-height:54px;
    border:none;
    border-radius:16px;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:white;
    font-size:15px;
    font-weight:900;
    cursor:pointer;
}

@media(max-width:900px){
    .app{
        grid-template-columns:1fr;
    }

    .main{
        padding:20px;
    }

    .hero h1{
        font-size:34px;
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

    <div class="profile">
        <div class="avatar"><?php echo e(strtoupper(substr($fullName, 0, 1))); ?></div>
        <strong><?php echo e($fullName); ?></strong>
        <span><?php echo e($email); ?></span>
        <span>Clinic Staff / Receptionist</span>
    </div>

    <div class="nav-title">Front Desk Menu</div>

    <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="checkin.php" class="active">Patient Check-In</a>
        <a href="queue.php">Queue Management</a>
        <a href="appointment_validation.php">Appointment Validation</a>
        <a href="patient_records.php">Patient Records</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>

    <div class="sidebar-footer">
        Register walk-in patients and assign queue numbers.
    </div>
</aside>

<main class="main">
    <section class="hero">
        <span>2.1 Patient Check-In System</span>
        <h1>Register walk-in patients and assign queue numbers.</h1>
        <p>
            This page helps clinic staff maintain an organized patient flow by checking in walk-in patients
            and automatically assigning them a queue number for today.
        </p>
    </section>

    <section class="card">
        <h2>Walk-In Patient Check-In</h2>
        <p>Fill out the details below to create a queue record for the patient.</p>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo e($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Patient Name</label>
                <input type="text" name="patient_name" placeholder="Enter patient full name" required>
            </div>

            <div class="form-group">
                <label>Service</label>
                <input type="text" name="service_name" placeholder="Example: General Checkup" required>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" placeholder="Optional notes"></textarea>
            </div>

            <button type="submit">Check In Patient</button>
        </form>
    </section>
</main>

</div>
</body>
</html>