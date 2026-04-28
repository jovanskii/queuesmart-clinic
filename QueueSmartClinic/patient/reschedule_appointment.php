<?php
session_start();
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$patient_id = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id']);
$appointment_id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($appointment_id <= 0) {
    $_SESSION['error'] = 'Invalid appointment.';
    header('Location: my_appointments.php?view=records');
    exit();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');

    if ($appointment_date === '' || $appointment_time === '') {
        $_SESSION['error'] = 'Please fill in the new schedule.';
        header('Location: reschedule_appointment.php?id=' . $appointment_id);
        exit();
    }

    $stmt = $pdo->prepare("
        UPDATE appointments
        SET appointment_date = ?, appointment_time = ?, status = 'Pending'
        WHERE id = ?
          AND user_id = ?
          AND status IN ('Pending', 'Approved', 'pending', 'approved')
    ");
    $stmt->execute([$appointment_date, $appointment_time, $appointment_id, $patient_id]);

    $_SESSION['success'] = 'Appointment rescheduled successfully.';
    header('Location: my_appointments.php?view=records');
    exit();
}

$stmt = $pdo->prepare("
    SELECT *
    FROM appointments
    WHERE id = ?
      AND user_id = ?
      AND status IN ('Pending', 'Approved', 'pending', 'approved')
    LIMIT 1
");
$stmt->execute([$appointment_id, $patient_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    $_SESSION['error'] = 'Appointment not found or cannot be rescheduled.';
    header('Location: my_appointments.php?view=records');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reschedule Appointment | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif;}
body{background:#f8fafc;color:#0f172a;padding:40px;}
.wrapper{max-width:650px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:24px;padding:28px;box-shadow:0 10px 30px rgba(15,23,42,0.05);}
h1{font-size:28px;margin-bottom:10px;}
p{color:#64748b;margin-bottom:22px;line-height:1.7;}
.form-group{margin-bottom:18px;}
label{display:block;margin-bottom:8px;font-weight:600;font-size:14px;}
input{width:100%;padding:14px 16px;border:1px solid #dbeafe;border-radius:14px;font-size:14px;outline:none;}
.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:10px;}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:13px 18px;border-radius:14px;text-decoration:none;font-weight:700;font-size:14px;border:1px solid transparent;cursor:pointer;}
.btn-primary{background:#2563eb;color:#fff;}
.btn-secondary{background:#fff;color:#0f172a;border-color:#e2e8f0;}
</style>
</head>
<body>
<div class="wrapper">
    <h1>Reschedule Appointment</h1>
    <p>Update your appointment date and time below.</p>

    <form method="POST">
        <input type="hidden" name="id" value="<?php echo (int)$appointment['id']; ?>">

        <div class="form-group">
            <label>Service</label>
            <input type="text" value="<?php echo e($appointment['service_name'] ?? ''); ?>" readonly>
        </div>

        <div class="form-group">
            <label>New Appointment Date</label>
            <input type="date" name="appointment_date" value="<?php echo e($appointment['appointment_date'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>New Appointment Time</label>
            <input type="time" name="appointment_time" value="<?php echo e($appointment['appointment_time'] ?? ''); ?>" required>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="my_appointments.php?view=records" class="btn btn-secondary">Back</a>
        </div>
    </form>
</div>
</body>
</html>