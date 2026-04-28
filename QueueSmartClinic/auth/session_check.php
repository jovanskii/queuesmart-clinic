<?php
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in first.";
    header("Location: ../auth/login.php");
    exit();
}
?>