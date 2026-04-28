<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_appointments.php?error=Invalid appointment ID");
    exit();
}

$appointment_id = (int) $_GET['id'];

// check if appointment belongs to logged-in user
$stmt = $pdo->prepare("
    SELECT id, status
    FROM appointments
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
$stmt->execute([$appointment_id, $user_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header("Location: my_appointments.php?error=Appointment not found");
    exit();
}

// optional: prevent cancelling already done/cancelled appointments
$currentStatus = strtoupper((string)$appointment['status']);
if ($currentStatus === 'DONE') {
    header("Location: my_appointments.php?error=Completed appointments cannot be cancelled");
    exit();
}

if ($currentStatus === 'CANCELLED') {
    header("Location: my_appointments.php?error=Appointment is already cancelled");
    exit();
}

// cancel appointment
$update = $pdo->prepare("
    UPDATE appointments
    SET status = 'CANCELLED'
    WHERE id = ? AND user_id = ?
");
$update->execute([$appointment_id, $user_id]);

header("Location: my_appointments.php?success=Appointment cancelled successfully");
exit();
?>