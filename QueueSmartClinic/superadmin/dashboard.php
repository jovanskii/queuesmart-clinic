<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'system_admin') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new SQLite3(__DIR__ . '/../database.sqlite');

$fullName = $_SESSION['full_name'] ?? 'System Admin User';
$email = $_SESSION['email'] ?? 'sysadmin@queuesmart.com';

function e($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$totalUsers = 0;
$activeAdmins = 0;

$usersTable = $db->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='users'");

if ($usersTable) {
    $totalUsers = (int)$db->querySingle("SELECT COUNT(*) FROM users");
    $activeAdmins = (int)$db->querySingle("SELECT COUNT(*) FROM users WHERE role IN ('clinic_admin','system_admin')");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

body{
    min-height:100vh;
    background:linear-gradient(180deg,#eef4ff,#f8fbff);
    color:#0f172a;
}

a{
    text-decoration:none;
    color:inherit;
}

.app{
    display:grid;
    grid-template-columns:310px 1fr;
    min-height:100vh;
}

.sidebar{
    position:relative;
    z-index:10;
    background:linear-gradient(180deg,#0f172a,#1e293b);
    color:#fff;
    padding:28px 22px;
    display:flex;
    flex-direction:column;
    gap:24px;
}

.brand h1{
    font-size:34px;
    font-weight:900;
}

.brand p{
    color:#cbd5e1;
    margin-top:8px;
}

.profile{
    padding:18px;
    border-radius:24px;
    background:rgba(255,255,255,.08);
}

.avatar{
    width:60px;
    height:60px;
    border-radius:18px;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:900;
    font-size:22px;
    margin-bottom:12px;
}

.profile strong{
    display:block;
    margin-bottom:6px;
}

.profile span{
    display:block;
    color:#cbd5e1;
    font-size:13px;
    line-height:1.5;
}

.nav{
    display:grid;
    gap:10px;
}

.nav a{
    display:block;
    position:relative;
    z-index:20;
    cursor:pointer;
    padding:14px 16px;
    border-radius:16px;
    color:#e2e8f0;
    font-weight:800;
    transition:.2s ease;
}

.nav a.active{
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:white;
}

.nav a:hover{
    background:rgba(255,255,255,.08);
    transform:translateX(4px);
}

.main{
    padding:32px;
}

.badge{
    display:inline-flex;
    background:#fff;
    padding:10px 16px;
    border-radius:999px;
    font-weight:900;
    font-size:12px;
    border:1px solid #dbeafe;
    color:#2563eb;
    margin-bottom:24px;
}

.hero{
    background:linear-gradient(135deg,#111827,#1e3a8a);
    color:#fff;
    padding:36px;
    border-radius:30px;
    margin-bottom:24px;
}

.hero h1{
    font-size:42px;
    font-weight:900;
}

.hero p{
    margin-top:10px;
    color:#cbd5e1;
    line-height:1.7;
}

.stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:30px;
}

.stat{
    background:#fff;
    padding:24px;
    border-radius:22px;
    border:1px solid #dbeafe;
}

.stat strong{
    display:block;
    font-size:32px;
    font-weight:900;
    margin-bottom:6px;
}

.stat span{
    color:#64748b;
    font-size:13px;
}

.section-title{
    font-size:22px;
    font-weight:900;
    margin-bottom:16px;
}

.features{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:18px;
}

.feature{
    background:#fff;
    border:1px solid #dbeafe;
    border-radius:20px;
    padding:22px;
}

.feature h3{
    font-size:18px;
    font-weight:900;
    margin-bottom:8px;
}

.feature p{
    color:#64748b;
    font-size:14px;
    line-height:1.6;
}

@media(max-width:900px){
    .app{
        grid-template-columns:1fr;
    }

    .stats,
    .features{
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>
<div class="app">

    <aside class="sidebar">
        <div class="brand">
            <h1>QueueSmart</h1>
            <p>System Admin Panel</p>
        </div>

        <div class="profile">
            <div class="avatar"><?php echo e(strtoupper(substr($fullName,0,1))); ?></div>
            <strong><?php echo e($fullName); ?></strong>
            <span><?php echo e($email); ?></span>
            <span>System Administrator</span>
        </div>

        <nav class="nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="rbac.php">RBAC</a>
            <a href="audit_trail.php">Audit Trail</a>
            <a href="system_config.php">Configuration</a>
            <a href="backup.php">Backup</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <div class="badge">System Admin</div>

        <section class="hero">
            <h1>Welcome, <?php echo e($fullName); ?></h1>
            <p>
                Overview of system access, activity logs, configuration settings,
                and data protection for QueueSmart Clinic.
            </p>
        </section>

        <section class="stats">
            <div class="stat">
                <strong><?php echo e($totalUsers); ?></strong>
                <span>Total Users</span>
            </div>

            <div class="stat">
                <strong><?php echo e($activeAdmins); ?></strong>
                <span>Active Admins</span>
            </div>

            <div class="stat">
                <strong>Online</strong>
                <span>System Status</span>
            </div>
        </section>

        <h2 class="section-title">System Overview</h2>

        <section class="features">

            <div class="feature">
                <h3>Role-Based Access Control (RBAC)</h3>
                <p>
                    Manage permissions for patients, staff, and doctors to ensure secure system access.
                </p>
            </div>

            <div class="feature">
                <h3>Audit Trail Logging</h3>
                <p>
                    Track appointments, queue changes, and system activity for accountability.
                </p>
            </div>

            <div class="feature">
                <h3>System Configuration</h3>
                <p>
                    Manage queue rules, scheduling logic, and notification settings for flexibility.
                </p>
            </div>

            <div class="feature">
                <h3>Data Backup and Recovery</h3>
                <p>
                    Secure patient and appointment data and prevent data loss through backups.
                </p>
            </div>

        </section>

    </main>

</div>
</body>
</html>