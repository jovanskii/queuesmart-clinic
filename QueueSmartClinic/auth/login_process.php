<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember_me']);

if ($login === '' || $password === '') {
    $_SESSION['login_error'] = 'Please fill in all fields.';
    header('Location: login.php');
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT id, full_name, mobile_number, email, password, role
        FROM users
        WHERE email = :login OR mobile_number = :login
        LIMIT 1
    ");
    $stmt->execute([':login' => $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['login_error'] = 'Invalid email/mobile number or password.';
        header('Location: login.php');
        exit();
    }

    $storedPassword = (string)($user['password'] ?? '');
    $passwordMatched = false;

    if ($storedPassword !== '' && password_verify($password, $storedPassword)) {
        $passwordMatched = true;
    } elseif ($password === $storedPassword) {
        $passwordMatched = true;
    }

    if (!$passwordMatched) {
        $_SESSION['login_error'] = 'Invalid email/mobile number or password.';
        header('Location: login.php');
        exit();
    }

    $role = strtolower(trim((string)($user['role'] ?? '')));

    if ($role === '') {
        $_SESSION['login_error'] = 'Account role not found.';
        header('Location: login.php');
        exit();
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'] ?? 'User';
    $_SESSION['mobile_number'] = $user['mobile_number'] ?? '';
    $_SESSION['email'] = $user['email'] ?? '';
    $_SESSION['role'] = $role;
    $_SESSION['logged_in'] = true;

    if ($remember) {
        setcookie('remember_login', $login, time() + (86400 * 30), '/');
    } else {
        if (isset($_COOKIE['remember_login'])) {
            setcookie('remember_login', '', time() - 3600, '/');
        }
    }

    switch ($role) {
        case 'patient':
            header('Location: ../patient/dashboard.php');
            exit();

        case 'receptionist':
            header('Location: ../staff/dashboard.php');
            exit();

        case 'doctor':
            header('Location: ../doctor/dashboard.php');
            exit();

        case 'clinic_admin':
            header('Location: ../admin/dashboard.php');
            exit();

        case 'system_admin':
            header('Location: ../superadmin/dashboard.php');
            exit();

        default:
            $_SESSION['login_error'] = 'Unknown account role.';
            header('Location: login.php');
            exit();
    }

} catch (PDOException $e) {
    $_SESSION['login_error'] = 'Login failed: ' . $e->getMessage();
    header('Location: login.php');
    exit();
}