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

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate_appointment'])) {
    $id = (int)($_POST['appointment_id'] ?? 0);

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE appointments SET status = 'Checked In' WHERE id = :id");
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $stmt->execute();
        $message = 'Appointment validated successfully.';
    }
}

$today = date('Y-m-d');

$appointments = $db->query("
    SELECT *
    FROM appointments
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('pending','approved','scheduled')
    ORDER BY appointment_time ASC
");
?>
<!DOCTYPE html>
<html>
<head>
<title>Appointment Validation | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
body{margin:0;font-family:Inter,sans-serif;background:#eef4ff;color:#0f172a}
.app{display:grid;grid-template-columns:310px 1fr;min-height:100vh}
.sidebar{background:linear-gradient(180deg,#0f172a,#1e293b);color:white;padding:28px 22px}
.brand h1{font-size:34px;margin:0;font-weight:900}
.brand p{color:#cbd5e1}
.profile{margin:28px 0;padding:18px;border-radius:24px;background:rgba(255,255,255,.08)}
.profile strong,.profile span{display:block;margin-top:6px}
.profile span{color:#cbd5e1;font-size:13px}
.nav{display:grid;gap:10px}
.nav a{padding:14px 16px;border-radius:18px;color:#e2e8f0;text-decoration:none;font-weight:800}
.nav a.active{background:linear-gradient(135deg,#2563eb,#0ea5e9);color:white}
.main{padding:32px}
h1{font-size:42px;margin-bottom:10px}
p{color:#64748b}
.card{background:white;border:1px solid #dbe7f3;border-radius:30px;padding:26px;box-shadow:0 16px 40px rgba(15,23,42,.08)}
table{width:100%;border-collapse:collapse}
th,td{padding:16px;border-bottom:1px solid #e5edf7;text-align:left}
th{color:#64748b;font-size:12px;text-transform:uppercase}
button{padding:10px 14px;border:0;border-radius:12px;background:#2563eb;color:white;font-weight:900;cursor:pointer}
.alert{background:#dcfce7;color:#166534;padding:15px;border-radius:16px;margin-bottom:16px;font-weight:800}
</style>
</head>
<body>
<div class="app">
<aside class="sidebar">
    <div class="brand"><h1>QueueSmart</h1><p>Clinic Staff Portal</p></div>
    <div class="profile">
        <strong><?php echo e($fullName); ?></strong>
        <span><?php echo e($email); ?></span>
        <span>Clinic Staff / Receptionist</span>
    </div>
    <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="checkin.php">Patient Check-In</a>
        <a href="queue.php">Queue Management</a>
        <a href="appointment_validation.php" class="active">Appointment Validation</a>
        <a href="patient_records.php">Patient Records</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</aside>

<main class="main">
    <h1>Appointment Validation</h1>
    <p>Confirm scheduled appointments upon arrival.</p>

    <div class="card">
        <?php if ($message): ?><div class="alert"><?php echo e($message); ?></div><?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Queue #</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php $hasRows = false; ?>
            <?php while ($row = $appointments->fetchArray(SQLITE3_ASSOC)): $hasRows = true; ?>
                <tr>
                    <td><?php echo e($row['queue_number'] ?? 'N/A'); ?></td>
                    <td><?php echo e($row['service_name'] ?? $row['service'] ?? 'N/A'); ?></td>
                    <td><?php echo e($row['appointment_date'] ?? 'N/A'); ?></td>
                    <td><?php echo e($row['appointment_time'] ?? 'N/A'); ?></td>
                    <td><?php echo e($row['status'] ?? 'N/A'); ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="appointment_id" value="<?php echo (int)$row['id']; ?>">
                            <button type="submit" name="validate_appointment">Validate</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

            <?php if (!$hasRows): ?>
                <tr><td colspan="6">No scheduled appointments to validate today.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</div>
</body>
</html>