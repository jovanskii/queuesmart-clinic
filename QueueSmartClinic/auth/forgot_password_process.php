<?php
session_start();
include '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $contact = trim($_POST['contact']);

    if (empty($contact)) {
        header("Location: forgot_password.php?error=1");
        exit;
    }

    $sql = "SELECT * FROM users WHERE email = :contact OR mobile_number = :contact LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['contact' => $contact]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $otp = rand(100000, 999999);

        $_SESSION['reset_otp'] = (string)$otp;
        $_SESSION['reset_contact'] = $contact;
        $_SESSION['reset_user_id'] = $user['id'];

        // TEMPORARY: testing only
        $_SESSION['debug_otp'] = $otp;

        header("Location: verify_otp.php");
        exit;
    } else {
        header("Location: forgot_password.php?error=1");
        exit;
    }
}
?>