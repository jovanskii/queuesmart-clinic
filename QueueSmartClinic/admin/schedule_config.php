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
$fullName = $_SESSION['full_name'] ?? 'Clinic Admin';
$email = $_SESSION['email'] ?? '';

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
CREATE TABLE IF NOT EXISTS clinic_schedule (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    clinic_day TEXT NOT NULL,
    opening_time TEXT NOT NULL,
    closing_time TEXT NOT NULL,
    slot_minutes INTEGER NOT NULL,
    max_patients INTEGER NOT NULL,
    status TEXT DEFAULT 'Active'
)");

$stmt = $db->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (:uid, :act)");
$stmt->bindValue(':uid', $userId, SQLITE3_INTEGER);
$stmt->bindValue(':act', 'Opened Schedule Configuration', SQLITE3_TEXT);
$stmt->execute();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $day = trim($_POST['clinic_day'] ?? '');
    $open = trim($_POST['opening_time'] ?? '');
    $close = trim($_POST['closing_time'] ?? '');
    $slot = (int)($_POST['slot_minutes'] ?? 0);
    $max = (int)($_POST['max_patients'] ?? 0);

    if ($day === '' || $open === '' || $close === '' || $slot <= 0 || $max <= 0) {
        $error = 'Please complete all fields.';
    } elseif ($open >= $close) {
        $error = 'Opening time must be earlier than closing time.';
    } else {
        $insert = $db->prepare("
            INSERT INTO clinic_schedule (clinic_day, opening_time, closing_time, slot_minutes, max_patients)
            VALUES (:day, :open, :close, :slot, :max)
        ");
        $insert->bindValue(':day', $day, SQLITE3_TEXT);
        $insert->bindValue(':open', $open, SQLITE3_TEXT);
        $insert->bindValue(':close', $close, SQLITE3_TEXT);
        $insert->bindValue(':slot', $slot, SQLITE3_INTEGER);
        $insert->bindValue(':max', $max, SQLITE3_INTEGER);
        $insert->execute();

        $message = 'Schedule configuration saved successfully.';
    }
}

$schedules = $db->query("SELECT * FROM clinic_schedule ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Schedule Configuration | QueueSmart Clinic</title>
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
    --sidebar: #0f172a;
    --text: #0f172a;
    --muted: #64748b;
    --line: #dbeafe;
    --primary: #2563eb;
    --primary2: #3b82f6;
    --primary-soft: #eff6ff;
    --success: #166534;
    --success-soft: #dcfce7;
    --danger: #dc2626;
    --danger-soft: #fef2f2;
    --warning: #92400e;
    --warning-soft: #fef3c7;
    --shadow: 0 18px 45px rgba(37, 99, 235, 0.10);
    --shadow-soft: 0 10px 25px rgba(15, 23, 42, 0.06);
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
    box-shadow: 6px 0 30px rgba(15, 23, 42, 0.18);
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
    gap: 12px;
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

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    flex-wrap: wrap;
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

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 12px 18px;
    border-radius: 16px;
    border: 1px solid var(--line);
    background: #fff;
    color: var(--text);
    font-size: 14px;
    font-weight: 800;
    box-shadow: var(--shadow-soft);
    cursor: pointer;
    transition: .2s ease;
}

.btn:hover {
    transform: translateY(-1px);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary2));
    color: #fff;
    border: none;
}

.btn-danger {
    background: #fff;
    color: var(--danger);
    border-color: #fecaca;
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
    max-width: 780px;
}

.alert {
    padding: 16px 18px;
    border-radius: 18px;
    margin-bottom: 18px;
    font-size: 14px;
    font-weight: 700;
}

.alert-success {
    background: var(--success-soft);
    color: var(--success);
    border: 1px solid #bbf7d0;
}

.alert-error {
    background: var(--danger-soft);
    color: var(--danger);
    border: 1px solid #fecaca;
}

.content-grid {
    display: grid;
    grid-template-columns: 0.9fr 1.1fr;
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
    letter-spacing: -0.8px;
}

.card p.sub {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 16px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 8px;
    color: var(--text);
}

input,
select {
    width: 100%;
    height: 52px;
    border: 1px solid #dbe7f3;
    border-radius: 16px;
    background: #f8fbff;
    padding: 0 14px;
    font-size: 14px;
    color: var(--text);
    outline: none;
    transition: 0.2s ease;
}

input:focus,
select:focus {
    border-color: #93c5fd;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.10);
}

.submit-btn {
    width: 100%;
    margin-top: 8px;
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

.status-active {
    display: inline-flex;
    padding: 7px 11px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
    background: var(--success-soft);
    color: var(--success);
}

.empty {
    padding: 28px;
    text-align: center;
    color: var(--muted);
    background: #f8fbff;
    border-radius: 18px;
    border: 1px dashed #bfdbfe;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 20px;
}

.info-box {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 22px;
    padding: 18px;
    box-shadow: var(--shadow-soft);
}

.info-box span {
    display: block;
    color: var(--muted);
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .6px;
    margin-bottom: 8px;
}

.info-box strong {
    display: block;
    font-size: 24px;
    font-weight: 900;
}

@media (max-width: 1100px) {
    .app {
        grid-template-columns: 1fr;
    }

    .content-grid {
        grid-template-columns: 1fr;
    }

    .info-grid {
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
            <a href="schedule_config.php" class="active">Appointment Scheduling</a>
            <a href="manage_staff.php">Staff & Doctors</a>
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
        <div class="topbar">
            <div class="badge-pill">Schedule Configuration</div>
            <a href="dashboard.php" class="btn btn-danger">Back to Dashboard</a>
        </div>

        <section class="hero">
            <div class="badge-pill">Clinic Capacity Control</div>
            <h1>Manage clinic hours and consultation slots</h1>
            <p>
                Configure available clinic days, opening hours, closing hours, appointment intervals,
                and maximum patients per slot to control daily clinic capacity.
            </p>
        </section>

        <section class="info-grid">
            <div class="info-box">
                <span>Module</span>
                <strong>4.1</strong>
            </div>

            <div class="info-box">
                <span>Purpose</span>
                <strong>Scheduling</strong>
            </div>

            <div class="info-box">
                <span>Status</span>
                <strong>Active</strong>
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
                <h2>Create Schedule</h2>
                <p class="sub">Add clinic operating hours and consultation slot capacity.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Clinic Day</label>
                        <select name="clinic_day" required>
                            <option value="">Select day</option>
                            <option>Monday</option>
                            <option>Tuesday</option>
                            <option>Wednesday</option>
                            <option>Thursday</option>
                            <option>Friday</option>
                            <option>Saturday</option>
                            <option>Sunday</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Opening Time</label>
                        <input type="time" name="opening_time" required>
                    </div>

                    <div class="form-group">
                        <label>Closing Time</label>
                        <input type="time" name="closing_time" required>
                    </div>

                    <div class="form-group">
                        <label>Slot Minutes</label>
                        <input type="number" name="slot_minutes" placeholder="Example: 30" min="1" required>
                    </div>

                    <div class="form-group">
                        <label>Max Patients Per Slot</label>
                        <input type="number" name="max_patients" placeholder="Example: 5" min="1" required>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn">Save Schedule</button>
                </form>
            </div>

            <div class="card">
                <h2>Saved Schedules</h2>
                <p class="sub">Recently configured clinic schedule rules.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Opening</th>
                                <th>Closing</th>
                                <th>Slot</th>
                                <th>Capacity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $hasRows = false;
                        while ($row = $schedules->fetchArray(SQLITE3_ASSOC)):
                            $hasRows = true;
                        ?>
                            <tr>
                                <td><?php echo e($row['clinic_day']); ?></td>
                                <td><?php echo e($row['opening_time']); ?></td>
                                <td><?php echo e($row['closing_time']); ?></td>
                                <td><?php echo e($row['slot_minutes']); ?> mins</td>
                                <td><?php echo e($row['max_patients']); ?></td>
                                <td><span class="status-active"><?php echo e($row['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (!$hasRows): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty">No saved schedules yet.</div>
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