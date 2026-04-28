<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit();
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$mobile = trim($_POST['mobile_number'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($fullName === '' || $password === '' || $confirmPassword === '' || ($email === '' && $mobile === '')) {
    $_SESSION['register_error'] = 'Please fill in all required fields.';
    header('Location: register.php');
    exit();
}

if ($password !== $confirmPassword) {
    $_SESSION['register_error'] = 'Passwords do not match.';
    header('Location: register.php');
    exit();
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$role = 'patient';

try {
    $check = $conn->prepare("
        SELECT id
        FROM users
        WHERE email = :email OR mobile_number = :mobile
        LIMIT 1
    ");
    $check->execute([
        ':email' => $email !== '' ? $email : null,
        ':mobile' => $mobile !== '' ? $mobile : null
    ]);

    if ($check->fetch()) {
        $_SESSION['register_error'] = 'Email or mobile number already exists.';
        header('Location: register.php');
        exit();
    }

    $stmt = $conn->prepare("
        INSERT INTO users (full_name, email, mobile_number, password, role, is_verified)
        VALUES (:full_name, :email, :mobile_number, :password, :role, :is_verified)
    ");

    $stmt->execute([
        ':full_name' => $fullName,
        ':email' => $email !== '' ? $email : null,
        ':mobile_number' => $mobile !== '' ? $mobile : null,
        ':password' => $hashedPassword,
        ':role' => $role,
        ':is_verified' => 1
    ]);

    $_SESSION['register_success'] = 'Account created successfully. You can now log in.';
    header('Location: login.php');
    exit();

} catch (PDOException $e) {
    $_SESSION['register_error'] = 'Registration failed: ' . $e->getMessage();
    header('Location: register.php');
    exit();
}