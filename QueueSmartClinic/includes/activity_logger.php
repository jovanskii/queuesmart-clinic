<?php
function logActivity($pdo, $userId, $activity) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, activity)
            VALUES (?, ?)
        ");
        $stmt->execute([$userId, $activity]);
    } catch (Exception $e) {
        // optional: error_log($e->getMessage());
    }
}