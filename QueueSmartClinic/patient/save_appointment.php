<?php
session_start();
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$patient_id = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book_appointment.php');
    exit();
}

$service_name = trim($_POST['service_name'] ?? '');
$appointment_date = trim($_POST['appointment_date'] ?? '');
$appointment_time = trim($_POST['appointment_time'] ?? '');

if ($service_name === '' || $appointment_date === '' || $appointment_time === '') {
    $_SESSION['error'] = 'Please fill in all required fields.';
    header('Location: book_appointment.php');
    exit();
}

/*
|--------------------------------------------------------------------------
| One active booking only
|--------------------------------------------------------------------------
*/
$checkStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE user_id = ?
      AND status IN ('Pending', 'Approved', 'Checked In', 'pending', 'approved', 'checked in')
");
$checkStmt->execute([$patient_id]);
$activeCount = (int) $checkStmt->fetchColumn();

if ($activeCount > 0) {
    $_SESSION['error'] = 'You already have an active appointment. Please reschedule or cancel your current booking first.';
    header('Location: my_appointments.php?view=records');
    exit();
}

/*
|--------------------------------------------------------------------------
| Save new appointment
|--------------------------------------------------------------------------
*/
$insertStmt = $pdo->prepare("
    INSERT INTO appointments (user_id, service_name, appointment_date, appointment_time, status)
    VALUES (?, ?, ?, ?, ?)
");
$insertStmt->execute([
    $patient_id,
    $service_name,
    $appointment_date,
    $appointment_time,
    'Pending'
]);

$_SESSION['success'] = 'Appointment booked successfully.';
header('Location: my_appointments.php?view=records');
exit();