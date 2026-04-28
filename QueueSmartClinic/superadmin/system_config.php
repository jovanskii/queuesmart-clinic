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

$saved = false;

$dbPath = __DIR__ . '/../database/queuesmart.db';

if (!file_exists(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0777, true);
}

$db = new SQLite3($dbPath);

$db->exec("
    CREATE TABLE IF NOT EXISTS system_config (
        id INTEGER PRIMARY KEY,
        max_queue INTEGER NOT NULL DEFAULT 50,
        queue_start_time TEXT NOT NULL DEFAULT '08:00',
        queue_end_time TEXT NOT NULL DEFAULT '17:00',
        priority_queue TEXT NOT NULL DEFAULT 'enabled',
        scheduling_logic TEXT NOT NULL DEFAULT 'appointment_based',
        notifications TEXT NOT NULL DEFAULT 'enabled',
        email_notifications TEXT NOT NULL DEFAULT 'enabled',
        sms_notifications TEXT NOT NULL DEFAULT 'disabled'
    )
");

$columns = [];
$result = $db->query("PRAGMA table_info(system_config)");
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $columns[] = $row['name'];
}

if (!in_array('queue_start_time', $columns)) {
    $db->exec("ALTER TABLE system_config ADD COLUMN queue_start_time TEXT NOT NULL DEFAULT '08:00'");
}

if (!in_array('queue_end_time', $columns)) {
    $db->exec("ALTER TABLE system_config ADD COLUMN queue_end_time TEXT NOT NULL DEFAULT '17:00'");
}

if (!in_array('priority_queue', $columns)) {
    $db->exec("ALTER TABLE system_config ADD COLUMN priority_queue TEXT NOT NULL DEFAULT 'enabled'");
}

if (!in_array('email_notifications', $columns)) {
    $db->exec("ALTER TABLE system_config ADD COLUMN email_notifications TEXT NOT NULL DEFAULT 'enabled'");
}

if (!in_array('sms_notifications', $columns)) {
    $db->exec("ALTER TABLE system_config ADD COLUMN sms_notifications TEXT NOT NULL DEFAULT 'disabled'");
}

$db->exec("
    INSERT OR IGNORE INTO system_config 
    (
        id,
        max_queue,
        queue_start_time,
        queue_end_time,
        priority_queue,
        scheduling_logic,
        notifications,
        email_notifications,
        sms_notifications
    )
    VALUES 
    (
        1,
        50,
        '08:00',
        '17:00',
        'enabled',
        'appointment_based',
        'enabled',
        'enabled',
        'disabled'
    )
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maxQueue = (int)($_POST['max_queue'] ?? 50);
    $queueStartTime = $_POST['queue_start_time'] ?? '08:00';
    $queueEndTime = $_POST['queue_end_time'] ?? '17:00';
    $priorityQueue = $_POST['priority_queue'] ?? 'enabled';
    $scheduling = $_POST['scheduling_logic'] ?? 'appointment_based';
    $notifications = $_POST['notifications'] ?? 'enabled';
    $emailNotifications = $_POST['email_notifications'] ?? 'enabled';
    $smsNotifications = $_POST['sms_notifications'] ?? 'disabled';

    $stmt = $db->prepare("
        UPDATE system_config
        SET max_queue = :max_queue,
            queue_start_time = :queue_start_time,
            queue_end_time = :queue_end_time,
            priority_queue = :priority_queue,
            scheduling_logic = :scheduling_logic,
            notifications = :notifications,
            email_notifications = :email_notifications,
            sms_notifications = :sms_notifications
        WHERE id = 1
    ");

    $stmt->bindValue(':max_queue', $maxQueue, SQLITE3_INTEGER);
    $stmt->bindValue(':queue_start_time', $queueStartTime, SQLITE3_TEXT);
    $stmt->bindValue(':queue_end_time', $queueEndTime, SQLITE3_TEXT);
    $stmt->bindValue(':priority_queue', $priorityQueue, SQLITE3_TEXT);
    $stmt->bindValue(':scheduling_logic', $scheduling, SQLITE3_TEXT);
    $stmt->bindValue(':notifications', $notifications, SQLITE3_TEXT);
    $stmt->bindValue(':email_notifications', $emailNotifications, SQLITE3_TEXT);
    $stmt->bindValue(':sms_notifications', $smsNotifications, SQLITE3_TEXT);

    if ($stmt->execute()) {
        $saved = true;
    }
}

$result = $db->query("SELECT * FROM system_config WHERE id = 1");
$config = $result->fetchArray(SQLITE3_ASSOC);

$maxQueue = $config['max_queue'] ?? 50;
$queueStartTime = $config['queue_start_time'] ?? '08:00';
$queueEndTime = $config['queue_end_time'] ?? '17:00';
$priorityQueue = $config['priority_queue'] ?? 'enabled';
$scheduling = $config['scheduling_logic'] ?? 'appointment_based';
$notifications = $config['notifications'] ?? 'enabled';
$emailNotifications = $config['email_notifications'] ?? 'enabled';
$smsNotifications = $config['sms_notifications'] ?? 'disabled';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Configuration</title>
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
    overflow:hidden;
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

.config-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:22px;
}

.card{
    background:white;
    border:1px solid #dbeafe;
    border-radius:24px;
    padding:24px;
    box-shadow:0 16px 35px rgba(15,23,42,.08);
}

.card h2{
    font-size:22px;
    font-weight:900;
    margin-bottom:6px;
}

.card p{
    color:#64748b;
    font-size:14px;
    line-height:1.6;
    margin-bottom:20px;
}

.section-title{
    font-size:15px;
    font-weight:900;
    margin:22px 0 14px;
    color:#1e3a8a;
    padding-bottom:8px;
    border-bottom:1px solid #dbeafe;
}

.form-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

.form-group{
    margin-bottom:18px;
}

label{
    display:block;
    font-size:13px;
    font-weight:900;
    color:#334155;
    margin-bottom:8px;
}

input,
select{
    width:100%;
    padding:13px 14px;
    border:1px solid #cbd5e1;
    border-radius:14px;
    font-size:14px;
    outline:none;
    background:#f8fbff;
}

input:focus,
select:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 4px rgba(37,99,235,.12);
    background:white;
}

.btn{
    border:none;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:white;
    padding:13px 18px;
    border-radius:14px;
    font-size:14px;
    font-weight:900;
    cursor:pointer;
    box-shadow:0 12px 24px rgba(37,99,235,.25);
}

.btn:hover{
    transform:translateY(-2px);
}

.setting-list{
    display:grid;
    gap:14px;
}

.setting-item{
    padding:16px;
    border-radius:18px;
    border:1px solid #e2e8f0;
    background:#f8fbff;
}

.setting-item strong{
    display:block;
    font-size:14px;
    margin-bottom:5px;
}

.setting-item span{
    color:#64748b;
    font-size:13px;
    line-height:1.5;
}

.status-pill{
    display:inline-flex;
    margin-top:10px;
    background:#eff6ff;
    color:#2563eb;
    padding:7px 11px;
    border-radius:999px;
    font-size:12px;
    font-weight:900;
}

.popup-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,0.55);
    backdrop-filter:blur(6px);
    display:flex;
    align-items:center;
    justify-content:center;
    z-index:9999;
}

.popup-box{
    width:380px;
    background:#ffffff;
    border-radius:16px;
    padding:26px 28px;
    text-align:left;
    box-shadow:0 20px 60px rgba(0,0,0,0.15);
    animation:fadeScale .25s ease;
}

.popup-header{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:10px;
}

.popup-icon{
    width:40px;
    height:40px;
    border-radius:10px;
    background:#e6f9f0;
    color:#16a34a;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:20px;
    font-weight:900;
}

.popup-box h3{
    font-size:17px;
    font-weight:800;
    color:#0f172a;
    margin:0;
}

.popup-box p{
    font-size:13px;
    color:#64748b;
    margin:6px 0 18px;
    line-height:1.5;
}

.popup-actions{
    display:flex;
    justify-content:flex-end;
}

.popup-box button{
    border:none;
    background:#0f172a;
    color:white;
    padding:8px 16px;
    border-radius:8px;
    font-size:13px;
    font-weight:700;
    cursor:pointer;
}

.popup-box button:hover{
    background:#1e293b;
}

@keyframes fadeScale{
    from{
        opacity:0;
        transform:scale(.95);
    }
    to{
        opacity:1;
        transform:scale(1);
    }
}

@media(max-width:900px){
    .app{
        grid-template-columns:1fr;
    }

    .config-grid,
    .form-row{
        grid-template-columns:1fr;
    }

    .header h1{
        font-size:30px;
    }
}
</style>
</head>

<body>

<?php if ($saved): ?>
<div id="popup" class="popup-overlay">
    <div class="popup-box">
        <div class="popup-header">
            <div class="popup-icon">✓</div>
            <h3>Settings saved</h3>
        </div>

        <p>Your queue rules, scheduling logic, and notification settings have been updated.</p>

        <div class="popup-actions">
            <button onclick="closePopup()">Close</button>
        </div>
    </div>
</div>
<?php endif; ?>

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
            <a href="audit_trail.php">Audit Trail</a>
            <a href="system_config.php" class="active">Configuration</a>
            <a href="backup.php">Backup</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="header">
            <h1>System Configuration</h1>

            <p>
                Manage queue rules, scheduling logic, and notifications.
                Ensures system flexibility.
            </p>
        </section>

        <section class="config-grid">

            <div class="card">
                <h2>Configuration Settings</h2>
                <p>Update queue rules, scheduling logic, and notification settings.</p>

                <form method="POST">

                    <div class="section-title">Queue Rules</div>

                    <div class="form-group">
                        <label>Maximum Queue Per Day</label>
                        <input type="number" name="max_queue" value="<?php echo e($maxQueue); ?>" min="1">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Queue Start Time</label>
                            <input type="time" name="queue_start_time" value="<?php echo e($queueStartTime); ?>">
                        </div>

                        <div class="form-group">
                            <label>Queue End Time</label>
                            <input type="time" name="queue_end_time" value="<?php echo e($queueEndTime); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Priority Queue</label>
                        <select name="priority_queue">
                            <option value="enabled" <?php if ($priorityQueue === 'enabled') echo 'selected'; ?>>
                                Enabled
                            </option>
                            <option value="disabled" <?php if ($priorityQueue === 'disabled') echo 'selected'; ?>>
                                Disabled
                            </option>
                        </select>
                    </div>

                    <div class="section-title">Scheduling Logic</div>

                    <div class="form-group">
                        <label>Scheduling Type</label>
                        <select name="scheduling_logic">
                            <option value="walk_in_based" <?php if ($scheduling === 'walk_in_based') echo 'selected'; ?>>
                                Walk-in Based
                            </option>
                            <option value="appointment_based" <?php if ($scheduling === 'appointment_based') echo 'selected'; ?>>
                                Appointment-Based
                            </option>
                            <option value="hybrid" <?php if ($scheduling === 'hybrid') echo 'selected'; ?>>
                                Hybrid
                            </option>
                        </select>
                    </div>

                    <div class="section-title">Notifications</div>

                    <div class="form-group">
                        <label>Main Notifications</label>
                        <select name="notifications">
                            <option value="enabled" <?php if ($notifications === 'enabled') echo 'selected'; ?>>
                                Enabled
                            </option>
                            <option value="disabled" <?php if ($notifications === 'disabled') echo 'selected'; ?>>
                                Disabled
                            </option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Notifications</label>
                            <select name="email_notifications">
                                <option value="enabled" <?php if ($emailNotifications === 'enabled') echo 'selected'; ?>>
                                    Enabled
                                </option>
                                <option value="disabled" <?php if ($emailNotifications === 'disabled') echo 'selected'; ?>>
                                    Disabled
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>SMS Notifications</label>
                            <select name="sms_notifications">
                                <option value="enabled" <?php if ($smsNotifications === 'enabled') echo 'selected'; ?>>
                                    Enabled
                                </option>
                                <option value="disabled" <?php if ($smsNotifications === 'disabled') echo 'selected'; ?>>
                                    Disabled
                                </option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn">Save Settings</button>

                </form>
            </div>

            <div class="card">
                <h2>System Rules Overview</h2>
                <p>Current configuration areas required for the MVP.</p>

                <div class="setting-list">
                    <div class="setting-item">
                        <strong>Queue Rules</strong>
                        <span>
                            Controls daily queue limit, operating queue time, and priority queue access.
                        </span>
                        <div class="status-pill">Configurable</div>
                    </div>

                    <div class="setting-item">
                        <strong>Scheduling Logic</strong>
                        <span>
                            Defines whether the system follows walk-in, appointment-based, or hybrid scheduling.
                        </span>
                        <div class="status-pill">Configurable</div>
                    </div>

                    <div class="setting-item">
                        <strong>Notifications</strong>
                        <span>
                            Controls main alerts, email updates, and SMS notification availability.
                        </span>
                        <div class="status-pill">Configurable</div>
                    </div>

                    <div class="setting-item">
                        <strong>System Flexibility</strong>
                        <span>
                            Allows system administrators to adjust rules based on clinic or organization needs.
                        </span>
                        <div class="status-pill">Enabled</div>
                    </div>
                </div>
            </div>

        </section>

    </main>

</div>

<script>
function closePopup(){
    const popup = document.getElementById('popup');
    if (popup) {
        popup.style.display = 'none';
    }
}
</script>

</body>
</html>