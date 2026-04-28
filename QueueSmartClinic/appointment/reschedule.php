<?php
require_once __DIR__ . '/../config/init.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$fullName = $_SESSION['fullname'] ?? 'Patient';

$error = $_SESSION['appointment_error'] ?? '';
$success = $_SESSION['appointment_success'] ?? '';

unset($_SESSION['appointment_error'], $_SESSION['appointment_success']);

try {
    $stmt = $conn->prepare("
        SELECT
            a.id,
            a.service,
            a.appointment_date,
            a.appointment_time,
            a.provider_name,
            a.emergency_contact,
            a.notes,
            qe.id AS queue_entry_id,
            qe.queue_number,
            qe.status AS queue_status,
            qe.position_no,
            qe.eta_minutes
        FROM appointments a
        LEFT JOIN queue_entries qe ON qe.appointment_id = a.id
        WHERE a.user_id = :user_id
        ORDER BY a.id DESC
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $userId]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        $_SESSION['appointment_error'] = "No appointment found to reschedule.";
        header('Location: ../queue/my_queue.php');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $service  = trim($_POST['service'] ?? '');
        $date     = trim($_POST['appointment_date'] ?? '');
        $time     = trim($_POST['appointment_time'] ?? '');
        $provider = trim($_POST['provider_name'] ?? '');
        $contact  = trim($_POST['emergency_contact'] ?? '');
        $notes    = trim($_POST['notes'] ?? '');

        if ($service === '' || $date === '' || $time === '') {
            $_SESSION['appointment_error'] = "Please fill all required fields.";
            header('Location: reschedule.php');
            exit();
        }

        $conn->beginTransaction();

        /*
        |--------------------------------------------------------------------------
        | UPDATE APPOINTMENT
        |--------------------------------------------------------------------------
        */
        $stmt = $conn->prepare("
            UPDATE appointments
            SET service = ?,
                appointment_date = ?,
                appointment_time = ?,
                provider_name = ?,
                emergency_contact = ?,
                notes = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $service,
            $date,
            $time,
            $provider,
            $contact,
            $notes,
            $appointment['id']
        ]);

        /*
        |--------------------------------------------------------------------------
        | OPTIONAL: UPDATE ETA FOR ACTIVE QUEUE
        |--------------------------------------------------------------------------
        | Simple rule: ETA = (position_no - 1) * 5
        */
        $queueStatus = strtoupper(trim((string)($appointment['queue_status'] ?? '')));
        $positionNo = (int)($appointment['position_no'] ?? 0);

        if (!empty($appointment['queue_entry_id']) && in_array($queueStatus, ['WAITING', 'SERVING', 'ACTIVE'], true)) {
            $newEta = max(0, ($positionNo - 1) * 5);

            $stmt = $conn->prepare("
                UPDATE queue_entries
                SET eta_minutes = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $newEta,
                $appointment['queue_entry_id']
            ]);
        }

        $conn->commit();

        $_SESSION['appointment_success'] = "Appointment rescheduled successfully.";
        header('Location: ../queue/my_queue.php');
        exit();
    }

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    die('Reschedule error: ' . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reschedule Appointment | QueueSmart Clinic</title>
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
            --danger:#ff8a8a;
            --warning:#f7b84b;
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
            --danger:#d85a5a;
            --warning:#d79622;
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
            padding:26px 20px 34px;
        }

        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:16px;
            flex-wrap:wrap;
            margin-bottom:18px;
            padding:18px 20px;
            border:1px solid var(--border);
            border-radius:24px;
            background:rgba(255,255,255,0.04);
            box-shadow:var(--shadow);
            backdrop-filter:blur(14px);
        }

        .brand h1{
            font-size:30px;
            font-weight:800;
            letter-spacing:-1px;
            margin-bottom:6px;
        }

        .brand p{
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

        .btn:hover{
            transform:translateY(-1px);
        }

        .layout{
            display:grid;
            grid-template-columns:1.02fr 0.98fr;
            gap:18px;
        }

        .panel{
            background:rgba(255,255,255,0.045);
            border:1px solid var(--border);
            border-radius:28px;
            box-shadow:var(--shadow);
            backdrop-filter:blur(16px);
            -webkit-backdrop-filter:blur(16px);
        }

        .left-panel{
            padding:30px;
            position:relative;
            overflow:hidden;
        }

        .left-panel::before{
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

        .hero{
            position:relative;
            z-index:1;
            margin-bottom:20px;
        }

        .hero h2{
            font-size:44px;
            line-height:1.02;
            letter-spacing:-1.7px;
            margin-bottom:14px;
        }

        .hero h2 span{
            color:var(--accent);
        }

        .hero p{
            color:var(--muted);
            font-size:15px;
            line-height:1.8;
            max-width:620px;
        }

        .summary-grid{
            position:relative;
            z-index:1;
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px;
            margin-bottom:14px;
        }

        .summary-card{
            padding:18px;
            border-radius:22px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
        }

        .summary-card .label{
            color:var(--muted);
            font-size:12px;
            margin-bottom:8px;
        }

        .summary-card .value{
            font-size:24px;
            font-weight:800;
            line-height:1.15;
        }

        .summary-card .value.small{
            font-size:18px;
        }

        .summary-list{
            position:relative;
            z-index:1;
            display:grid;
            gap:12px;
        }

        .summary-item{
            padding:16px;
            border-radius:18px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.02);
        }

        .summary-item .k{
            color:var(--muted);
            font-size:12px;
            margin-bottom:6px;
        }

        .summary-item .v{
            font-size:15px;
            font-weight:700;
            line-height:1.5;
            word-break:break-word;
        }

        .right-panel{
            padding:28px;
        }

        .form-header{
            margin-bottom:20px;
        }

        .form-header h3{
            font-size:34px;
            margin-bottom:8px;
            letter-spacing:-1px;
        }

        .sub{
            color:var(--muted);
            font-size:14px;
            line-height:1.7;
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

        .form-shell{
            border:1px solid var(--border);
            border-radius:24px;
            padding:18px;
            background:rgba(255,255,255,0.025);
        }

        .group-title{
            font-size:13px;
            font-weight:800;
            letter-spacing:0.6px;
            color:var(--accent);
            margin-bottom:14px;
            text-transform:uppercase;
        }

        .form-group{
            margin-bottom:16px;
        }

        .form-row{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px;
        }

        label{
            display:block;
            margin-bottom:8px;
            font-size:14px;
            font-weight:700;
            color:var(--text);
        }

        .form-control{
            width:100%;
            padding:15px 16px;
            border-radius:16px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
            color:var(--text);
            font-size:15px;
            outline:none;
            transition:0.25s ease;
            appearance:none;
            -webkit-appearance:none;
            -moz-appearance:none;
        }

        .form-control:focus{
            border-color:rgba(240,138,75,0.7);
            box-shadow:0 0 0 4px rgba(240,138,75,0.12);
        }

        .select-wrap{
            position:relative;
        }

        .select-wrap::after{
            content:"⌄";
            position:absolute;
            right:16px;
            top:50%;
            transform:translateY(-50%);
            color:var(--muted);
            font-size:18px;
            pointer-events:none;
            line-height:1;
        }

        textarea.form-control{
            min-height:120px;
            resize:vertical;
        }

        .submit-wrap{
            margin-top:20px;
        }

        .submit-btn{
            width:100%;
            min-height:54px;
            font-size:15px;
        }

        @media (max-width: 980px){
            .layout{
                grid-template-columns:1fr;
            }

            .summary-grid{
                grid-template-columns:1fr;
            }

            .form-row{
                grid-template-columns:1fr;
            }

            .hero h2{
                font-size:36px;
            }
        }
    </style>
</head>
<body id="body">

<div class="page">
    <div class="topbar">
        <div class="brand">
            <h1>Reschedule Appointment</h1>
            <p>Update your current booking without creating a new appointment.</p>
        </div>

        <div class="actions">
            <a href="/queue/my_queue.php" class="btn">← Back to My Queue</a>
            <button class="btn" type="button" onclick="toggleTheme()" id="themeToggle">🌙 Dark</button>
        </div>
    </div>

    <div class="layout">
        <div class="panel left-panel">
            <div class="hero">
                <div class="badge">CURRENT BOOKING</div>
                <h2>Hello, <span><?php echo htmlspecialchars($fullName); ?></span></h2>
                <p>
                    Review your current queue and appointment details on the left, then update your schedule on the right.
                </p>
            </div>

            <div class="summary-grid">
                <div class="summary-card">
                    <div class="label">Queue Number</div>
                    <div class="value"><?php echo htmlspecialchars($appointment['queue_number'] ?? '---'); ?></div>
                </div>

                <div class="summary-card">
                    <div class="label">Queue Status</div>
                    <div class="value small"><?php echo htmlspecialchars($appointment['queue_status'] ?? 'Not Available'); ?></div>
                </div>
            </div>

            <div class="summary-list">
                <div class="summary-item">
                    <div class="k">Current Service</div>
                    <div class="v"><?php echo htmlspecialchars($appointment['service'] ?? 'Not set'); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Current Appointment Date</div>
                    <div class="v"><?php echo htmlspecialchars($appointment['appointment_date'] ?? 'Not scheduled'); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Current Appointment Time</div>
                    <div class="v"><?php echo htmlspecialchars($appointment['appointment_time'] ?? 'Not scheduled'); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Provider</div>
                    <div class="v"><?php echo htmlspecialchars($appointment['provider_name'] ?: 'Not assigned'); ?></div>
                </div>
            </div>
        </div>

        <div class="panel right-panel">
            <div class="form-header">
                <h3>Update Schedule</h3>
                <p class="sub">Change the service, appointment date, time, provider, or notes below.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="form-shell">
                <div class="group-title">Appointment Details</div>

                <form method="POST">
                    <div class="form-group">
                        <label for="service">Service</label>
                        <div class="select-wrap">
                            <select id="service" name="service" class="form-control" required>
                                <option value="General Consultation" <?php echo ($appointment['service'] === 'General Consultation') ? 'selected' : ''; ?>>General Consultation</option>
                                <option value="Follow-up Checkup" <?php echo ($appointment['service'] === 'Follow-up Checkup') ? 'selected' : ''; ?>>Follow-up Checkup</option>
                                <option value="Dental Consultation" <?php echo ($appointment['service'] === 'Dental Consultation') ? 'selected' : ''; ?>>Dental Consultation</option>
                                <option value="Pediatric Consultation" <?php echo ($appointment['service'] === 'Pediatric Consultation') ? 'selected' : ''; ?>>Pediatric Consultation</option>
                                <option value="Prenatal Checkup" <?php echo ($appointment['service'] === 'Prenatal Checkup') ? 'selected' : ''; ?>>Prenatal Checkup</option>
                                <option value="Vaccination" <?php echo ($appointment['service'] === 'Vaccination') ? 'selected' : ''; ?>>Vaccination</option>
                                <option value="Laboratory Request" <?php echo ($appointment['service'] === 'Laboratory Request') ? 'selected' : ''; ?>>Laboratory Request</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Appointment Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" class="form-control" value="<?php echo htmlspecialchars($appointment['appointment_date'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="appointment_time">Appointment Time</label>
                            <input type="time" id="appointment_time" name="appointment_time" class="form-control" value="<?php echo htmlspecialchars($appointment['appointment_time'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="provider_name">Doctor / Provider Name</label>
                        <input type="text" id="provider_name" name="provider_name" class="form-control" value="<?php echo htmlspecialchars($appointment['provider_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="emergency_contact">Emergency Contact</label>
                        <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($appointment['emergency_contact'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="notes">Additional Notes</label>
                        <textarea id="notes" name="notes" class="form-control"><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></textarea>
                    </div>

                    <div class="submit-wrap">
                        <button type="submit" class="btn btn-primary submit-btn">Save Changes</button>
                    </div>
                </form>
            </div>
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