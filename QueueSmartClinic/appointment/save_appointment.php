<?php
require_once __DIR__ . '/../config/init.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book.php');
    exit();
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$fullName = trim($_SESSION['fullname'] ?? 'Patient');

$service  = trim($_POST['service'] ?? '');
$date     = trim($_POST['appointment_date'] ?? '');
$time     = trim($_POST['appointment_time'] ?? '');
$provider = trim($_POST['provider_name'] ?? '');
$contact  = trim($_POST['emergency_contact'] ?? '');
$notes    = trim($_POST['notes'] ?? '');

if ($service === '' || $date === '' || $time === '') {
    $_SESSION['appointment_error'] = "Please fill all required fields.";
    header('Location: book.php');
    exit();
}

try {
    /*
    |--------------------------------------------------------------------------
    | CHECK IF USER ALREADY HAS AN ACTIVE QUEUE
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM queue_entries qe
        JOIN appointments a ON qe.appointment_id = a.id
        WHERE a.user_id = ?
        AND UPPER(qe.status) IN ('WAITING', 'SERVING', 'ACTIVE')
    ");

    $stmt->execute([$userId]);
    $existingActiveQueue = (int)$stmt->fetchColumn();

    if ($existingActiveQueue > 0) {
        $_SESSION['appointment_error'] = "You already have an active appointment or queue.";
        header('Location: book.php');
        exit();
    }

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | SAVE APPOINTMENT
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        INSERT INTO appointments
        (user_id, service, appointment_date, appointment_time, provider_name, emergency_contact, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        $service,
        $date,
        $time,
        $provider,
        $contact,
        $notes
    ]);

    $appointmentId = (int)$pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | GET ACTIVE QUEUE COUNT
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM queue_entries
        WHERE UPPER(status) IN ('WAITING', 'SERVING', 'ACTIVE')
    ");
    $activeCount = (int)$stmt->fetchColumn();

    $positionNo = $activeCount + 1;

    /*
    |--------------------------------------------------------------------------
    | GENERATE QUEUE NUMBER
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->query("SELECT COUNT(*) FROM queue_entries");
    $totalQueueCount = (int)$stmt->fetchColumn();

    $queueSequence = $totalQueueCount + 1;
    $queueNumber = 'A-' . str_pad((string)$queueSequence, 3, '0', STR_PAD_LEFT);

    /*
    |--------------------------------------------------------------------------
    | COMPUTE ETA
    |--------------------------------------------------------------------------
    */
    $etaMinutes = max(0, ($positionNo - 1) * 5);

    /*
    |--------------------------------------------------------------------------
    | CREATE QUEUE ENTRY
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        INSERT INTO queue_entries
        (appointment_id, patient_name, queue_number, status, position_no, eta_minutes, is_walkin)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $appointmentId,
        $fullName,
        $queueNumber,
        'WAITING',
        $positionNo,
        $etaMinutes,
        0
    ]);

    $pdo->commit();

    $_SESSION['appointment_success'] = "Appointment booked successfully! Your queue number is {$queueNumber}.";
    header('Location: ../queue/my_queue.php');
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['appointment_error'] = "Error saving appointment: " . $e->getMessage();
    header('Location: book.php');
    exit();
}