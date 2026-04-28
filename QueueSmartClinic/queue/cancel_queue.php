<?php
require_once __DIR__ . '/../config/init.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$userId = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        UPDATE queue_entries
        SET status = 'CANCELLED'
        WHERE id IN (
            SELECT qe.id
            FROM queue_entries qe
            JOIN appointments a ON qe.appointment_id = a.id
            WHERE a.user_id = ?
            AND UPPER(qe.status) IN ('WAITING', 'SERVING', 'ACTIVE')
        )
    ");

    $stmt->execute([$userId]);

    $_SESSION['appointment_success'] = "Your active queue has been cancelled successfully.";
    header('Location: my_queue.php');
    exit();

} catch (PDOException $e) {
    $_SESSION['appointment_error'] = "Error cancelling queue: " . $e->getMessage();
    header('Location: my_queue.php');
    exit();
}