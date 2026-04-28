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

$backupSuccess = false;
$deleteSuccess = false;
$restoreSuccess = false;
$backupError = '';
$backupFile = '';

$dbPath = __DIR__ . '/../database/queuesmart.db';
$backupDir = __DIR__ . '/../backups';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['create_backup'])) {
        if (!file_exists($dbPath)) {
            $backupError = 'Database file not found.';
        } else {
            $filename = 'queuesmart_backup_' . date('Y-m-d_H-i-s') . '.db';
            $backupPath = $backupDir . '/' . $filename;

            if (copy($dbPath, $backupPath)) {
                $backupSuccess = true;
                $backupFile = $filename;
            } else {
                $backupError = 'Failed to create backup.';
            }
        }
    }

    if (isset($_POST['restore_backup'])) {
        $file = basename($_POST['restore_backup']);
        $backupPath = $backupDir . '/' . $file;

        if (is_file($backupPath) && pathinfo($backupPath, PATHINFO_EXTENSION) === 'db') {
            if (copy($backupPath, $dbPath)) {
                $restoreSuccess = true;
                $backupFile = $file;
            } else {
                $backupError = 'Failed to restore backup.';
            }
        } else {
            $backupError = 'Invalid backup file.';
        }
    }

    if (isset($_POST['delete_backup'])) {
        $file = basename($_POST['delete_backup']);
        $filePath = $backupDir . '/' . $file;

        if (is_file($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'db') {
            if (unlink($filePath)) {
                $deleteSuccess = true;
            } else {
                $backupError = 'Failed to delete backup.';
            }
        } else {
            $backupError = 'Invalid backup file.';
        }
    }
}

$backups = [];

if (is_dir($backupDir)) {
    $files = array_diff(scandir($backupDir, SCANDIR_SORT_DESCENDING), ['.', '..']);

    foreach ($files as $file) {
        $filePath = $backupDir . '/' . $file;

        if (is_file($filePath) && pathinfo($file, PATHINFO_EXTENSION) === 'db') {
            $backups[] = [
                'name' => $file,
                'date' => date('M d, Y h:i A', filemtime($filePath)),
                'size' => round(filesize($filePath) / 1024, 2) . ' KB'
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Backup & Recovery</title>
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
    box-shadow:0 18px 40px rgba(15,23,42,.18);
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

.backup-grid{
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

.backup-box{
    padding:22px;
    border-radius:20px;
    background:#f8fbff;
    border:1px dashed #93c5fd;
    margin-bottom:20px;
}

.backup-box strong{
    display:block;
    font-size:15px;
    margin-bottom:6px;
}

.backup-box span{
    color:#64748b;
    font-size:13px;
    line-height:1.5;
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
    transition:.2s ease;
}

.btn:hover{
    transform:translateY(-2px);
}

.restore-btn{
    border:none;
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
    padding:8px 13px;
    border-radius:999px;
    cursor:pointer;
    font-size:12px;
    font-weight:900;
    transition:.2s ease;
    white-space:nowrap;
}

.restore-btn:hover{
    background:#2563eb;
    color:white;
    transform:translateY(-1px);
}

.alert-error{
    padding:14px 18px;
    border-radius:16px;
    margin-bottom:18px;
    font-size:14px;
    font-weight:800;
    background:#fee2e2;
    color:#991b1b;
    border:1px solid #fecaca;
}

.info-list{
    display:grid;
    gap:14px;
}

.info-item{
    padding:16px;
    border-radius:18px;
    border:1px solid #e2e8f0;
    background:#f8fbff;
}

.info-item strong{
    display:block;
    font-size:14px;
    margin-bottom:5px;
}

.info-item span{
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

.backup-history{
    margin-top:22px;
}

.backup-history h3{
    font-size:17px;
    font-weight:900;
    margin-bottom:12px;
}

.backup-scroll{
    max-height:340px;
    overflow-y:auto;
    padding-right:8px;
}

.backup-scroll::-webkit-scrollbar{
    width:8px;
}

.backup-scroll::-webkit-scrollbar-track{
    background:#eaf2ff;
    border-radius:999px;
}

.backup-scroll::-webkit-scrollbar-thumb{
    background:linear-gradient(180deg,#2563eb,#0ea5e9);
    border-radius:999px;
}

.backup-item{
    padding:16px;
    border-radius:18px;
    background:#f8fbff;
    border:1px solid #dbeafe;
    margin-bottom:12px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
}

.backup-info strong{
    display:block;
    font-size:13px;
    margin-bottom:5px;
    word-break:break-all;
}

.backup-info span{
    color:#64748b;
    font-size:12px;
}

.backup-actions-row{
    display:flex;
    gap:8px;
    align-items:center;
}

.delete-btn{
    background:#fff1f2;
    color:#be123c;
    border:1px solid #fecdd3;
    padding:8px 13px;
    border-radius:999px;
    cursor:pointer;
    font-size:12px;
    font-weight:900;
    transition:.2s ease;
    white-space:nowrap;
}

.delete-btn:hover{
    background:#be123c;
    color:white;
    transform:translateY(-1px);
}

.empty{
    color:#64748b;
    font-size:14px;
    background:#f8fbff;
    padding:14px;
    border-radius:14px;
    border:1px solid #e2e8f0;
}

.popup-overlay,
.modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.55);
    backdrop-filter:blur(6px);
    align-items:center;
    justify-content:center;
    z-index:9999;
}

.popup-overlay{
    display:flex;
}

.modal-overlay{
    display:none;
}

.popup-box,
.modal-box{
    width:390px;
    max-width:90%;
    background:#ffffff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 25px 70px rgba(15,23,42,.28);
    animation:fadeScale .25s ease;
}

.popup-header{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:12px;
}

.popup-icon{
    width:42px;
    height:42px;
    border-radius:12px;
    background:#dcfce7;
    color:#16a34a;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    font-weight:900;
}

.popup-box h3{
    font-size:18px;
    font-weight:900;
    color:#0f172a;
}

.popup-box p{
    color:#64748b;
    font-size:13px;
    line-height:1.5;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    padding:12px;
    border-radius:12px;
    margin:12px 0 18px;
    word-break:break-all;
}

.popup-actions{
    display:flex;
    justify-content:flex-end;
}

.popup-actions button{
    border:none;
    background:#0f172a;
    color:white;
    padding:10px 18px;
    border-radius:10px;
    font-weight:800;
    cursor:pointer;
}

.modal-box{
    text-align:center;
}

.modal-icon{
    width:58px;
    height:58px;
    border-radius:50%;
    background:#fff1f2;
    color:#dc2626;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    font-weight:900;
    margin:0 auto 16px;
}

.restore-modal-icon{
    width:58px;
    height:58px;
    border-radius:50%;
    background:#eff6ff;
    color:#2563eb;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:30px;
    font-weight:900;
    margin:0 auto 16px;
}

.modal-box h3{
    font-size:22px;
    font-weight:900;
    margin-bottom:8px;
    color:#0f172a;
}

.modal-box p{
    color:#64748b;
    font-size:14px;
    line-height:1.6;
    margin-bottom:22px;
}

.modal-actions{
    display:flex;
    gap:10px;
}

.cancel-btn,
.confirm-delete-btn,
.confirm-restore-btn{
    flex:1;
    border:none;
    padding:12px;
    border-radius:14px;
    font-weight:900;
    cursor:pointer;
}

.cancel-btn{
    background:#f1f5f9;
    color:#334155;
}

.confirm-delete-btn{
    background:linear-gradient(135deg,#dc2626,#be123c);
    color:white;
}

.confirm-restore-btn{
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:white;
}

@keyframes fadeScale{
    from{
        opacity:0;
        transform:scale(.94);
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

    .backup-grid{
        grid-template-columns:1fr;
    }

    .header h1{
        font-size:30px;
    }

    .backup-item{
        align-items:flex-start;
        flex-direction:column;
    }
}
</style>
</head>

<body>

<?php if ($backupSuccess): ?>
<div id="popup" class="popup-overlay">
    <div class="popup-box">
        <div class="popup-header">
            <div class="popup-icon">✓</div>
            <h3>Backup created</h3>
        </div>

        <p><?php echo e($backupFile); ?></p>

        <div class="popup-actions">
            <button type="button" onclick="closePopup()">Close</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($deleteSuccess): ?>
<div id="popup" class="popup-overlay">
    <div class="popup-box">
        <div class="popup-header">
            <div class="popup-icon">✓</div>
            <h3>Backup deleted</h3>
        </div>

        <p>The backup file was deleted successfully.</p>

        <div class="popup-actions">
            <button type="button" onclick="closePopup()">Close</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($restoreSuccess): ?>
<div id="popup" class="popup-overlay">
    <div class="popup-box">
        <div class="popup-header">
            <div class="popup-icon">✓</div>
            <h3>Backup restored</h3>
        </div>

        <p><?php echo e($backupFile); ?></p>

        <div class="popup-actions">
            <button type="button" onclick="closePopup()">Close</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="deleteModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-icon">!</div>

        <h3>Delete Backup?</h3>
        <p>
            This backup file will be permanently removed.
            This action cannot be undone.
        </p>

        <div class="modal-actions">
            <button type="button" class="cancel-btn" onclick="closeDeleteModal()">Cancel</button>
            <button type="button" class="confirm-delete-btn" onclick="submitDeleteForm()">Delete</button>
        </div>
    </div>
</div>

<div id="restoreModal" class="modal-overlay">
    <div class="modal-box">
        <div class="restore-modal-icon">↺</div>

        <h3>Restore Backup?</h3>
        <p>
            This will replace the current database with the selected backup file.
            Make sure you want to continue.
        </p>

        <div class="modal-actions">
            <button type="button" class="cancel-btn" onclick="closeRestoreModal()">Cancel</button>
            <button type="button" class="confirm-restore-btn" onclick="submitRestoreForm()">Restore</button>
        </div>
    </div>
</div>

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
            <a href="system_config.php">Configuration</a>
            <a href="backup.php" class="active">Backup</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main">

        <section class="header">
            <h1>Backup & Recovery</h1>
            <p>Secure storage of patient and appointment data while preventing data loss.</p>
        </section>

        <?php if ($backupError): ?>
            <div class="alert-error"><?php echo e($backupError); ?></div>
        <?php endif; ?>

        <section class="backup-grid">

            <div class="card">
                <h2>Create Backup</h2>
                <p>Generate a backup copy of the system database and important records.</p>

                <div class="backup-box">
                    <strong>Manual Backup</strong>
                    <span>
                        Click the button below to create a backup of patient, appointment,
                        queue, and system data.
                    </span>
                </div>

                <form method="POST">
                    <button type="submit" name="create_backup" class="btn">
                        Create Backup
                    </button>
                </form>

                <div class="backup-history">
                    <h3>Backup History</h3>

                    <?php if (count($backups) > 0): ?>
                        <div class="backup-scroll">
                            <?php foreach ($backups as $backup): ?>
                                <div class="backup-item">
                                    <div class="backup-info">
                                        <strong><?php echo e($backup['name']); ?></strong>
                                        <span><?php echo e($backup['date']); ?> • <?php echo e($backup['size']); ?></span>
                                    </div>

                                    <div class="backup-actions-row">
                                        <form method="POST" class="restore-form">
                                            <input type="hidden" name="restore_backup" value="<?php echo e($backup['name']); ?>">
                                            <button type="button" class="restore-btn" onclick="openRestoreModal(this)">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" class="delete-form">
                                            <input type="hidden" name="delete_backup" value="<?php echo e($backup['name']); ?>">
                                            <button type="button" class="delete-btn" onclick="openDeleteModal(this)">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty">No backups created yet.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h2>Backup Overview</h2>
                <p>Backup and recovery areas required for system reliability.</p>

                <div class="info-list">
                    <div class="info-item">
                        <strong>Database Backup</strong>
                        <span>Stores a safe copy of patient and appointment records.</span>
                        <div class="status-pill">Available</div>
                    </div>

                    <div class="info-item">
                        <strong>Recovery Support</strong>
                        <span>Allows stored backup files to be used when data is lost or damaged.</span>
                        <div class="status-pill">Supported</div>
                    </div>

                    <div class="info-item">
                        <strong>Data Loss Prevention</strong>
                        <span>Protects system data by keeping backup copies for recovery.</span>
                        <div class="status-pill">Enabled</div>
                    </div>
                </div>
            </div>

        </section>

    </main>

</div>

<script>
let selectedDeleteForm = null;
let selectedRestoreForm = null;

function openDeleteModal(button){
    selectedDeleteForm = button.closest('form');
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal(){
    selectedDeleteForm = null;
    document.getElementById('deleteModal').style.display = 'none';
}

function submitDeleteForm(){
    if (selectedDeleteForm) {
        selectedDeleteForm.submit();
    }
}

function openRestoreModal(button){
    selectedRestoreForm = button.closest('form');
    document.getElementById('restoreModal').style.display = 'flex';
}

function closeRestoreModal(){
    selectedRestoreForm = null;
    document.getElementById('restoreModal').style.display = 'none';
}

function submitRestoreForm(){
    if (selectedRestoreForm) {
        selectedRestoreForm.submit();
    }
}

function closePopup(){
    const popup = document.getElementById('popup');

    if (popup) {
        popup.style.display = 'none';
    }
}
</script>

</body>
</html>