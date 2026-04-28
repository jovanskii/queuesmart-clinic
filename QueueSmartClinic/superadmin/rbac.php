<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'system_admin') {
    header('Location: ../auth/login.php');
    exit();
}

function e($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$fullName = $_SESSION['full_name'] ?? 'System Admin User';
$email = $_SESSION['email'] ?? 'sysadmin@queuesmart.com';

$dbPath = __DIR__ . '/../database/queuesmart.db';

if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0777, true);
}

$db = new SQLite3($dbPath);

$db->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        role TEXT NOT NULL DEFAULT 'patient',
        status TEXT NOT NULL DEFAULT 'active'
    )
");

$count = $db->querySingle("SELECT COUNT(*) FROM users");

if ($count == 0) {
    $db->exec("
        INSERT INTO users (full_name, email, role, status)
        VALUES
        ('Patient User', 'patient@queuesmart.com', 'patient', 'active'),
        ('Staff User', 'staff@queuesmart.com', 'staff', 'active'),
        ('Doctor User', 'doctor@queuesmart.com', 'doctor', 'active'),
        ('Clinic Admin User', 'admin@queuesmart.com', 'clinic_admin', 'active'),
        ('System Admin User', 'sysadmin@queuesmart.com', 'system_admin', 'active')
    ");
}

$users = $db->query("SELECT id, full_name, email, role, status FROM users ORDER BY id ASC");

function roleLabel($role){
    return match($role) {
        'patient' => 'Patient',
        'staff' => 'Staff',
        'receptionist' => 'Staff / Receptionist',
        'doctor' => 'Doctor',
        'clinic_admin' => 'Clinic Admin',
        'system_admin' => 'System Admin',
        default => ucwords(str_replace('_', ' ', $role))
    };
}

function permissionText($role){
    return match($role) {
        'patient' => 'Book appointments and view own queue status',
        'staff', 'receptionist' => 'Manage queues and assist patient flow',
        'doctor' => 'View appointments and patient queue records',
        'clinic_admin' => 'Manage clinic users, schedules, and records',
        'system_admin' => 'Full system access and administration',
        default => 'Limited system access'
    };
}

function roleClass($role){
    $role = strtolower(str_replace('-', '_', $role));

    if ($role === 'receptionist') {
        return 'staff';
    }

    return $role;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RBAC - QueueSmart</title>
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

.header{
    background:linear-gradient(135deg,#111827,#1e3a8a);
    color:white;
    padding:34px;
    border-radius:30px;
    margin-bottom:24px;
}

.header h1{
    font-size:38px;
    font-weight:900;
}

.header p{
    margin-top:10px;
    color:#cbd5e1;
    line-height:1.7;
}

.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:24px;
}

.summary-card{
    background:white;
    border:1px solid #dbeafe;
    border-radius:22px;
    padding:22px;
    box-shadow:0 14px 30px rgba(15,23,42,.06);
}

.summary-card span{
    display:block;
    color:#64748b;
    font-size:13px;
    font-weight:700;
    margin-bottom:8px;
}

.summary-card strong{
    font-size:24px;
    font-weight:900;
}

.card{
    background:white;
    border:1px solid #dbeafe;
    border-radius:24px;
    padding:24px;
    box-shadow:0 16px 35px rgba(15,23,42,.08);
}

.card-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.card-top h2{
    font-size:22px;
    font-weight:900;
}

.badge{
    background:#eff6ff;
    color:#2563eb;
    padding:9px 14px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
}

.table-wrap{
    overflow-x:auto;
    border-radius:16px;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:950px;
}

thead{
    background:#f1f5f9;
}

th{
    text-align:left;
    padding:14px 16px;
    color:#334155;
    font-size:13px;
    font-weight:900;
}

td{
    padding:16px;
    border-bottom:1px solid #e2e8f0;
    font-size:14px;
    vertical-align:top;
}

tbody tr:hover{
    background:#f8fbff;
}

.role{
    display:inline-flex;
    padding:7px 11px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
    white-space:nowrap;
}

.role.patient{
    background:#ecfdf5;
    color:#047857;
}

.role.doctor{
    background:#eff6ff;
    color:#1d4ed8;
}

.role.staff{
    background:#fff7ed;
    color:#c2410c;
}

.role.clinic_admin{
    background:#fef2f2;
    color:#b91c1c;
}

.role.system_admin{
    background:#ede9fe;
    color:#6d28d9;
}

.permission{
    color:#475569;
    line-height:1.5;
}

.status{
    display:inline-flex;
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    color:#2563eb;
    font-size:12px;
    font-weight:900;
}

.status.inactive{
    background:#fee2e2;
    color:#991b1b;
}

@media(max-width:900px){
    .app{
        grid-template-columns:1fr;
    }

    .summary{
        grid-template-columns:1fr;
    }

    .header h1{
        font-size:30px;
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
            <a href="dashboard.php">Dashboard</a>
            <a href="rbac.php" class="active">RBAC</a>
            <a href="audit_trail.php">Audit Trail</a>
            <a href="system_config.php">Configuration</a>
            <a href="backup.php">Backup</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="header">
            <h1>Role-Based Access Control</h1>
            <p>
                Manage permissions for patients, staff, and doctors.
                Ensures secure system access.
            </p>
        </section>

        <section class="summary">
            <div class="summary-card">
                <span>Patients</span>
                <strong>Controlled Access</strong>
            </div>

            <div class="summary-card">
                <span>Staff</span>
                <strong>Managed Permissions</strong>
            </div>

            <div class="summary-card">
                <span>Doctors</span>
                <strong>Secure Access</strong>
            </div>
        </section>

        <section class="card">
            <div class="card-top">
                <h2>User Roles & Permissions</h2>
                <div class="badge">Access Management</div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email Address</th>
                            <th>Role</th>
                            <th>Permission Scope</th>
                            <th>Access Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while($row = $users->fetchArray(SQLITE3_ASSOC)): ?>
                        <?php
                            $role = $row['role'] ?? 'patient';
                            $status = $row['status'] ?? 'active';
                            $statusClass = strtolower($status) === 'active' ? '' : 'inactive';
                        ?>
                        <tr>
                            <td><strong><?php echo e($row['full_name']); ?></strong></td>

                            <td><?php echo e($row['email']); ?></td>

                            <td>
                                <span class="role <?php echo e(roleClass($role)); ?>">
                                    <?php echo e(roleLabel($role)); ?>
                                </span>
                            </td>

                            <td class="permission">
                                <?php echo e(permissionText($role)); ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($statusClass); ?>">
                                    <?php echo e(ucfirst($status)); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

</div>
</body>
</html>