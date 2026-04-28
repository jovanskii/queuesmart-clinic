<?php
session_start();
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$patient_id = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id']);
$appointment_id = (int) ($_GET['id'] ?? 0);

if ($appointment_id <= 0) {
    $_SESSION['error'] = 'Invalid appointment.';
    header('Location: my_appointments.php?view=records');
    exit();
}

$stmt = $pdo->prepare("
    UPDATE appointments
    SET status = 'Cancelled'
    WHERE id = ?
      AND user_id = ?
      AND status IN ('Pending', 'Approved', 'pending', 'approved')
");
$stmt->execute([$appointment_id, $patient_id]);

$_SESSION['success'] = 'Appointment cancelled successfully.';
header('Location: my_appointments.php?view=records');
exit();