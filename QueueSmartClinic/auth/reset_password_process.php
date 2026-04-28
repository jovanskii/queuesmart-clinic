<?php
session_start();
include '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (
        !isset($_SESSION['otp_verified']) ||
        $_SESSION['otp_verified'] !== true ||
        !isset($_SESSION['reset_user_id'])
    ) {
        header("Location: forgot_password.php");
        exit;
    }

    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password) || empty($confirm_password)) {
        header("Location: reset_password.php?error=1");
        exit;
    }

    if ($new_password !== $confirm_password) {
        header("Location: reset_password.php?error=1");
        exit;
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $user_id = $_SESSION['reset_user_id'];

    $sql = "UPDATE users SET password = :password WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'password' => $hashed_password,
        'id' => $user_id
    ]);

    unset($_SESSION['reset_otp']);
    unset($_SESSION['reset_contact']);
    unset($_SESSION['reset_user_id']);
    unset($_SESSION['otp_verified']);
    unset($_SESSION['debug_otp']);

    header("Location: login.php?reset=1");
    exit;
}
?>