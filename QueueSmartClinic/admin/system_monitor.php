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

$db->exec("
CREATE TABLE IF NOT EXISTS activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    activity TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)");

$stmt = $db->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (:uid, :act)");
$stmt->bindValue(':uid', $userId, SQLITE3_INTEGER);
$stmt->bindValue(':act', 'Opened System Monitoring Dashboard', SQLITE3_TEXT);
$stmt->execute();

$totalToday = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE appointment_date = date('now')");
$waiting = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) IN ('waiting','scheduled','pending','approved')");
$inConsultation = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) = 'in consultation'");
$completed = $db->querySingle("SELECT COUNT(*) FROM appointments WHERE LOWER(status) = 'completed'");

$bottleneck = 'Normal';

if ($waiting >= 10) {
    $bottleneck = 'High queue volume detected';
} elseif ($waiting >= 5) {
    $bottleneck = 'Moderate waiting queue';
}

$queue = $db->query("
    SELECT *
    FROM appointments
    WHERE LOWER(status) IN ('waiting','scheduled','pending','approved','in consultation')
    ORDER BY appointment_date ASC, appointment_time ASC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html>
<head>
<title>System Monitor</title>
<style>
body{font-family:Inter,Arial;background:#eef4ff;margin:0;padding:30px;color:#0f172a}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px}
.card{background:#fff;border-radius:24px;padding:24px;box-shadow:0 10px 25px rgba(15,23,42,.08)}
.value{font-size:34px;font-weight:900}
.btn{padding:12px 18px;border-radius:12px;background:#2563eb;color:white;font-weight:800;text-decoration:none;display:inline-block;margin-bottom:20px}
table{width:100%;border-collapse:collapse}
th,td{padding:14px;border-bottom:1px solid #dbeafe;text-align:left}
.warning{background:#fef3c7;color:#92400e;padding:12px 16px;border-radius:12px;font-weight:800}
@media(max-width:900px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<a href="dashboard.php" class="btn">Back to Dashboard</a>

<h1>System Monitoring Dashboard</h1>
<p>Monitor queue system performance and identify bottlenecks.</p>
<br>

<section class="grid">
<div class="card">
<strong>Today's Appointments</strong>
<div class="value"><?php echo (int)$totalToday; ?></div>
</div>

<div class="card">
<strong>Waiting / Active</strong>
<div class="value"><?php echo (int)$waiting; ?></div>
</div>

<div class="card">
<strong>In Consultation</strong>
<div class="value"><?php echo (int)$inConsultation; ?></div>
</div>

<div class="card">
<strong>Completed</strong>
<div class="value"><?php echo (int)$completed; ?></div>
</div>
</section>

<div class="card">
<h2>Bottleneck Status</h2>
<p class="warning"><?php echo htmlspecialchars($bottleneck); ?></p>
</div>

<br>

<div class="card">
<h2>Current Queue / Active Appointments</h2>
<table>
<tr>
<th>Queue #</th>
<th>Service</th>
<th>Date</th>
<th>Time</th>
<th>Status</th>
</tr>
<?php while ($row = $queue->fetchArray(SQLITE3_ASSOC)): ?>
<tr>
<td><?php echo htmlspecialchars($row['queue_number'] ?? 'N/A'); ?></td>
<td><?php echo htmlspecialchars($row['service_name'] ?? $row['service'] ?? 'N/A'); ?></td>
<td><?php echo htmlspecialchars($row['appointment_date'] ?? 'N/A'); ?></td>
<td><?php echo htmlspecialchars($row['appointment_time'] ?? 'N/A'); ?></td>
<td><?php echo htmlspecialchars($row['status'] ?? 'N/A'); ?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

</body>
</html>