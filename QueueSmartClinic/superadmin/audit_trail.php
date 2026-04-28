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
    CREATE TABLE IF NOT EXISTS audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        user_role TEXT DEFAULT 'User',
        action TEXT NOT NULL,
        details TEXT DEFAULT '',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )
");

$count = $db->querySingle("SELECT COUNT(*) FROM audit_logs");

if ($count == 0) {
    $db->exec("
        INSERT INTO audit_logs (user_id, user_role, action, details, created_at)
        VALUES
        (1, 'System Admin', 'User logged in', 'System administrator accessed the admin panel.', datetime('now')),
        (2, 'Staff', 'Updated queue settings', 'Queue limit and priority settings were modified.', datetime('now')),
        (3, 'Staff', 'Created appointment', 'New patient appointment was added to the system.', datetime('now')),
        (1, 'System Admin', 'Created database backup', 'System database backup was generated.', datetime('now'))
    ");
}

$logs = $db->query("
    SELECT id, user_id, user_role, action, details, created_at
    FROM audit_logs
    ORDER BY created_at DESC
    LIMIT 50
");

function logType($action){
    $action = strtolower($action);

    if (str_contains($action, 'appointment')) {
        return 'Appointment';
    }

    if (str_contains($action, 'queue')) {
        return 'Queue Change';
    }

    return 'System Activity';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Audit Trail Logs</title>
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
    font-size:26px;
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
    max-height:420px;
    overflow:auto;
    border-radius:16px;
}

.table-wrap::-webkit-scrollbar{
    width:8px;
    height:8px;
}

.table-wrap::-webkit-scrollbar-track{
    background:#eaf2ff;
    border-radius:999px;
}

.table-wrap::-webkit-scrollbar-thumb{
    background:linear-gradient(180deg,#2563eb,#0ea5e9);
    border-radius:999px;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:950px;
}

thead{
    background:#f1f5f9;
    position:sticky;
    top:0;
    z-index:2;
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

.type-pill{
    display:inline-flex;
    padding:8px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
    white-space:nowrap;
}

.type-pill.appointment{
    background:#eff6ff;
    color:#1d4ed8;
}

.type-pill.queue{
    background:#fff7ed;
    color:#c2410c;
}

.type-pill.system{
    background:#ecfdf5;
    color:#047857;
}

.user-pill,
.role-pill{
    display:inline-flex;
    padding:8px 12px;
    border-radius:999px;
    background:#f1f5f9;
    color:#334155;
    font-size:12px;
    font-weight:900;
    white-space:nowrap;
}

.role-pill{
    background:#eef2ff;
    color:#3730a3;
}

.date-text{
    color:#64748b;
    font-weight:700;
    white-space:nowrap;
}

.details-text{
    color:#475569;
    line-height:1.5;
}

.empty{
    padding:28px;
    text-align:center;
    color:#64748b;
    background:#f8fbff;
    border:1px dashed #bfdbfe;
    border-radius:18px;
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
            <a href="rbac.php">RBAC</a>
            <a href="audit_trail.php" class="active">Audit Trail</a>
            <a href="system_config.php">Configuration</a>
            <a href="backup.php">Backup</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="header">
            <h1>Audit Trail Logging</h1>
            <p>
                Track appointments, queue changes, and system activity to provide accountability.
            </p>
        </section>

        <section class="summary">
            <div class="summary-card">
                <span>Appointment Tracking</span>
                <strong>Monitored</strong>
            </div>

            <div class="summary-card">
                <span>Queue Changes</span>
                <strong>Recorded</strong>
            </div>

            <div class="summary-card">
                <span>System Activity</span>
                <strong>Logged</strong>
            </div>
        </section>

        <section class="card">
            <div class="card-top">
                <h2>Recent Audit Logs</h2>
                <div class="badge">Accountability Record</div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Log Type</th>
                            <th>Activity</th>
                            <th>Details</th>
                            <th>Performed By</th>
                            <th>Role</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while($row = $logs->fetchArray(SQLITE3_ASSOC)): ?>
                        <?php
                            $type = logType($row['action']);
                            $class = 'system';

                            if ($type === 'Appointment') {
                                $class = 'appointment';
                            } elseif ($type === 'Queue Change') {
                                $class = 'queue';
                            }
                        ?>
                        <tr>
                            <td>
                                <span class="type-pill <?php echo e($class); ?>">
                                    <?php echo e($type); ?>
                                </span>
                            </td>

                            <td><?php echo e($row['action']); ?></td>

                            <td class="details-text">
                                <?php echo e($row['details'] ?: 'No additional details.'); ?>
                            </td>

                            <td>
                                <span class="user-pill">
                                    User <?php echo e($row['user_id'] ?: 'N/A'); ?>
                                </span>
                            </td>

                            <td>
                                <span class="role-pill">
                                    <?php echo e($row['user_role'] ?: 'User'); ?>
                                </span>
                            </td>

                            <td class="date-text">
                                <?php echo e($row['created_at']); ?>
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