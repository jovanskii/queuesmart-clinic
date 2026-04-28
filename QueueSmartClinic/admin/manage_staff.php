<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'clinic_admin') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new SQLite3(__DIR__ . '/../database.sqlite');
$userId = (int)$_SESSION['user_id'];

$fullName = $_SESSION['full_name'] ?? 'Admin User';
$email = $_SESSION['email'] ?? 'admin@test.com';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$db->exec("
CREATE TABLE IF NOT EXISTS activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    activity TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

$db->exec("
CREATE TABLE IF NOT EXISTS staff_doctors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT,
    role TEXT NOT NULL,
    assigned_schedule TEXT,
    status TEXT DEFAULT 'Active'
)");

$stmt = $db->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (:uid, :act)");
$stmt->bindValue(':uid', $userId, SQLITE3_INTEGER);
$stmt->bindValue(':act', 'Opened Staff and Doctor Management', SQLITE3_TEXT);
$stmt->execute();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $staffEmail = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $schedule = trim($_POST['assigned_schedule'] ?? '');

    if ($name === '' || $role === '') {
        $error = 'Please enter name and role.';
    } else {
        $insert = $db->prepare("
            INSERT INTO staff_doctors (full_name, email, role, assigned_schedule)
            VALUES (:name, :email, :role, :schedule)
        ");
        $insert->bindValue(':name', $name, SQLITE3_TEXT);
        $insert->bindValue(':email', $staffEmail, SQLITE3_TEXT);
        $insert->bindValue(':role', $role, SQLITE3_TEXT);
        $insert->bindValue(':schedule', $schedule, SQLITE3_TEXT);
        $insert->execute();

        header("Location: manage_staff.php?saved=1");
        exit();
    }
}

if (isset($_GET['saved'])) {
    $message = 'Staff/doctor saved successfully.';
}

$totalStaff = (int)$db->querySingle("SELECT COUNT(*) FROM staff_doctors");
$totalDoctors = (int)$db->querySingle("SELECT COUNT(*) FROM staff_doctors WHERE role = 'Doctor / Healthcare Provider'");
$totalActive = (int)$db->querySingle("SELECT COUNT(*) FROM staff_doctors WHERE status = 'Active'");

$staff = $db->query("SELECT * FROM staff_doctors ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff & Doctors | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
}

:root{
    --bg:#eef4ff;
    --bg2:#f8fbff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#dbeafe;
    --primary:#2563eb;
    --primary2:#3b82f6;
    --primary-soft:#eff6ff;
    --success:#166534;
    --success-soft:#dcfce7;
    --danger:#dc2626;
    --danger-soft:#fef2f2;
    --shadow:0 18px 45px rgba(37,99,235,0.10);
    --shadow-soft:0 10px 25px rgba(15,23,42,0.06);
}

body{
    min-height:100vh;
    color:var(--text);
    background:
        radial-gradient(circle at top left, rgba(37,99,235,0.12), transparent 22%),
        radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
        linear-gradient(180deg,var(--bg) 0%,var(--bg2) 100%);
}

a{
    text-decoration:none;
    color:inherit;
}

.app{
    display:grid;
    grid-template-columns:290px 1fr;
    min-height:100vh;
}

.sidebar{
    background:linear-gradient(180deg,rgba(15,23,42,.98),rgba(30,41,59,.98));
    color:#fff;
    padding:26px 20px;
    box-shadow:6px 0 30px rgba(15,23,42,.18);
    display:flex;
    flex-direction:column;
    gap:22px;
}

.brand-box{
    padding:14px 14px 8px;
}

.brand-box h2{
    font-size:34px;
    line-height:.95;
    font-weight:900;
    letter-spacing:-1.8px;
}

.brand-box p{
    margin-top:10px;
    color:#cbd5e1;
    font-size:14px;
}

.admin-card{
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.10);
    border-radius:22px;
    padding:16px;
}

.avatar{
    width:52px;
    height:52px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:white;
    font-size:18px;
    font-weight:800;
    margin-bottom:12px;
}

.admin-card strong{
    display:block;
    font-size:15px;
    margin-bottom:4px;
}

.admin-card span{
    display:block;
    font-size:13px;
    color:#cbd5e1;
    line-height:1.5;
    word-break:break-word;
}

.menu-title{
    font-size:12px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:1.2px;
    color:#94a3b8;
    padding:0 12px;
}

.nav{
    display:flex;
    flex-direction:column;
    gap:10px;
}

.nav a{
    display:flex;
    align-items:center;
    padding:14px 16px;
    border-radius:18px;
    color:#e2e8f0;
    font-weight:700;
    font-size:15px;
    transition:.2s ease;
}

.nav a:hover{
    background:rgba(255,255,255,.08);
    color:#fff;
    transform:translateX(4px);
}

.nav a.active{
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:#fff;
    box-shadow:0 12px 24px rgba(37,99,235,.26);
}

.sidebar-footer{
    margin-top:auto;
    padding:14px 12px 0;
    color:#94a3b8;
    font-size:12px;
    line-height:1.6;
}

.main{
    padding:28px;
}

.hero{
    background:rgba(255,255,255,.70);
    border:1px solid rgba(255,255,255,.85);
    border-radius:32px;
    padding:30px;
    box-shadow:var(--shadow);
    margin-bottom:24px;
}

.badge-pill{
    display:inline-flex;
    padding:10px 16px;
    border-radius:999px;
    background:var(--primary-soft);
    border:1px solid #bfdbfe;
    color:var(--primary);
    font-size:12px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
}

.hero h1{
    font-size:42px;
    line-height:1.05;
    font-weight:900;
    letter-spacing:-1.8px;
    margin:14px 0 12px;
}

.hero p{
    color:var(--muted);
    font-size:16px;
    line-height:1.8;
    max-width:780px;
}

.stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:24px;
}

.stat-card{
    background:#fff;
    border:1px solid var(--line);
    border-radius:24px;
    padding:22px;
    box-shadow:var(--shadow-soft);
}

.stat-card span{
    display:block;
    color:var(--muted);
    font-size:12px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.7px;
    margin-bottom:10px;
}

.stat-card strong{
    font-size:34px;
    font-weight:900;
}

.alert{
    padding:16px 18px;
    border-radius:18px;
    margin-bottom:18px;
    font-size:14px;
    font-weight:800;
}

.alert-success{
    background:var(--success-soft);
    color:var(--success);
    border:1px solid #bbf7d0;
}

.alert-error{
    background:var(--danger-soft);
    color:var(--danger);
    border:1px solid #fecaca;
}

.content-grid{
    display:grid;
    grid-template-columns:360px 1fr;
    gap:22px;
    align-items:start;
}

.card{
    background:rgba(255,255,255,.94);
    border:1px solid var(--line);
    border-radius:30px;
    padding:24px;
    box-shadow:var(--shadow-soft);
}

.card h2{
    font-size:26px;
    line-height:1.15;
    font-weight:900;
    margin-bottom:8px;
}

.card p{
    color:var(--muted);
    font-size:14px;
    line-height:1.7;
    margin-bottom:20px;
}

.form-group{
    margin-bottom:16px;
}

label{
    display:block;
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.6px;
    color:var(--muted);
    margin-bottom:8px;
}

input,
select{
    width:100%;
    height:52px;
    border:1px solid #dbe7f3;
    border-radius:16px;
    background:#f8fbff;
    padding:0 14px;
    font-size:14px;
    font-weight:700;
    color:var(--text);
    outline:none;
    transition:.2s ease;
}

input:focus,
select:focus{
    border-color:#93c5fd;
    background:#fff;
    box-shadow:0 0 0 4px rgba(37,99,235,.10);
}

.btn{
    display:inline-flex;
    justify-content:center;
    align-items:center;
    width:100%;
    min-height:52px;
    padding:12px 18px;
    border-radius:18px;
    border:0;
    cursor:pointer;
    font-weight:900;
    font-size:14px;
    transition:.2s ease;
}

.btn:hover{
    transform:translateY(-1px);
}

.btn-primary{
    background:linear-gradient(135deg,var(--primary),var(--primary2));
    color:#fff;
    box-shadow:0 14px 28px rgba(37,99,235,.22);
}

.table-wrap{
    overflow-x:auto;
    border-radius:22px;
    border:1px solid var(--line);
    background:#f8fbff;
}

table{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
}

th{
    text-align:left;
    padding:16px;
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:.7px;
    color:var(--muted);
    background:#f8fbff;
    border-bottom:1px solid var(--line);
}

td{
    padding:18px 16px;
    border-bottom:1px solid #eef2ff;
    font-size:14px;
    font-weight:800;
    vertical-align:middle;
    word-break:break-word;
}

tr:last-child td{
    border-bottom:none;
}

th:nth-child(1), td:nth-child(1){width:20%;}
th:nth-child(2), td:nth-child(2){width:28%;}
th:nth-child(3), td:nth-child(3){width:24%;}
th:nth-child(4), td:nth-child(4){width:20%;}
th:nth-child(5), td:nth-child(5){width:8%;}

.status-active{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
    background:var(--success-soft);
    color:var(--success);
    white-space:nowrap;
}

.empty{
    padding:28px;
    text-align:center;
    color:var(--muted);
    background:#f8fbff;
    border-radius:18px;
    border:1px dashed #bfdbfe;
}

@media (max-width:1100px){
    .app{
        grid-template-columns:1fr;
    }

    .content-grid,
    .stats{
        grid-template-columns:1fr;
    }

    table{
        table-layout:auto;
        min-width:850px;
    }
}

@media (max-width:700px){
    .main{
        padding:18px;
    }

    .hero h1{
        font-size:34px;
    }
}
</style>
</head>

<body>
<div class="app">

    <aside class="sidebar">
        <div class="brand-box">
            <h2>QueueSmart</h2>
            <p>Clinic Admin Portal</p>
        </div>

        <div class="admin-card">
            <div class="avatar"><?php echo e(strtoupper(substr($fullName, 0, 1))); ?></div>
            <strong><?php echo e($fullName); ?></strong>
            <span><?php echo e($email ?: 'No email available'); ?></span>
            <span>clinic_admin</span>
        </div>

        <div class="menu-title">Admin Navigation</div>

        <nav class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="schedule_config.php">Appointment Scheduling</a>
            <a href="manage_staff.php" class="active">Staff & Doctors</a>
            <a href="reports.php">Reports</a>
            <a href="dashboard.php#monitoring">System Monitor</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>

        <div class="sidebar-footer">
            Clinic Administrator Panel<br>
            Manage schedules, staff, reports, and queue monitoring.
        </div>
    </aside>

    <main class="main">
        <section class="hero">
            <div class="badge-pill">Staff & Doctor Management</div>
            <h1>Organize clinic staff and healthcare providers</h1>
            <p>
                Add clinic staff and healthcare providers, assign their roles, and record their working schedules
                to keep clinic operations organized.
            </p>
        </section>

        <section class="stats">
            <div class="stat-card">
                <span>Total Staff</span>
                <strong><?php echo e($totalStaff); ?></strong>
            </div>

            <div class="stat-card">
                <span>Doctors</span>
                <strong><?php echo e($totalDoctors); ?></strong>
            </div>

            <div class="stat-card">
                <span>Active Users</span>
                <strong><?php echo e($totalActive); ?></strong>
            </div>
        </section>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo e($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="content-grid">
            <div class="card">
                <h2>Add Staff / Doctor</h2>
                <p>Register a clinic staff member or healthcare provider.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Example: Dr. Maria Santos" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="example@email.com">
                    </div>

                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="">Select role</option>
                            <option value="Clinic Staff / Receptionist">Clinic Staff / Receptionist</option>
                            <option value="Doctor / Healthcare Provider">Doctor / Healthcare Provider</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Assigned Schedule</label>
                        <input type="text" name="assigned_schedule" placeholder="Monday-Friday 8AM-5PM">
                    </div>

                    <button type="submit" class="btn btn-primary">Save Staff / Doctor</button>
                </form>
            </div>

            <div class="card">
                <h2>Staff and Doctors</h2>
                <p>Current clinic staff and provider assignments.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Schedule</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $hasRows = false;
                        while ($row = $staff->fetchArray(SQLITE3_ASSOC)):
                            $hasRows = true;
                        ?>
                            <tr>
                                <td><?php echo e($row['full_name']); ?></td>
                                <td><?php echo e($row['email'] ?: 'No email'); ?></td>
                                <td><?php echo e($row['role']); ?></td>
                                <td><?php echo e($row['assigned_schedule'] ?: 'Not assigned'); ?></td>
                                <td><span class="status-active"><?php echo e($row['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (!$hasRows): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty">No staff or doctors saved yet.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>