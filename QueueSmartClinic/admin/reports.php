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

$stmt = $db->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (:uid, :act)");
$stmt->bindValue(':uid', $userId, SQLITE3_INTEGER);
$stmt->bindValue(':act', 'Viewed Reports and Analytics', SQLITE3_TEXT);
$stmt->execute();

$total = $db->querySingle("SELECT COUNT(*) FROM appointments");
$completed = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) = 'completed'");
$cancelled = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) = 'cancelled'");
$scheduled = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) IN ('scheduled','pending','approved')");

$peak = $db->querySingle("
    SELECT appointment_time
    FROM appointments
    GROUP BY appointment_time
    ORDER BY COUNT(*) DESC
    LIMIT 1
");

$completionRate = ((int)$total > 0) ? round(((int)$completed / (int)$total) * 100) : 0;

$services = $db->query("
    SELECT COALESCE(service_name, service, 'N/A') AS service_name, COUNT(*) AS total
    FROM appointments
    GROUP BY COALESCE(service_name, service, 'N/A')
    ORDER BY total DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports | QueueSmart Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

:root {
    --bg: #eef4ff;
    --bg2: #f8fbff;
    --text: #0f172a;
    --muted: #64748b;
    --line: #dbeafe;
    --primary: #2563eb;
    --primary2: #3b82f6;
    --primary-soft: #eff6ff;
    --success: #166534;
    --success-soft: #dcfce7;
    --danger: #dc2626;
    --danger-soft: #fee2e2;
    --warning: #92400e;
    --warning-soft: #fef3c7;
    --shadow: 0 18px 45px rgba(37,99,235,0.10);
    --shadow-soft: 0 10px 25px rgba(15,23,42,0.06);
}

body {
    min-height: 100vh;
    color: var(--text);
    background:
        radial-gradient(circle at top left, rgba(37,99,235,0.12), transparent 22%),
        radial-gradient(circle at top right, rgba(59,130,246,0.10), transparent 20%),
        linear-gradient(180deg, var(--bg) 0%, var(--bg2) 100%);
}

a {
    text-decoration: none;
    color: inherit;
}

.app {
    display: grid;
    grid-template-columns: 290px 1fr;
    min-height: 100vh;
}

.sidebar {
    background: linear-gradient(180deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98));
    color: #fff;
    padding: 26px 20px;
    box-shadow: 6px 0 30px rgba(15,23,42,0.18);
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.brand-box {
    padding: 14px 14px 8px;
}

.brand-box h2 {
    font-size: 34px;
    line-height: 0.95;
    font-weight: 900;
    letter-spacing: -1.8px;
}

.brand-box p {
    margin-top: 10px;
    color: #cbd5e1;
    font-size: 14px;
}

.admin-card {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.10);
    border-radius: 22px;
    padding: 16px;
}

.avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--primary), var(--primary2));
    color: white;
    font-size: 18px;
    font-weight: 800;
    margin-bottom: 12px;
}

.admin-card strong {
    display: block;
    font-size: 15px;
    margin-bottom: 4px;
}

.admin-card span {
    display: block;
    font-size: 13px;
    color: #cbd5e1;
    line-height: 1.5;
    word-break: break-word;
}

.menu-title {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    color: #94a3b8;
    padding: 0 12px;
}

.nav {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.nav a {
    display: flex;
    align-items: center;
    padding: 14px 16px;
    border-radius: 18px;
    color: #e2e8f0;
    font-weight: 700;
    font-size: 15px;
    transition: 0.2s ease;
    border: 1px solid transparent;
}

.nav a:hover {
    background: rgba(255,255,255,0.08);
    color: #fff;
    transform: translateX(4px);
}

.nav a.active {
    background: linear-gradient(135deg, var(--primary), var(--primary2));
    color: #fff;
    box-shadow: 0 12px 24px rgba(37,99,235,0.26);
}

.sidebar-footer {
    margin-top: auto;
    padding: 14px 12px 0;
    color: #94a3b8;
    font-size: 12px;
    line-height: 1.6;
}

.main {
    padding: 28px;
}

.badge-pill {
    display: inline-flex;
    padding: 10px 16px;
    border-radius: 999px;
    background: var(--primary-soft);
    border: 1px solid #bfdbfe;
    color: var(--primary);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
}

.hero {
    background: rgba(255,255,255,0.65);
    border: 1px solid rgba(255,255,255,0.85);
    border-radius: 32px;
    padding: 30px;
    box-shadow: var(--shadow);
    margin-bottom: 24px;
}

.hero h1 {
    font-size: 44px;
    line-height: 1.05;
    font-weight: 900;
    letter-spacing: -1.8px;
    margin-top: 14px;
    margin-bottom: 12px;
}

.hero p {
    color: var(--muted);
    font-size: 16px;
    line-height: 1.8;
    max-width: 800px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.stat-card {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 24px;
    padding: 22px;
    box-shadow: var(--shadow-soft);
}

.stat-card::before {
    content: "";
    position: absolute;
    inset: 0 0 auto 0;
    height: 5px;
    background: linear-gradient(90deg, var(--primary), var(--primary2));
}

.stat-card span {
    display: block;
    color: var(--muted);
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .7px;
    margin-bottom: 12px;
    margin-top: 8px;
}

.stat-card strong {
    display: block;
    font-size: 38px;
    font-weight: 900;
    letter-spacing: -1.4px;
}

.content-grid {
    display: grid;
    grid-template-columns: 0.8fr 1.2fr;
    gap: 20px;
}

.card {
    background: rgba(255,255,255,0.92);
    border: 1px solid var(--line);
    border-radius: 30px;
    padding: 24px;
    box-shadow: var(--shadow-soft);
}

.card h2 {
    font-size: 24px;
    font-weight: 900;
    margin-bottom: 8px;
}

.card p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

.peak-box {
    margin-top: 18px;
    background: linear-gradient(180deg, #f8fbff, #eef6ff);
    border: 1px solid var(--line);
    border-radius: 22px;
    padding: 24px;
}

.peak-box span {
    display: block;
    color: var(--muted);
    font-size: 12px;
    font-weight: 900;
    letter-spacing: .7px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.peak-box strong {
    font-size: 42px;
    font-weight: 900;
    color: var(--primary);
}

.progress-wrap {
    margin-top: 20px;
}

.progress-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 13px;
    font-weight: 800;
    color: var(--muted);
}

.progress-bar {
    height: 14px;
    border-radius: 999px;
    background: #e5edf7;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    width: <?php echo (int)$completionRate; ?>%;
    background: linear-gradient(135deg, var(--primary), var(--primary2));
    border-radius: 999px;
}

.table-wrap {
    overflow-x: auto;
    border-radius: 20px;
    border: 1px solid var(--line);
}

table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

th {
    text-align: left;
    padding: 15px;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: var(--muted);
    background: #f8fbff;
    border-bottom: 1px solid var(--line);
}

td {
    padding: 16px 15px;
    border-bottom: 1px solid #eef2ff;
    font-size: 14px;
    font-weight: 700;
}

tr:last-child td {
    border-bottom: none;
}

.service-pill {
    display: inline-flex;
    padding: 7px 11px;
    border-radius: 999px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 12px;
    font-weight: 900;
}

.empty {
    padding: 28px;
    text-align: center;
    color: var(--muted);
    background: #f8fbff;
    border-radius: 18px;
    border: 1px dashed #bfdbfe;
}

@media (max-width: 1100px) {
    .app {
        grid-template-columns: 1fr;
    }

    .stats,
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .main {
        padding: 18px;
    }

    .hero h1 {
        font-size: 34px;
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
            <a href="manage_staff.php">Staff & Doctors</a>
            <a href="reports.php" class="active">Reports</a>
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
            <div class="badge-pill">Reporting and Analytics</div>
            <h1>Clinic performance insights</h1>
            <p>
                Review appointment volume, active schedules, cancellations, completion rate,
                peak hours, and service demand to support better clinic decision-making.
            </p>
        </section>

        <section class="stats">
            <div class="stat-card">
                <span>Total Appointments</span>
                <strong><?php echo (int)$total; ?></strong>
            </div>

            <div class="stat-card">
                <span>Scheduled / Active</span>
                <strong><?php echo (int)$scheduled; ?></strong>
            </div>

            <div class="stat-card">
                <span>Completed</span>
                <strong><?php echo (int)$completed; ?></strong>
            </div>

            <div class="stat-card">
                <span>Cancelled</span>
                <strong><?php echo (int)$cancelled; ?></strong>
            </div>
        </section>

        <section class="content-grid">
            <div class="card">
                <h2>Peak Hour</h2>
                <p>Most common appointment time based on current appointment records.</p>

                <div class="peak-box">
                    <span>Highest Demand Time</span>
                    <strong><?php echo e($peak ?: 'No data'); ?></strong>
                </div>

                <div class="progress-wrap">
                    <div class="progress-label">
                        <span>Completion Rate</span>
                        <span><?php echo (int)$completionRate; ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>Service Efficiency / Volume</h2>
                <p>Appointment distribution by selected clinic service.</p>

                <div class="table-wrap" style="margin-top:18px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Total Appointments</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $hasRows = false;
                        while ($row = $services->fetchArray(SQLITE3_ASSOC)):
                            $hasRows = true;
                        ?>
                            <tr>
                                <td><span class="service-pill"><?php echo e($row['service_name']); ?></span></td>
                                <td><?php echo e($row['total']); ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (!$hasRows): ?>
                            <tr>
                                <td colspan="2">
                                    <div class="empty">No service report data yet.</div>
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