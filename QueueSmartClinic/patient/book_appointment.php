<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$userId = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id']);
$fullName = $_SESSION['patient_name'] ?? $_SESSION['full_name'] ?? 'User';

$patient_name = $_SESSION['patient_name'] ?? $_SESSION['full_name'] ?? 'Patient';
$patient_email = $_SESSION['patient_email'] ?? $_SESSION['email'] ?? '';

$active = 'book';
$canQueue = false;

$message = '';
$error = '';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

try {
    $queueCheck = $conn->prepare("
        SELECT id
        FROM appointments
        WHERE user_id = ?
          AND status IN ('Pending', 'Approved', 'Checked In', 'Scheduled')
        LIMIT 1
    ");
    $queueCheck->execute([$userId]);
    $canQueue = (bool)$queueCheck->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $canQueue = false;
}

try {
    $servicesStmt = $conn->query("
        SELECT id, service_name
        FROM services
        WHERE status = 'active'
        ORDER BY service_name ASC
    ");
    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
    $error = 'Failed to load services: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $appointmentTime = trim($_POST['appointment_time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($serviceId <= 0 || $appointmentDate === '' || $appointmentTime === '') {
        $error = 'Please fill in all required fields.';
    } elseif ($appointmentDate < date('Y-m-d')) {
        $error = 'You cannot book an appointment in the past.';
    } else {
        try {
            $serviceCheck = $conn->prepare("
                SELECT id, service_name
                FROM services
                WHERE id = :service_id AND status = 'active'
                LIMIT 1
            ");
            $serviceCheck->execute([':service_id' => $serviceId]);
            $validService = $serviceCheck->fetch(PDO::FETCH_ASSOC);

            if (!$validService) {
                $error = 'Selected service is invalid.';
            } else {
                $checkStmt = $conn->prepare("
                    SELECT id
                    FROM appointments
                    WHERE user_id = :user_id
                      AND appointment_date = :appointment_date
                      AND appointment_time = :appointment_time
                      AND status NOT IN ('Cancelled', 'Completed')
                    LIMIT 1
                ");
                $checkStmt->execute([
                    ':user_id' => $userId,
                    ':appointment_date' => $appointmentDate,
                    ':appointment_time' => $appointmentTime
                ]);
                $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $error = 'You already have an appointment at this date and time.';
                } else {
                    $queueStmt = $conn->prepare("
                        SELECT COUNT(*)
                        FROM appointments
                        WHERE appointment_date = :appointment_date
                    ");
                    $queueStmt->execute([':appointment_date' => $appointmentDate]);
                    $queueNumber = ((int) $queueStmt->fetchColumn()) + 1;

                    $insertStmt = $conn->prepare("
                        INSERT INTO appointments (
                            user_id,
                            service,
                            service_id,
                            service_name,
                            appointment_date,
                            appointment_time,
                            status,
                            notes,
                            queue_number
                        ) VALUES (
                            :user_id,
                            :service,
                            :service_id,
                            :service_name,
                            :appointment_date,
                            :appointment_time,
                            'Pending',
                            :notes,
                            :queue_number
                        )
                    ");

                    $insertStmt->execute([
                        ':user_id' => $userId,
                        ':service' => $validService['service_name'],
                        ':service_id' => $serviceId,
                        ':service_name' => $validService['service_name'],
                        ':appointment_date' => $appointmentDate,
                        ':appointment_time' => $appointmentTime,
                        ':notes' => $notes,
                        ':queue_number' => $queueNumber
                    ]);

                    $message = 'Appointment booked successfully. Your queue number is ' . $queueNumber . '.';
                    $canQueue = true;
                    $_POST = [];
                }
            }
        } catch (PDOException $e) {
            $error = 'Failed to submit appointment: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Appointment | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

:root{
    --bg:#f5f8fc;
    --panel:#ffffff;
    --panel-2:#f8fbff;
    --text:#0f172a;
    --muted:#64748b;
    --border:#dbe7f3;
    --navy:#1e293b;
    --blue:#2c8db0;
    --blue-soft:#eaf6fb;
    --blue-border:#bfddea;
    --green:#16a34a;
    --red:#dc2626;
    --primary:#2563eb;
    --primary2:#3b82f6;
    --shadow:0 12px 30px rgba(15,23,42,0.06);
}

body{
    background:var(--bg);
    color:var(--text);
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

/* SIDEBAR SAME AS DASHBOARD */
.sidebar{
    position:relative;
    z-index:1000;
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
    background:linear-gradient(135deg,var(--primary),var(--primary2));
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
    z-index:1001;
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
    z-index:1002;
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
    background:linear-gradient(135deg,var(--primary),var(--primary2));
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

/* ORIGINAL BOOK APPOINTMENT UI */
.container{
    width:min(1180px, calc(100% - 36px));
    margin:28px auto;
}

.topbar{
    background:var(--navy);
    color:#fff;
    border-radius:28px;
    padding:26px 28px;
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:20px;
    flex-wrap:wrap;
    box-shadow:var(--shadow);
    margin-bottom:20px;
}

.topbar-left .eyebrow{
    display:inline-block;
    padding:8px 14px;
    border-radius:999px;
    background:rgba(255,255,255,0.10);
    color:#d8e4ef;
    font-size:12px;
    font-weight:800;
    letter-spacing:.8px;
    text-transform:uppercase;
    margin-bottom:14px;
}

.topbar-left h1{
    font-size:38px;
    line-height:1.05;
    font-weight:900;
    letter-spacing:-1.4px;
    margin-bottom:10px;
}

.topbar-left p{
    color:#c7d2de;
    font-size:15px;
    line-height:1.8;
    max-width:700px;
}

.topbar-right{
    min-width:260px;
    max-width:320px;
    width:100%;
    background:rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.10);
    border-radius:20px;
    padding:18px;
}

.topbar-right h3{
    font-size:16px;
    font-weight:800;
    margin-bottom:12px;
}

.mini-note{
    font-size:13px;
    color:#dbe7f1;
    line-height:1.8;
}

.actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin:18px 0 22px;
}

.btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:46px;
    padding:12px 18px;
    border-radius:14px;
    font-size:14px;
    font-weight:800;
    border:1px solid transparent;
    transition:0.2s ease;
    cursor:pointer;
}

.btn:hover{
    transform:translateY(-1px);
}

.btn-secondary{
    background:#fff;
    color:var(--navy);
    border-color:var(--border);
}

.alert{
    padding:14px 16px;
    border-radius:16px;
    font-size:13px;
    margin-bottom:18px;
    border:1px solid transparent;
    box-shadow:var(--shadow);
}

.alert-success{
    background:#ecfdf3;
    color:var(--green);
    border-color:rgba(22,163,74,0.15);
}

.alert-error{
    background:#fef2f2;
    color:var(--red);
    border-color:rgba(220,38,38,0.15);
}

.grid{
    display:grid;
    grid-template-columns:1.1fr 0.9fr;
    gap:20px;
}

.card{
    background:var(--panel);
    border:1px solid var(--border);
    border-radius:28px;
    padding:24px;
    box-shadow:var(--shadow);
}

.card-head h2{
    font-size:26px;
    font-weight:900;
    letter-spacing:-0.8px;
    margin-bottom:6px;
    color:var(--navy);
}

.card-head p{
    font-size:14px;
    color:var(--muted);
    margin-bottom:18px;
}

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.form-group{
    margin-bottom:16px;
}

.form-group.full{
    grid-column:1 / -1;
}

label{
    display:block;
    font-size:13px;
    font-weight:800;
    margin-bottom:8px;
    color:var(--navy);
}

input, select, textarea{
    width:100%;
    padding:15px 16px;
    border-radius:16px;
    border:1px solid var(--border);
    background:var(--panel-2);
    outline:none;
    font-size:14px;
    color:var(--text);
    transition:0.2s ease;
}

textarea{
    min-height:130px;
    resize:vertical;
}

input:focus, select:focus, textarea:focus{
    border-color:var(--blue-border);
    box-shadow:0 0 0 4px rgba(44,141,176,0.10);
    background:#fff;
}

.submit-wrap{
    margin-top:8px;
}

.submit-btn{
    width:100%;
    min-height:52px;
    border:none;
    border-radius:16px;
    background:var(--blue);
    color:#fff;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    transition:0.2s ease;
}

.submit-btn:hover{
    transform:translateY(-1px);
}

.side-stack{
    display:grid;
    gap:20px;
}

.info-card{
    background:var(--panel);
    border:1px solid var(--border);
    border-radius:24px;
    padding:20px;
    box-shadow:var(--shadow);
}

.info-card h3{
    font-size:18px;
    font-weight:900;
    color:var(--navy);
    margin-bottom:10px;
}

.info-card p{
    font-size:13px;
    color:var(--muted);
    line-height:1.8;
}

.mini-grid{
    display:grid;
    gap:12px;
    margin-top:14px;
}

.mini-box{
    background:var(--panel-2);
    border:1px solid var(--border);
    border-radius:16px;
    padding:14px;
}

.mini-box span{
    display:block;
    font-size:11px;
    color:var(--muted);
    text-transform:uppercase;
    letter-spacing:.5px;
    font-weight:800;
    margin-bottom:6px;
}

.mini-box strong{
    font-size:15px;
    color:var(--navy);
    font-weight:800;
}

@media (max-width: 980px){
    .grid{
        grid-template-columns:1fr;
    }

    .form-grid{
        grid-template-columns:1fr;
    }
}

@media (max-width: 900px){
    .app{
        grid-template-columns:1fr;
    }

    main{
    position:relative;
    z-index:1;
}

    .sidebar{
        padding:20px 16px;
    }
}

@media (max-width: 760px){
    .container{
        width:min(100% - 20px, 100%);
    }

    .topbar{
        padding:22px 18px;
        border-radius:22px;
    }

    .topbar-left h1{
        font-size:30px;
    }

    .actions .btn{
        flex:1 1 calc(50% - 10px);
    }
}
</style>
</head>

<body>
<div class="app">

<?php include 'sidebar.php'; ?>

<main>
<div class="container">

    <section class="topbar">
        <div class="topbar-left">
            <div class="eyebrow">Appointment Booking</div>
            <h1>Hello, <?php echo e($fullName); ?>.</h1>
            <p>
                Schedule your clinic visit by choosing a service, date, and time. Your request will be saved and reviewed through the patient appointment system.
            </p>

        </div>

        <div class="topbar-right">
            <h3>Booking Reminder</h3>
            <div class="mini-note">
                Make sure your selected date and time are correct before submitting. Your appointment request will be marked as pending until confirmed.
            </div>
        </div>
    </section>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo e($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <section class="grid">
        <div class="card">
            <div class="card-head">
                <h2>Book Appointment</h2>
                <p>Complete the form below to submit a new appointment request.</p>
            </div>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="service_id">Select Service</label>
                        <select id="service_id" name="service_id" required>
                            <option value="">Choose a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo (int)$service['id']; ?>" <?php echo (isset($_POST['service_id']) && (int)$_POST['service_id'] === (int)$service['id']) ? 'selected' : ''; ?>>
                                    <?php echo e($service['service_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="appointment_date">Appointment Date</label>
                        <input
                            type="date"
                            id="appointment_date"
                            name="appointment_date"
                            min="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo e($_POST['appointment_date'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="appointment_time">Appointment Time</label>
                        <input
                            type="time"
                            id="appointment_time"
                            name="appointment_time"
                            value="<?php echo e($_POST['appointment_time'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group full">
                        <label for="notes">Notes (Optional)</label>
                        <textarea
                            id="notes"
                            name="notes"
                            placeholder="Add any additional details for the clinic..."
                        ><?php echo e($_POST['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="submit-wrap">
                    <button type="submit" class="submit-btn">Submit Appointment</button>
                </div>
            </form>
        </div>

        <div class="side-stack">
            <div class="info-card">
                <h3>Before You Submit</h3>
                <p>
                    Review your selected service and preferred schedule carefully. Once submitted, your appointment will be recorded as a pending request.
                </p>

                <div class="mini-grid">
                    <div class="mini-box">
                        <span>Status After Booking</span>
                        <strong>Pending</strong>
                    </div>

                    <div class="mini-box">
                        <span>Manage Later In</span>
                        <strong>My Appointments</strong>
                    </div>

                    <div class="mini-box">
                        <span>Queue Number</span>
                        <strong>Auto-generated after booking</strong>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h3>Helpful Note</h3>
                <p>
                    If you need to change your request later, you can open the My Appointments page to cancel or reschedule any active appointment.
                </p>
            </div>
        </div>
    </section>

</div>
</main>

</div>
</body>
</html>