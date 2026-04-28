<?php
session_start();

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

$consultations = $db->query("
    SELECT *
    FROM appointments
    WHERE LOWER(status) = 'completed'
    ORDER BY appointment_date DESC, appointment_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Consultations | QueueSmart Clinic</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f8ff;
    color: #0f172a;
}

.app {
    display: grid;
    grid-template-columns: 250px 1fr;
    min-height: 100vh;
}

.sidebar {
    background: #0f172a;
    color: white;
    padding: 26px 20px;
}

.logo {
    font-size: 30px;
    font-weight: 900;
    margin-bottom: 6px;
}

.portal {
    color: #cbd5e1;
    margin-bottom: 26px;
}

.doctor-card {
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 20px;
    padding: 18px;
    margin-bottom: 26px;
}

.avatar {
    width: 52px;
    height: 52px;
    background: #2563eb;
    border-radius: 16px;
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
    color: #cbd5e1;
    font-size: 13px;
    line-height: 1.5;
    word-break: break-word;
}

.nav a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px 16px;
    border-radius: 14px;
    margin-bottom: 10px;
    font-weight: 800;
}

.nav a.active,
.nav a:hover {
    background: #2563eb;
}

.main {
    padding: 32px;
}

.topbar {
    background: #1e3a8a;
    color: white;
    border-radius: 26px;
    padding: 30px;
    margin-bottom: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.topbar p {
    color: #dbeafe;
}

.date {
    background: white;
    color: #1e3a8a;
    padding: 12px 16px;
    border-radius: 14px;
    font-weight: 900;
    white-space: nowrap;
}

.card {
    background: white;
    border: 1px solid #dbeafe;
    border-radius: 26px;
    padding: 24px;
    box-shadow: 0 16px 35px rgba(15, 23, 42, .06);
}

.card h2 {
    font-size: 26px;
    margin-bottom: 6px;
}

.card p {
    color: #64748b;
    margin-bottom: 18px;
}

.table-wrap {
    overflow-x: auto;
    border: 1px solid #dbeafe;
    border-radius: 18px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f8fbff;
    color: #64748b;
    padding: 15px;
    text-align: left;
    font-size: 12px;
    text-transform: uppercase;
}

td {
    padding: 15px;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: top;
    font-weight: 700;
}

tr:last-child td {
    border-bottom: none;
}

.notes {
    max-width: 420px;
    color: #334155;
    line-height: 1.5;
    font-weight: 600;
}

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
    background: #dcfce7;
    color: #166534;
}

.empty {
    text-align: center;
    color: #64748b;
    padding: 28px;
}

@media(max-width: 900px) {
    .app {
        grid-template-columns: 1fr;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 14px;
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
            <a href="dashboard.php">Dashboard</a>
            <a href="queue.php">Patient Queue</a>
            <a href="consultations.php" class="active">Consultations</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="topbar">
            <div>
                <h1>Consultation Notes</h1>
                <p>Review completed patient consultations and medical notes.</p>
            </div>

            <div class="date">
                <?php echo e(date('F d, Y')); ?>
            </div>
        </section>

        <section class="card">
            <h2>Completed Consultations</h2>
            <p>Diagnosis, prescriptions, and recommendations recorded by the doctor.</p>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Service</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php $hasRows = false; ?>

                    <?php while ($row = $consultations->fetchArray(SQLITE3_ASSOC)): ?>
                        <?php $hasRows = true; ?>
                        <tr>
                            <td>Patient #<?php echo e($row['user_id'] ?? 'N/A'); ?></td>
                            <td><?php echo e($row['appointment_date'] ?? 'N/A'); ?></td>
                            <td><?php echo e($row['appointment_time'] ?? 'N/A'); ?></td>
                            <td><?php echo e($row['service_name'] ?? $row['service'] ?? 'N/A'); ?></td>
                            <td class="notes"><?php echo e($row['notes'] ?? 'No notes recorded.'); ?></td>
                            <td><span class="badge">Completed</span></td>
                        </tr>
                    <?php endwhile; ?>

                    <?php if (!$hasRows): ?>
                        <tr>
                            <td colspan="6" class="empty">
                                No completed consultations yet.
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