<?php
require_once __DIR__ . '/config/init.php';

if (empty($_SESSION['logged_in'])) {
    header('Location: auth/login.php');
    exit();
}

$fullName = $_SESSION['fullname'] ?? 'Patient';
$email = $_SESSION['email'] ?? '';
$mobileNumber = $_SESSION['mobile_number'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;
$firstName = explode(' ', trim($fullName))[0] ?: 'Patient';
$currentDate = date('l, F j, Y');

/*
|--------------------------------------------------------------------------
| FALLBACK / SAMPLE VALUES
|--------------------------------------------------------------------------
| These are shown if your DB structure doesn't match the sample query below.
*/
$queueNumber = 'A-104';
$currentServing = 'A-101';
$queuePosition = 3;
$queueStatus = 'Waiting'; // Waiting | Now Serving | Done
$estimatedWait = '15–20 mins';

$servicePurpose = 'General Consultation';
$assignedDoctor = 'Dr. Maria Santos';
$department = 'Outpatient Department';

$appointmentDate = 'No active appointment';
$appointmentTime = '--';
$appointmentStatus = 'No booking yet';

$notificationMessage = $queueStatus === 'Now Serving'
    ? "Now serving {$queueNumber}. Please proceed to the clinic."
    : ($queuePosition === 1
        ? "You are next. Please stay alert for your turn."
        : "Now serving {$currentServing}. You are {$queuePosition} away.");

$nextPatients = [
    ['number' => 'A-101', 'status' => 'Now Serving'],
    ['number' => 'A-102', 'status' => 'Next'],
    ['number' => 'A-103', 'status' => 'Waiting'],
    ['number' => 'A-104', 'status' => 'You'],
];

/*
|--------------------------------------------------------------------------
| TOTAL APPOINTMENTS
|--------------------------------------------------------------------------
*/
$totalAppointments = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalAppointments = (int)$stmt->fetchColumn();
} catch (Throwable $e) {
    $totalAppointments = 0;
}

/*
|--------------------------------------------------------------------------
| BEST-EFFORT NEXT APPOINTMENT QUERY
|--------------------------------------------------------------------------
| Adjust this later once you send your exact table columns.
*/
try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM appointments
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $appt = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($appt) {
        $servicePurpose = $appt['service'] ?? $appt['purpose'] ?? $servicePurpose;
        $assignedDoctor = $appt['doctor_name'] ?? $appt['doctor'] ?? $assignedDoctor;
        $department = $appt['department'] ?? $appt['service_type'] ?? $department;
        $appointmentDate = $appt['appointment_date'] ?? $appt['date'] ?? $appointmentDate;
        $appointmentTime = $appt['appointment_time'] ?? $appt['time'] ?? $appointmentTime;
        $appointmentStatus = $appt['status'] ?? $appointmentStatus;
    }
} catch (Throwable $e) {
    // keep fallback values
}

$statusClass = 'status-waiting';
if ($queueStatus === 'Now Serving') {
    $statusClass = 'status-serving';
} elseif ($queueStatus === 'Done') {
    $statusClass = 'status-done';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard | QueueSmart Clinic</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">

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
            --panel:#0f1b2d;
            --panel-2:#132238;
            --card:#122033;
            --text:#ffffff;
            --muted:#93a4b8;
            --border:rgba(255,255,255,0.08);
            --accent:#f08a4b;
            --accent-2:#ffb27d;
            --success:#4fd1a5;
            --warning:#f6c177;
            --danger:#ff8a8a;
            --info:#7fb3ff;
            --shadow:0 18px 40px rgba(0,0,0,0.28);
        }

        body.light-mode{
            --bg:#eef4f9;
            --bg-soft:#e8eef5;
            --panel:#ffffff;
            --panel-2:#ffffff;
            --card:#ffffff;
            --text:#102033;
            --muted:#5f7287;
            --border:rgba(16,32,51,0.10);
            --accent:#e97730;
            --accent-2:#f2a06f;
            --success:#22a06b;
            --warning:#cf8b1d;
            --danger:#d64545;
            --info:#2f7ee6;
            --shadow:0 14px 34px rgba(16,32,51,0.10);
        }

        html{
            scroll-behavior:smooth;
        }

        body{
            min-height:100vh;
            background:
                radial-gradient(circle at top left, rgba(240,138,75,0.10), transparent 22%),
                radial-gradient(circle at bottom right, rgba(255,178,125,0.08), transparent 20%),
                linear-gradient(135deg, var(--bg) 0%, var(--bg-soft) 100%);
            color:var(--text);
        }

        a{
            text-decoration:none;
            color:inherit;
        }

        .container{
            width:min(1320px, calc(100% - 32px));
            margin:24px auto;
        }

        .topbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:16px;
            margin-bottom:22px;
            padding:18px 20px;
            border:1px solid var(--border);
            border-radius:22px;
            background:rgba(255,255,255,0.03);
            backdrop-filter:blur(12px);
            box-shadow:var(--shadow);
            flex-wrap:wrap;
        }

        .topbar-left{
            display:flex;
            align-items:center;
            gap:14px;
        }

        .brand-icon{
            width:52px;
            height:52px;
            border-radius:16px;
            display:grid;
            place-items:center;
            background:linear-gradient(135deg,var(--accent),var(--accent-2));
            color:#fff;
            font-size:22px;
            box-shadow:0 12px 26px rgba(240,138,75,0.24);
        }

        .topbar-left h1{
            font-size:26px;
            line-height:1;
            font-weight:800;
            letter-spacing:-0.8px;
            margin-bottom:6px;
        }

        .topbar-left p{
            color:var(--muted);
            font-size:13px;
        }

        .topbar-actions{
            display:flex;
            align-items:center;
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
            gap:8px;
            transition:0.25s ease;
        }

        .btn-outline{
            background:rgba(255,255,255,0.03);
            color:var(--text);
            border:1px solid var(--border);
        }

        body.light-mode .btn-outline{
            background:rgba(16,32,51,0.03);
        }

        .btn-primary{
            background:linear-gradient(135deg,var(--accent),var(--accent-2));
            color:#fff;
            box-shadow:0 12px 28px rgba(240,138,75,0.24);
        }

        .btn:hover{
            transform:translateY(-1px);
        }

        .hero{
            display:grid;
            grid-template-columns:1.2fr 0.8fr;
            gap:18px;
            margin-bottom:18px;
        }

        .hero-card,
        .summary-card,
        .card,
        .queue-card,
        .alert-card{
            background:rgba(255,255,255,0.045);
            border:1px solid rgba(255,255,255,0.10);
            border-radius:26px;
            box-shadow:
                0 18px 40px rgba(0,0,0,0.22),
                inset 0 1px 0 rgba(255,255,255,0.04);
            backdrop-filter:blur(16px);
            -webkit-backdrop-filter:blur(16px);
        }

        body.light-mode .hero-card,
        body.light-mode .summary-card,
        body.light-mode .card,
        body.light-mode .queue-card,
        body.light-mode .alert-card{
            background:rgba(255,255,255,0.72);
            border:1px solid rgba(16,32,51,0.08);
            box-shadow:
                0 14px 34px rgba(16,32,51,0.08),
                inset 0 1px 0 rgba(255,255,255,0.55);
        }

        .hero-card,
        .summary-card,
        .card,
        .queue-card,
        .quick-link,
        .queue-highlight,
        .queue-mini,
        .live-item,
        .summary-item{
            transition:
                transform 0.28s ease,
                box-shadow 0.28s ease,
                border-color 0.28s ease,
                background 0.28s ease;
        }

        .hero-card:hover,
        .summary-card:hover,
        .card:hover,
        .queue-card:hover{
            transform:translateY(-3px);
            box-shadow:
                0 22px 44px rgba(0,0,0,0.26),
                0 0 0 1px rgba(240,138,75,0.06);
        }

        .quick-link:hover,
        .queue-highlight:hover,
        .queue-mini:hover,
        .live-item:hover,
        .summary-item:hover{
            transform:translateY(-2px);
            border-color:rgba(240,138,75,0.28);
            box-shadow:0 12px 24px rgba(0,0,0,0.14);
        }

        .hero-card{
            padding:30px;
            position:relative;
            overflow:hidden;
        }

        .hero-card::before{
            content:"";
            position:absolute;
            width:280px;
            height:280px;
            right:-70px;
            top:-60px;
            border-radius:50%;
            background:rgba(240,138,75,0.12);
            filter:blur(10px);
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

        .hero-card h2{
            font-size:42px;
            line-height:1.02;
            letter-spacing:-1.6px;
            margin-bottom:14px;
            max-width:650px;
            position:relative;
            z-index:1;
        }

        .hero-card h2 span{
            color:var(--accent);
        }

        .hero-card p{
            color:var(--muted);
            font-size:15px;
            line-height:1.8;
            max-width:680px;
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

        .summary-card{
            padding:24px;
        }

        .summary-card h3{
            font-size:22px;
            margin-bottom:6px;
            letter-spacing:-0.5px;
        }

        .summary-card .sub{
            color:var(--muted);
            font-size:13px;
            margin-bottom:18px;
        }

        .summary-list{
            display:grid;
            gap:12px;
        }

        .summary-item{
            padding:14px;
            border-radius:16px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
        }

        body.light-mode .summary-item{
            background:rgba(16,32,51,0.03);
        }

        .summary-item .k{
            font-size:12px;
            color:var(--muted);
            margin-bottom:5px;
        }

        .summary-item .v{
            font-size:14px;
            font-weight:700;
            word-break:break-word;
        }

        .alert-card{
            margin-bottom:18px;
            padding:18px 20px;
            display:flex;
            align-items:flex-start;
            gap:14px;
            border-color:rgba(240,138,75,0.20);
            background:linear-gradient(135deg, rgba(240,138,75,0.12), rgba(240,138,75,0.05));
        }

        .alert-icon{
            width:44px;
            height:44px;
            min-width:44px;
            border-radius:14px;
            display:grid;
            place-items:center;
            font-size:20px;
            color:var(--accent);
            background:rgba(255,255,255,0.22);
            border:1px solid rgba(255,255,255,0.18);
        }

        .alert-content h3{
            font-size:18px;
            margin-bottom:6px;
        }

        .alert-content p{
            color:var(--muted);
            font-size:14px;
            line-height:1.6;
        }

        .queue-layout{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:18px;
            margin-bottom:18px;
            align-items:stretch;
        }

        .queue-card{
            padding:28px;
            border-radius:26px;
            height:100%;
            display:flex;
            flex-direction:column;
        }

        .queue-head{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:18px;
            flex-wrap:wrap;
        }

        .queue-head h3{
            font-size:24px;
            letter-spacing:-0.6px;
        }

        .queue-head p{
            color:var(--muted);
            font-size:13px;
        }

        .queue-big{
            display:grid;
            grid-template-columns:repeat(2, minmax(0, 1fr));
            gap:14px;
            margin-bottom:14px;
        }

        .queue-highlight{
            padding:28px;
            border-radius:24px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.04);
            min-height:180px;
            width:100%;
            overflow:hidden;
        }

        body.light-mode .queue-highlight{
            background:rgba(16,32,51,0.03);
        }

        .queue-highlight .label{
            font-size:14px;
            color:var(--muted);
            margin-bottom:12px;
        }

        .queue-highlight .value{
            font-size:52px;
            font-weight:800;
            line-height:1;
            margin-bottom:12px;
            letter-spacing:-1.4px;
        }

        .queue-highlight .text{
            font-size:15px;
            color:var(--muted);
            line-height:1.6;
        }

        .queue-stats{
            display:grid;
            grid-template-columns:1fr;
            gap:12px;
            margin-top:auto;
            padding-top:14px;
        }

        .queue-mini{
            padding:22px 18px;
            display:flex;
            flex-direction:column;
            justify-content:center;
            min-height:90px;
            border-radius:22px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
            width:100%;
            overflow:hidden;
        }

        body.light-mode .queue-mini{
            background:rgba(16,32,51,0.03);
        }

        .queue-mini .label{
            font-size:14px;
            color:var(--muted);
            margin-bottom:10px;
        }

        .queue-mini .value{
            font-size:30px;
            font-weight:800;
            line-height:1;
            margin-bottom:10px;
        }

        .queue-mini .text{
            color:var(--muted);
            font-size:14px;
            line-height:1.6;
        }

        .status-pill{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 12px;
            border-radius:999px;
            font-size:13px;
            font-weight:700;
        }

        .status-waiting{
            background:rgba(246,193,119,0.12);
            border:1px solid rgba(246,193,119,0.20);
            color:var(--warning);
        }

        .status-serving{
            background:rgba(79,209,165,0.12);
            border:1px solid rgba(79,209,165,0.20);
            color:var(--success);
        }

        .status-done{
            background:rgba(127,179,255,0.12);
            border:1px solid rgba(127,179,255,0.20);
            color:var(--info);
        }

        .live-list{
            display:grid;
            gap:12px;
        }

        .live-item{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:14px;
            padding:18px 20px;
            min-height:90px;
            border-radius:22px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
        }

        body.light-mode .live-item{
            background:rgba(16,32,51,0.03);
        }

        .live-left{
            display:flex;
            align-items:center;
            gap:12px;
        }

        .live-icon{
            width:48px;
            height:48px;
            min-width:48px;
            border-radius:16px;
            display:grid;
            place-items:center;
            font-size:20px;
            color:var(--accent);
            background:rgba(240,138,75,0.10);
            border:1px solid rgba(240,138,75,0.20);
        }

        .live-number{
            font-size:18px;
            font-weight:800;
            margin-bottom:4px;
        }

        .live-meta{
            color:var(--muted);
            font-size:13px;
        }

        .live-badge{
            font-size:13px;
            font-weight:700;
            padding:9px 14px;
            border-radius:999px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.04);
            color:var(--text);
        }

        .content-grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:18px;
            align-items:stretch;
        }

        .card{
            padding:24px;
            height:100%;
        }

        .section-head{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:18px;
            flex-wrap:wrap;
        }

        .section-head h3{
            font-size:22px;
            letter-spacing:-0.5px;
        }

        .section-head p{
            color:var(--muted);
            font-size:13px;
        }

        .quick-grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px;
            align-items:stretch;
        }

        .quick-link{
            padding:18px;
            border-radius:18px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
            transition:0.25s ease;
            display:flex;
            flex-direction:column;
            height:100%;
            min-height:170px;
        }

        body.light-mode .quick-link{
            background:rgba(16,32,51,0.03);
        }

        .quick-link:hover{
            transform:translateY(-2px);
            border-color:rgba(240,138,75,0.28);
            background:rgba(240,138,75,0.06);
        }

        .quick-link .icon,
        .reminder-icon{
            width:46px;
            height:46px;
            border-radius:16px;
            display:grid;
            place-items:center;
            font-size:20px;
            color:var(--accent);
            background:rgba(240,138,75,0.10);
            border:1px solid rgba(240,138,75,0.20);
            margin-bottom:14px;
        }

        .quick-link h4{
            font-size:17px;
            margin-bottom:8px;
        }

        .quick-link p{
            color:var(--muted);
            font-size:13px;
            line-height:1.6;
            margin-top:auto;
        }

        .reminder-list{
            display:grid;
            gap:12px;
        }

        .reminder-item{
            display:flex;
            align-items:flex-start;
            gap:12px;
            min-height:90px;
            padding:16px;
            border-radius:18px;
            border:1px solid var(--border);
            background:rgba(255,255,255,0.03);
        }

        body.light-mode .reminder-item{
            background:rgba(16,32,51,0.03);
        }

        .reminder-icon{
            width:40px;
            height:40px;
            min-width:40px;
            margin-bottom:0;
        }

        .reminder-content h4{
            font-size:15px;
            margin-bottom:6px;
        }

        .reminder-content p{
            color:var(--muted);
            font-size:13px;
            line-height:1.6;
        }

        @media (max-width: 1100px){
            .hero,
            .queue-layout,
            .content-grid{
                grid-template-columns:1fr;
            }
        }

        @media (max-width: 680px){
            .container{
                width:min(100% - 24px, 100%);
                margin:12px auto;
            }

            .topbar{
                padding:16px;
            }

            .hero-card h2{
                font-size:34px;
            }

            .queue-big,
            .quick-grid{
                grid-template-columns:1fr;
            }

            .topbar-left h1{
                font-size:22px;
            }

            .queue-highlight .value{
                font-size:44px;
            }

            .queue-mini .value{
                font-size:26px;
            }
        }
    </style>
</head>
<body id="body">

<div class="container">
    <header class="topbar">
        <div class="topbar-left">
            <div class="brand-icon">
                <i class="ri-hospital-line"></i>
            </div>

            <div>
                <h1>QueueSmart Clinic</h1>
                <p>Patient dashboard and live queue access</p>
            </div>
        </div>

        <div class="topbar-actions">
            <button class="btn btn-outline" type="button" onclick="toggleTheme()" id="themeToggle">
                <i class="ri-contrast-2-line"></i>
                <span>Theme</span>
            </button>

            <a href="auth/logout.php" class="btn btn-outline">
                <i class="ri-logout-box-r-line"></i>
                <span>Logout</span>
            </a>

            <a href="appointment/book.php" class="btn btn-primary">
                <i class="ri-calendar-schedule-line"></i>
                <span>Book Appointment</span>
            </a>
        </div>
    </header>

    <section class="hero">
        <div class="hero-card">
            <div class="badge">
                <i class="ri-shield-check-line"></i>
                <span>LIVE PATIENT QUEUE</span>
            </div>

            <h2>Hello, <span><?php echo htmlspecialchars($firstName); ?></span></h2>

            <p>
                Monitor your queue number, track the current serving patient, check your estimated waiting time,
                and stay updated for your turn in real time.
            </p>

            <div class="hero-actions">
                <a href="appointment/book.php" class="btn btn-primary">
                    <i class="ri-add-circle-line"></i>
                    <span>Create Appointment</span>
                </a>

                <a href="queue/my_queue.php" class="btn btn-outline">
                    <i class="ri-ticket-2-line"></i>
                    <span>Open My Queue</span>
                </a>
            </div>
        </div>

        <div class="summary-card">
            <h3>Patient Information</h3>
            <div class="sub"><?php echo htmlspecialchars($currentDate); ?></div>

            <div class="summary-list">
                <div class="summary-item">
                    <div class="k">Patient Name</div>
                    <div class="v"><?php echo htmlspecialchars($fullName); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Service / Purpose</div>
                    <div class="v"><?php echo htmlspecialchars($servicePurpose); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Assigned Doctor</div>
                    <div class="v"><?php echo htmlspecialchars($assignedDoctor); ?></div>
                </div>

                <div class="summary-item">
                    <div class="k">Department</div>
                    <div class="v"><?php echo htmlspecialchars($department); ?></div>
                </div>
            </div>
        </div>
    </section>

    <section class="alert-card">
        <div class="alert-icon">
            <i class="ri-notification-3-line"></i>
        </div>
        <div class="alert-content">
            <h3>Queue Notification</h3>
            <p><?php echo htmlspecialchars($notificationMessage); ?></p>
        </div>
    </section>

    <section class="queue-layout">
        <div class="queue-card">
            <div class="queue-head">
                <div>
                    <h3>Your Live Queue Status</h3>
                    <p>Main queue details for your visit</p>
                </div>

                <div class="status-pill <?php echo $statusClass; ?>">
                    <i class="ri-pulse-line"></i>
                    <span><?php echo htmlspecialchars($queueStatus); ?></span>
                </div>
            </div>

            <div class="queue-big">
                <div class="queue-highlight">
                    <div class="label">Your Queue Number</div>
                    <div class="value"><?php echo htmlspecialchars($queueNumber); ?></div>
                    <div class="text">Your active queue reference for this visit.</div>
                </div>

                <div class="queue-highlight">
                    <div class="label">Current Serving</div>
                    <div class="value"><?php echo htmlspecialchars($currentServing); ?></div>
                    <div class="text">The patient number currently being served.</div>
                </div>
            </div>

            <div class="queue-stats">
                <div class="queue-mini">
                    <div class="label">Queue Position</div>
                    <div class="value">#<?php echo (int)$queuePosition; ?></div>
                    <div class="text">You are <?php echo (int)$queuePosition; ?> away from your turn.</div>
                </div>

                <div class="queue-mini">
                    <div class="label">Estimated Waiting Time</div>
                    <div class="value"><?php echo htmlspecialchars($estimatedWait); ?></div>
                    <div class="text">Estimated based on current queue flow.</div>
                </div>

                <div class="queue-mini">
                    <div class="label">Appointments</div>
                    <div class="value"><?php echo str_pad((string)$totalAppointments, 2, '0', STR_PAD_LEFT); ?></div>
                    <div class="text">Appointments created from your account.</div>
                </div>
            </div>
        </div>

        <div class="queue-card">
            <div class="queue-head">
                <div>
                    <h3>Live Queue Display</h3>
                    <p>Optional next patients in line</p>
                </div>
            </div>

            <div class="live-list">
                <?php foreach ($nextPatients as $patient): ?>
                    <div class="live-item">
                        <div class="live-left">
                            <div class="live-icon">
                                <i class="ri-user-3-line"></i>
                            </div>
                            <div>
                                <div class="live-number"><?php echo htmlspecialchars($patient['number']); ?></div>
                                <div class="live-meta">Queue patient</div>
                            </div>
                        </div>

                        <div class="live-badge"><?php echo htmlspecialchars($patient['status']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="content-grid">
        <div class="card">
            <div class="section-head">
                <h3>Quick Actions</h3>
                <p>Main patient tools</p>
            </div>

            <div class="quick-grid">
                <a href="appointment/book.php" class="quick-link">
                    <div class="icon"><i class="ri-calendar-schedule-line"></i></div>
                    <h4>Book Appointment</h4>
                    <p>Schedule a clinic visit and choose your preferred service slot.</p>
                </a>

                <a href="queue/my_queue.php" class="quick-link">
                    <div class="icon"><i class="ri-ticket-line"></i></div>
                    <h4>View Queue</h4>
                    <p>Check your queue number, status, and waiting updates.</p>
                </a>

                <a href="#" class="quick-link">
                    <div class="icon"><i class="ri-close-circle-line"></i></div>
                    <h4>Leave Queue</h4>
                    <p>Optional action for cancelling or leaving your current queue.</p>
                </a>

                <a href="#" class="quick-link">
                    <div class="icon"><i class="ri-history-line"></i></div>
                    <h4>Queue History</h4>
                    <p>Optional history view for your previous queue records.</p>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="section-head">
                <h3>Patient Reminders</h3>
                <p>Before your visit</p>
            </div>

            <div class="reminder-list">
                <div class="reminder-item">
                    <div class="reminder-icon"><i class="ri-check-double-line"></i></div>
                    <div class="reminder-content">
                        <h4>Confirm your appointment details</h4>
                        <p>Always review your booking information before going to the clinic.</p>
                    </div>
                </div>

                <div class="reminder-item">
                    <div class="reminder-icon"><i class="ri-smartphone-line"></i></div>
                    <div class="reminder-content">
                        <h4>Check your queue before leaving</h4>
                        <p>Open your queue page first so you can manage your waiting time better.</p>
                    </div>
                </div>

                <div class="reminder-item">
                    <div class="reminder-icon"><i class="ri-notification-3-line"></i></div>
                    <div class="reminder-content">
                        <h4>Watch for “You are next” alerts</h4>
                        <p>Stay alert for real-time notifications when your turn is getting close.</p>
                    </div>
                </div>

                <div class="reminder-item">
                    <div class="reminder-icon"><i class="ri-time-line"></i></div>
                    <div class="reminder-content">
                        <h4>Arrive on time</h4>
                        <p>Follow your appointment and queue timing to avoid delays during your visit.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function toggleTheme() {
    const body = document.getElementById('body');
    const themeBtn = document.getElementById('themeToggle');
    const themeText = themeBtn.querySelector('span');

    body.classList.toggle('light-mode');

    if (body.classList.contains('light-mode')) {
        localStorage.setItem('qs_theme', 'light');
        themeText.textContent = 'Light';
    } else {
        localStorage.setItem('qs_theme', 'dark');
        themeText.textContent = 'Theme';
    }
}

window.onload = function () {
    const savedTheme = localStorage.getItem('qs_theme');
    const themeBtn = document.getElementById('themeToggle');
    const themeText = themeBtn.querySelector('span');

    if (savedTheme === 'light') {
        document.getElementById('body').classList.add('light-mode');
        themeText.textContent = 'Light';
    } else {
        themeText.textContent = 'Theme';
    }
};
</script>

</body>
</html>