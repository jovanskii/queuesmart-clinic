<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$userId = $_SESSION['user_id'];

try {
    // Hanapin ang today's approved appointment ng current user
    $apptStmt = $conn->prepare("
        SELECT id
        FROM appointments
        WHERE user_id = :user_id
          AND appointment_date = date('now')
          AND status IN ('approved', 'pending')
        ORDER BY id DESC
        LIMIT 1
    ");
    $apptStmt->execute([':user_id' => $userId]);
    $appointment = $apptStmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        die('No appointment found for today.');
    }

    $appointmentId = $appointment['id'];

    // Check if already checked in today
    $existingStmt = $conn->prepare("
        SELECT id, queue_number
        FROM queue_entries
        WHERE appointment_id = :appointment_id
          AND date(queue_date) = date('now')
        LIMIT 1
    ");
    $existingStmt->execute([':appointment_id' => $appointmentId]);
    $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        header('Location: queue_status.php');
        exit();
    }

    // Get latest queue number today
    $lastStmt = $conn->query("
        SELECT queue_number
        FROM queue_entries
        WHERE date(queue_date) = date('now')
        ORDER BY id DESC
        LIMIT 1
    ");
    $lastQueue = $lastStmt->fetch(PDO::FETCH_ASSOC);

    if ($lastQueue && !empty($lastQueue['queue_number'])) {
        $nextQueue = ((int)$lastQueue['queue_number']) + 1;
    } else {
        $nextQueue = 1;
    }

    // Insert into queue_entries
    $insertStmt = $conn->prepare("
        INSERT INTO queue_entries (
            appointment_id,
            queue_number,
            queue_date,
            status,
            checked_in_at
        ) VALUES (
            :appointment_id,
            :queue_number,
            date('now'),
            'waiting',
            datetime('now')
        )
    ");
    $insertStmt->execute([
        ':appointment_id' => $appointmentId,
        ':queue_number' => $nextQueue
    ]);

    // Optional: update appointment status
    $updateStmt = $conn->prepare("
        UPDATE appointments
        SET status = 'checked_in'
        WHERE id = :appointment_id
    ");
    $updateStmt->execute([':appointment_id' => $appointmentId]);

    header("Location: queue.php");
    exit();

} catch (PDOException $e) {
    die("Check-in failed: " . $e->getMessage());
}
?>