<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = trim($_POST['otp']);

    if (!isset($_SESSION['reset_otp'])) {
        header("Location: forgot_password.php");
        exit;
    }

    if ($otp === $_SESSION['reset_otp']) {
        $_SESSION['otp_verified'] = true;
        header("Location: reset_password.php");
        exit;
    } else {
        header("Location: verify_otp.php?error=1");
        exit;
    }
}
?>