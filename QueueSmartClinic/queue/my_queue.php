<?php
require_once __DIR__ . '/../config/init.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$userId = (int)$_SESSION['user_id'];
$fullName = $_SESSION['fullname'] ?? 'Patient';

$success = $_SESSION['appointment_success'] ?? '';
$error = $_SESSION['appointment_error'] ?? '';
unset($_SESSION['appointment_success'], $_SESSION['appointment_error']);

try {
    $stmt = $conn->prepare("
        SELECT
            qe.id AS queue_entry_id,
            qe.queue_number,
            qe.status,
            qe.position_no,
            qe.eta_minutes,
            a.id AS appointment_id,
            a.service,
            a.appointment_date,
            a.appointment_time,
            a.provider_name
        FROM queue_entries qe
        JOIN appointments a ON qe.appointment_id = a.id
        WHERE a.user_id = :user_id
        ORDER BY qe.id DESC
        LIMIT 1
    ");

    $stmt->execute([':user_id' => $userId]);
    $queue = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die('Queue error: ' . htmlspecialchars($e->getMessage()));
}

function queueStatusClass($status) {
    $status = strtoupper(trim((string)$status));
    switch ($status) {
        case 'WAITING':
            return 'status waiting';
        case 'SERVING':
        case 'ACTIVE':
            return 'status active';
        case 'DONE':
        case 'CANCELLED':
            return 'status done';
        default:
            return 'status neutral';
    }
}

function queueStatusText($status) {
    $status = strtoupper(trim((string)$status));
    switch ($status) {
        case 'WAITING':
            return 'Waiting';
        case 'SERVING':
            return 'Now Serving';
        case 'ACTIVE':
            return 'Active';
        case 'DONE':
            return 'Done';
        case 'CANCELLED':
            return 'Cancelled';
        default:
            return 'Not Available';
    }
}

$hasActiveQueue = false;
if ($queue) {
    $currentStatus = strtoupper(trim((string)($queue['status'] ?? '')));
    $hasActiveQueue = in_array($currentStatus, ['WAITING', 'SERVING', 'ACTIVE'], true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Queue | QueueSmart Clinic</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Inter',sans-serif;
        }

        :root{
            --bg:#07111c;
            --bg-soft:#0d1828;
            --card:#122033;
            --card-soft:rgba(255,255,255,0.03);
            --text:#ffffff;
            --muted:#93a4b8;
            --border:rgba(255,255,255,0.08);
            --accent:#f08a4b;
            --accent-2:#ffb27d;
            --success:#4fd1a5;
            --warning:#f7b84b;
            --danger:#ff8a8a;
            --info:#73a8ff;
            --neutral:#9fb0c2;
            --shadow:0 18px 40px rgba(0,0,0,0.28);
        }

        body.light-mode{
            --bg:#eef4f9;
            --bg-soft:#e8eef5;
            --card:#ffffff;
            --card-soft:rgba(16,32,51,0.025);
            --text:#102033;
            --muted:#5f7287;
            --border:rgba(16,32,51,0.10);
            --accent:#e97730;
            --accent-2:#f2a06f;
            --success:#22a06b;
            --warning:#d79622;
            --danger:#d85a5a;
            --info:#2e78df;
            --neutral:#6c7d91;
            --shadow:0 14px 34px rgba(16,32,51,0.10);
        }

        body{
            min-height:100vh;
            background:
                radial-gradient(circle at top left, rgba(240,138,75,0.10), transparent 20%),
                radial-gradient(circle at bottom right, rgba(255,178,125,0.08), transparent 18%),
                linear-gradient(135deg,var(--bg) 0%, var(--bg-soft) 100%);
            color:var(--text);
        }

        a{
            text-decoration:none;
            color:inherit;
        }

        .page{
            max-width:1240px;
            margin:0 auto;
            padding:28px 20px 34px;
        }

        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:16px;
            flex-wrap:wrap;
            margin-bottom:22px;
            padding:18px 20px;
            border:1px solid var(--border);
            border-radius:24px;
            background:rgba(255,255,255,0.04);
            box-shadow:var(--shadow);
            backdrop-filter:blur(14px);
        }

        .title-block h1{
            font-size:30px;
            font-weight:800;
            letter-spacing:-1px;
            margin-bottom:6px;
        }

        .title-block p{
            color:var(--muted);
            font-size:14px;
        }

        .actions{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }

        .btn{
            border:none;
            border-radius:999px;
            padding:12px 18px;
            font-weight:700;
            font-size:14px;
            cursor:pointer;
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            transition:0.25s ease;
            background:rgba(255,255,255,0.03);
            color:var(--text);
            border:1px solid var(--border);
        }

        .btn-primary{
            background:linear-gradient(135deg,var(--accent),var(--accent-2));
            color:#fff;
            border:none;
            box-shadow:0 12px 28px rgba(240,138,75,0.24);
        }

        .btn-danger{
            background:rgba(255,138,138,0.10);
            color:var(--danger);
            border:1px solid rgba(255,138,138,0.28);
        }

        .btn-disabled{
            opacity:0.55;
            pointer-events:none;
            cursor:not-allowed;
        }

        .btn:hover{
            transform:translateY(-1px);
        }

        .message{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:16px;
            font-size:14px;
            border:1px solid;
        }

        .message.success{
            background:rgba(79,209,165,0.10);
            border-color:rgba(79,209,165,0.25);
            color:var(--success);
        }

        .message.error{
            background:rgba(255,123,123,0.10);
            border-color:rgba(255,123,123,0.25);
            color:var(--danger);
        }

        .queue-hero{
            display:grid;
            grid-template-columns:1.2fr 0.8fr;
            gap:18px;
            margin-bottom:18px;
        }

        .panel{
            background:rgba(255,255,255,0.045);
            border:1px solid var(--border);
            border-radius:28px;
            box-shadow:var(--shadow);
            backdrop-filter:blur(16px);
            -webkit-backdrop-filter:blur(16px);
        }

        .hero-main{
            padding:30px;
            position:relative;
            overflow:hidden;
        }

        .hero-main::before{
            content:"";
            position:absolute;
            width:300px;
            height:300px;
            right:-90px;
            top:-90px;
            border-radius:50%;
            background:rgba(240,138,75,0.12);
            filter:blur(12px);
        }

        .badge{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 14px;
            border-radius:999px;
            background:rgba(240,138,75,0.10);
            border:1px solid rgba(240,138,75,0.22);
            color:var(--accent);
            font-size:12px;
            font-weight:800;
            letter-spacing:0.8px;
            margin-bottom:18px;
            position:relative;
            z-index:1;
        }

        .hero-main h2{
            font-size:42px;
            line-height:1.02;
            letter-spacing:-1.6px;
            margin-bottom:14px;
            position:relative;
            z-index:1;
        }

        .hero-main h2 span{
            color:var(--accent);
        }

        .hero-main p{
            color:var(--muted);
            font-size:15px;
            line-height:1.8;
            max-width:650px;
            margin-bottom:22px;
            position:relative;
            z-index:1;
        }

        .hero-actions{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            position:relative;
            z-index:1;
        }

        .hero-side{
            padding:24px;
            display:grid;
            gap:14px;
        }

        .side-box{
            padding:18px;
            border-radius:20px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
        }

        .side-box .label{
            color:var(--muted);
            font-size:12px;
            margin-bottom:8px;
        }

        .side-box .value{
            font-size:24px;
            font-weight:800;
            line-height:1.1;
        }

        .side-box.large .value{
            font-size:42px;
            letter-spacing:-1px;
        }

        .status{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding:8px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
        }

        .status.waiting{
            background:rgba(247,184,75,0.12);
            color:var(--warning);
        }

        .status.active{
            background:rgba(79,209,165,0.12);
            color:var(--success);
        }

        .status.done{
            background:rgba(115,168,255,0.12);
            color:var(--info);
        }

        .status.neutral{
            background:rgba(255,255,255,0.08);
            color:var(--neutral);
        }

        .stats-grid{
            display:grid;
            grid-template-columns:repeat(4,1fr);
            gap:16px;
            margin-bottom:18px;
        }

        .stat-card{
            padding:22px 18px;
            background:rgba(255,255,255,0.045);
            border:1px solid var(--border);
            border-radius:24px;
            box-shadow:var(--shadow);
        }

        .stat-card .label{
            color:var(--muted);
            font-size:13px;
            margin-bottom:10px;
        }

        .stat-card .value{
            font-size:30px;
            font-weight:800;
            line-height:1;
            margin-bottom:8px;
        }

        .stat-card .hint{
            font-size:13px;
            color:var(--muted);
            line-height:1.6;
        }

        .bottom-grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:18px;
        }

        .card{
            padding:24px;
        }

        .card h3{
            font-size:22px;
            margin-bottom:16px;
            letter-spacing:-0.5px;
        }

        .detail-list{
            display:grid;
            gap:12px;
        }

        .detail-item{
            padding:16px;
            border-radius:18px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.02);
        }

        .detail-item .k{
            color:var(--muted);
            font-size:12px;
            margin-bottom:6px;
        }

        .detail-item .v{
            font-size:15px;
            font-weight:700;
            line-height:1.5;
            word-break:break-word;
        }

        .cta-list{
            display:grid;
            gap:12px;
        }

        .cta-link{
            padding:18px;
            border-radius:18px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
            transition:0.25s ease;
            display:block;
        }

        .cta-link:hover{
            transform:translateY(-2px);
            border-color:rgba(240,138,75,0.28);
            background:rgba(240,138,75,0.06);
        }

        .cta-link h4{
            font-size:16px;
            margin-bottom:6px;
        }

        .cta-link p{
            color:var(--muted);
            font-size:13px;
            line-height:1.6;
        }

        .cta-button{
            width:100%;
            text-align:left;
            cursor:pointer;
            color:var(--text);
            font:inherit;
        }

        .modal-overlay{
            position:fixed;
            inset:0;
            background:rgba(7,17,28,0.55);
            display:none;
            align-items:center;
            justify-content:center;
            z-index:9999;
            padding:20px;
        }

        .modal-overlay.active{
            display:flex;
        }

        .modal-box{
            width:min(100%, 420px);
            background:var(--card);
            border:1px solid var(--border);
            border-radius:24px;
            box-shadow:var(--shadow);
            padding:24px;
        }

        body.light-mode .modal-box{
            background:#ffffff;
        }

        .modal-box h3{
            font-size:24px;
            margin-bottom:10px;
            letter-spacing:-0.5px;
        }

        .modal-box p{
            color:var(--muted);
            font-size:14px;
            line-height:1.7;
            margin-bottom:20px;
        }

        .modal-actions{
            display:flex;
            justify-content:flex-end;
            gap:10px;
            flex-wrap:wrap;
        }

        @media (max-width: 1100px){
            .queue-hero,
            .bottom-grid{
                grid-template-columns:1fr;
            }

            .stats-grid{
                grid-template-columns:1fr 1fr;
            }
        }

        @media (max-width: 680px){
            .page{
                padding:18px 14px 28px;
            }

            .hero-main,
            .hero-side,
            .card{
                padding:22px 18px;
            }

            .title-block h1{
                font-size:26px;
            }

            .hero-main h2{
                font-size:34px;
            }

            .stats-grid{
                grid-template-columns:1fr;
            }
        }
    </style>
</head>
<body id="body">

<div class="page">
    <div class="topbar">
        <div class="title-block">
            <h1>My Queue</h1>
            <p>Monitor your queue number, appointment schedule, and visit status in one place.</p>
        </div>

        <div class="actions">
            <a href="/dashboard.php" class="btn">← Back to Dashboard</a>
            <button class="btn" type="button" onclick="toggleTheme()" id="themeToggle">🌙 Dark</button>

            <?php if ($hasActiveQueue): ?>
                <a href="javascript:void(0)" class="btn btn-primary btn-disabled">Book Appointment</a>
            <?php else: ?>
                <a href="/appointment/book.php" class="btn btn-primary">Book Appointment</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <section class="queue-hero">
        <div class="panel hero-main">
            <?php if ($queue): ?>
                <div class="badge">ACTIVE QUEUE RECORD</div>
                <h2>Hello, <span><?php echo htmlspecialchars($fullName); ?></span></h2>
                <p>
                    Your latest queue information is shown below. Keep this page open to monitor your queue number,
                    current status, estimated wait, and appointment details.
                </p>

                <div class="hero-actions">
                    <span class="<?php echo queueStatusClass($queue['status'] ?? ''); ?>">
                        <?php echo htmlspecialchars(queueStatusText($queue['status'] ?? '')); ?>
                    </span>

                    <?php if ($hasActiveQueue): ?>
                        <button type="button" class="btn btn-danger" onclick="openCancelModal()">
                            Cancel Queue
                        </button>

                        <a href="/appointment/reschedule.php" class="btn">
                            Reschedule
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="badge">NO ACTIVE QUEUE</div>
                <h2>Hello, <span><?php echo htmlspecialchars($fullName); ?></span></h2>
                <p>
                    You do not have an active queue record yet. Book an appointment first so the clinic can generate
                    your queue number and visit schedule.
                </p>

                <div class="hero-actions">
                    <a href="/appointment/book.php" class="btn btn-primary">Create Appointment</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel hero-side">
            <div class="side-box large">
                <div class="label">Queue Number</div>
                <div class="value"><?php echo htmlspecialchars($queue['queue_number'] ?? '---'); ?></div>
            </div>

            <div class="side-box">
                <div class="label">Current Status</div>
                <div class="value">
                    <?php if ($queue): ?>
                        <span class="<?php echo queueStatusClass($queue['status'] ?? ''); ?>">
                            <?php echo htmlspecialchars(queueStatusText($queue['status'] ?? '')); ?>
                        </span>
                    <?php else: ?>
                        <span class="status neutral">Not Available</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="side-box">
                <div class="label">Estimated Wait</div>
                <div class="value">
                    <?php
                    if ($queue && isset($queue['eta_minutes']) && $queue['eta_minutes'] !== null) {
                        echo htmlspecialchars($queue['eta_minutes']) . ' mins';
                    } else {
                        echo '—';
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>

    <section class="stats-grid">
        <div class="stat-card">
            <div class="label">Position</div>
            <div class="value"><?php echo htmlspecialchars($queue['position_no'] ?? '—'); ?></div>
            <div class="hint">Your current place in the active queue line.</div>
        </div>

        <div class="stat-card">
            <div class="label">Service</div>
            <div class="value" style="font-size:22px;"><?php echo htmlspecialchars($queue['service'] ?? 'No service yet'); ?></div>
            <div class="hint">Selected clinic service for your appointment.</div>
        </div>

        <div class="stat-card">
            <div class="label">Provider</div>
            <div class="value" style="font-size:22px;"><?php echo htmlspecialchars(($queue && !empty($queue['provider_name'])) ? $queue['provider_name'] : 'Not assigned'); ?></div>
            <div class="hint">Doctor or provider assigned for your visit.</div>
        </div>

        <div class="stat-card">
            <div class="label">Appointment Time</div>
            <div class="value" style="font-size:22px;"><?php echo htmlspecialchars($queue['appointment_time'] ?? 'Not scheduled'); ?></div>
            <div class="hint">Your preferred appointment schedule.</div>
        </div>
    </section>

    <section class="bottom-grid">
        <div class="panel card">
            <h3>Appointment Details</h3>

            <div class="detail-list">
                <div class="detail-item">
                    <div class="k">Appointment Date</div>
                    <div class="v"><?php echo htmlspecialchars($queue['appointment_date'] ?? 'Not scheduled'); ?></div>
                </div>

                <div class="detail-item">
                    <div class="k">Appointment Time</div>
                    <div class="v"><?php echo htmlspecialchars($queue['appointment_time'] ?? 'Not scheduled'); ?></div>
                </div>

                <div class="detail-item">
                    <div class="k">Queue Number</div>
                    <div class="v"><?php echo htmlspecialchars($queue['queue_number'] ?? 'No queue yet'); ?></div>
                </div>

                <div class="detail-item">
                    <div class="k">Provider</div>
                    <div class="v"><?php echo htmlspecialchars(($queue && !empty($queue['provider_name'])) ? $queue['provider_name'] : 'Not assigned'); ?></div>
                </div>
            </div>
        </div>

        <div class="panel card">
            <h3>Quick Queue Actions</h3>

            <div class="cta-list">
                <?php if ($hasActiveQueue): ?>
                    <button type="button" class="cta-link cta-button" onclick="openCancelModal()">
                        <h4>Cancel Active Queue</h4>
                        <p>Remove your current active queue so you can create a new appointment later.</p>
                    </button>

                    <a href="/appointment/reschedule.php" class="cta-link">
                        <h4>Reschedule Appointment</h4>
                        <p>Change your current appointment schedule without creating a new booking manually.</p>
                    </a>
                <?php endif; ?>

                <a href="/dashboard.php" class="cta-link">
                    <h4>Return to Dashboard</h4>
                    <p>Go back to your dashboard to review your patient account and queue overview.</p>
                </a>

                <a href="/queue/my_queue.php" class="cta-link">
                    <h4>Refresh Queue Page</h4>
                    <p>Reload this page to check updated queue details and clinic visit status.</p>
                </a>

                <?php if (!$hasActiveQueue): ?>
                    <a href="/appointment/book.php" class="cta-link">
                        <h4>Book New Appointment</h4>
                        <p>Create a new appointment request now that you do not have an active queue.</p>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <h3>Cancel Queue?</h3>
        <p>
            This will remove your current active queue record. You can still book again later or reschedule if needed.
        </p>

        <div class="modal-actions">
            <button type="button" class="btn" onclick="closeCancelModal()">Keep Queue</button>
            <a href="cancel_queue.php" class="btn btn-danger">Yes, Cancel</a>
        </div>
    </div>
</div>

<script>
function toggleTheme() {
    const body = document.getElementById('body');
    const themeBtn = document.getElementById('themeToggle');

    body.classList.toggle('light-mode');

    if (body.classList.contains('light-mode')) {
        localStorage.setItem('qs_theme', 'light');
        themeBtn.textContent = '☀ Light';
    } else {
        localStorage.setItem('qs_theme', 'dark');
        themeBtn.textContent = '🌙 Dark';
    }
}

function openCancelModal() {
    document.getElementById('cancelModal').classList.add('active');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('active');
}

window.addEventListener('click', function(e) {
    const modal = document.getElementById('cancelModal');
    if (e.target === modal) {
        closeCancelModal();
    }
});

window.onload = function () {
    const savedTheme = localStorage.getItem('qs_theme');
    const themeBtn = document.getElementById('themeToggle');

    if (savedTheme === 'light') {
        document.getElementById('body').classList.add('light-mode');
        themeBtn.textContent = '☀ Light';
    } else {
        themeBtn.textContent = '🌙 Dark';
    }
};
</script>

</body>
</html>