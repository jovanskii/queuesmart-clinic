<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'doctor') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new SQLite3(__DIR__ . '/../database.sqlite');

$fullName = $_SESSION['full_name'] ?? 'Doctor User';
$email = $_SESSION['email'] ?? 'doctor@queuesmart.com';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$db->exec("
CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    service TEXT,
    service_id INTEGER,
    service_name TEXT,
    appointment_date TEXT,
    appointment_time TEXT,
    status TEXT DEFAULT 'Scheduled',
    notes TEXT,
    queue_number INTEGER,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'], $_POST['action'])) {
    $appointmentId = (int)$_POST['appointment_id'];
    $action = $_POST['action'];

    if ($action === 'start') {
        $stmt = $db->prepare("UPDATE appointments SET status = 'In Consultation' WHERE id = :id");
        $stmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
        $stmt->execute();
    }

    if ($action === 'complete') {
        $notes = trim($_POST['notes'] ?? '');

        $stmt = $db->prepare("
            UPDATE appointments
            SET status = 'Completed', notes = :notes
            WHERE id = :id
        ");
        $stmt->bindValue(':notes', $notes, SQLITE3_TEXT);
        $stmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
        $stmt->execute();
    }

    header('Location: dashboard.php');
    exit();
}

$stmt = $db->prepare("
    SELECT *
    FROM appointments
    WHERE appointment_date = :today
      AND LOWER(status) IN ('scheduled', 'waiting', 'checked in', 'approved', 'in consultation')
    ORDER BY queue_number ASC, appointment_time ASC
");
$stmt->bindValue(':today', $today, SQLITE3_TEXT);
$patients = $stmt->execute();

$waitingCount = (int)$db->querySingle("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = '$today'
      AND LOWER(status) IN ('scheduled', 'waiting', 'checked in', 'approved')
");

$activeCount = (int)$db->querySingle("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = '$today'
      AND LOWER(status) = 'in consultation'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Dashboard | QueueSmart Clinic</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background:
        radial-gradient(circle at top left, rgba(37, 99, 235, .15), transparent 30%),
        linear-gradient(180deg, #eef4ff, #f8fbff);
    color: #0f172a;
}

.app {
    display: grid;
    grid-template-columns: 280px 1fr;
    min-height: 100vh;
}

.sidebar {
    background: linear-gradient(180deg, #0f172a, #1e293b);
    color: white;
    padding: 28px 22px;
}

.logo {
    font-size: 32px;
    font-weight: 900;
    margin-bottom: 6px;
}

.portal {
    color: #cbd5e1;
    font-size: 14px;
    margin-bottom: 28px;
}

.doctor-card {
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 22px;
    padding: 18px;
    margin-bottom: 28px;
}

.avatar {
    width: 55px;
    height: 55px;
    background: linear-gradient(135deg, #2563eb, #0ea5e9);
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    margin-bottom: 12px;
    font-size: 20px;
}

.doctor-card strong {
    display: block;
    margin-bottom: 6px;
}

.doctor-card span {
    display: block;
    font-size: 13px;
    color: #cbd5e1;
    word-break: break-word;
    line-height: 1.5;
}

.nav a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px 15px;
    border-radius: 14px;
    margin-bottom: 9px;
    font-weight: 800;
}

.nav a.active,
.nav a:hover {
    background: linear-gradient(135deg, #2563eb, #0ea5e9);
}

.main {
    padding: 30px;
}

.header {
    background: linear-gradient(135deg, #0f172a, #1e3a8a);
    color: white;
    border-radius: 30px;
    padding: 34px;
    margin-bottom: 24px;
    box-shadow: 0 20px 45px rgba(15, 23, 42, .12);
}

.header h1 {
    font-size: 38px;
    margin-bottom: 10px;
}

.header p {
    color: #dbeafe;
    line-height: 1.7;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.summary {
    background: white;
    border-radius: 24px;
    padding: 24px;
    border: 1px solid #dbeafe;
    box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
}

.summary span {
    color: #64748b;
    font-weight: 900;
    font-size: 13px;
    text-transform: uppercase;
}

.summary strong {
    display: block;
    font-size: 44px;
    color: #2563eb;
    margin-top: 8px;
}

.card {
    background: white;
    border-radius: 28px;
    padding: 26px;
    border: 1px solid #dbeafe;
    box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
}

.card h2 {
    margin-bottom: 8px;
    font-size: 25px;
}

.card p {
    color: #64748b;
    margin-bottom: 18px;
}

.table-wrap {
    overflow-x: auto;
    border: 1px solid #dbeafe;
    border-radius: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f8fbff;
    color: #64748b;
    text-align: left;
    padding: 15px;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: top;
    font-size: 14px;
}

tr:last-child td {
    border-bottom: none;
}

.badge {
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
    display: inline-block;
}

.scheduled,
.waiting,
.approved,
.checked {
    background: #fef3c7;
    color: #92400e;
}

.consultation {
    background: #dcfce7;
    color: #166534;
}

textarea {
    width: 100%;
    min-height: 95px;
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    resize: vertical;
    outline: none;
}

textarea:focus {
    border-color: #2563eb;
}

.btn {
    border: none;
    padding: 10px 14px;
    border-radius: 12px;
    font-weight: 900;
    cursor: pointer;
    margin-top: 8px;
}

.btn-start {
    background: #2563eb;
    color: white;
}

.btn-complete {
    background: #16a34a;
    color: white;
}

.btn:hover {
    opacity: .9;
}

.note-text {
    color: #64748b;
    font-weight: 700;
}

.ongoing {
    color: #16a34a;
    font-weight: 900;
}

.empty {
    text-align: center;
    color: #64748b;
    padding: 28px;
    font-weight: 700;
}

@media(max-width: 900px) {
    .app {
        grid-template-columns: 1fr;
    }

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .header h1 {
        font-size: 30px;
    }
}
</style>
</head>

<body>
<div class="app">

    <aside class="sidebar">
        <div class="logo">QueueSmart</div>
        <div class="portal">Doctor Portal</div>

        <div class="doctor-card">
            <div class="avatar"><?php echo e(strtoupper(substr($fullName, 0, 1))); ?></div>
            <strong><?php echo e($fullName); ?></strong>
            <span><?php echo e($email); ?></span>
            <span>Doctor / Healthcare Provider</span>
        </div>

        <nav class="nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="queue.php">Patient Queue</a>
            <a href="consultations.php">Consultations</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="header">
            <h1>Welcome, <?php echo e($fullName); ?></h1>
            <p>Manage today’s patient queue, start consultations, record notes, and update appointment status.</p>
        </section>

        <section class="summary-grid">
            <div class="summary">
                <span>Patients Waiting Today</span>
                <strong><?php echo e($waitingCount); ?></strong>
            </div>

            <div class="summary">
                <span>In Consultation</span>
                <strong><?php echo e($activeCount); ?></strong>
            </div>
        </section>

        <section class="card">
            <h2>Today’s Patient Queue</h2>
            <p>Patients are shown in queue order.</p>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Queue #</th>
                            <th>Patient ID</th>
                            <th>Service</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Consultation Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php $hasRows = false; ?>

                    <?php while ($row = $patients->fetchArray(SQLITE3_ASSOC)): ?>
                        <?php
                            $hasRows = true;
                            $status = strtolower(trim($row['status'] ?? 'scheduled'));

                            $badgeClass = 'scheduled';
                            if ($status === 'waiting') $badgeClass = 'waiting';
                            if ($status === 'approved') $badgeClass = 'approved';
                            if ($status === 'checked in') $badgeClass = 'checked';
                            if ($status === 'in consultation') $badgeClass = 'consultation';
                        ?>

                        <tr>
                            <td><strong><?php echo e($row['queue_number'] ?? 'N/A'); ?></strong></td>
                            <td><?php echo e($row['user_id'] ?? 'N/A'); ?></td>
                            <td><?php echo e($row['service_name'] ?? $row['service'] ?? 'N/A'); ?></td>
                            <td><?php echo e($row['appointment_time'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge <?php echo e($badgeClass); ?>">
                                    <?php echo e($row['status'] ?? 'Scheduled'); ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($status === 'in consultation'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="appointment_id" value="<?php echo e($row['id']); ?>">
                                        <input type="hidden" name="action" value="complete">

                                        <textarea name="notes" placeholder="Enter diagnosis, prescription, and recommendation..." required><?php echo e($row['notes'] ?? ''); ?></textarea>

                                        <button type="submit" class="btn btn-complete">
                                            Complete Consultation
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="note-text">Start consultation to add notes.</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($status !== 'in consultation'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="appointment_id" value="<?php echo e($row['id']); ?>">
                                        <input type="hidden" name="action" value="start">

                                        <button type="submit" class="btn btn-start">
                                            Start
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="ongoing">Ongoing</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    <?php if (!$hasRows): ?>
                        <tr>
                            <td colspan="7" class="empty">
                                No active patient queue for today.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>
</body>
</html>