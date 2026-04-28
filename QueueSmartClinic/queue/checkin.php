<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$displayName = $_SESSION['full_name'] ?? 'Patient';

function h($value) {
    return htmlspecialchars((string)$value);
}

$message = "";
$error = "";

// Get latest booked appointment
$stmt = $pdo->prepare("
    SELECT *
    FROM appointments
    WHERE user_id = ?
      AND status = 'BOOKED'
    ORDER BY appointment_date ASC, appointment_time ASC
    LIMIT 1
");
$stmt->execute([$user_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['checkin'])) {
    if (!$appointment) {
        $error = "No booked appointment available for check-in.";
    } else {
        // Check if already in queue
        $checkQueue = $pdo->prepare("
            SELECT id FROM queue_entries
            WHERE appointment_id = ?
            LIMIT 1
        ");
        $checkQueue->execute([$appointment['id']]);
        $existingQueue = $checkQueue->fetch(PDO::FETCH_ASSOC);

        if ($existingQueue) {
            header("Location: my_queue.php?success=You are already checked in.");
            exit();
        }

        // Generate queue number
        $countStmt = $pdo->query("SELECT COUNT(*) FROM queue_entries");
        $totalQueue = (int)$countStmt->fetchColumn() + 1;
        $queueNumber = 'Q-' . str_pad((string)$totalQueue, 3, '0', STR_PAD_LEFT);

        $insert = $pdo->prepare("
            INSERT INTO queue_entries (
                appointment_id,
                patient_name,
                queue_number,
                status,
                position_no,
                eta_minutes,
                is_walkin
            ) VALUES (?, ?, ?, 'WAITING', ?, ?, 0)
        ");

        $insert->execute([
            $appointment['id'],
            $displayName,
            $queueNumber,
            $totalQueue,
            $totalQueue * 10
        ]);

        header("Location: my_queue.php?success=Check-in successful.");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in - QueueSmart Clinic</title>
    <style>
        :root {
            --primary: #2F6F73;
            --primary-dark: #25595c;
            --secondary: #5FA8A8;
            --accent: #DCEEEE;
            --accent-2: #EDF7F7;
            --bg: #F7FBFB;
            --surface: #FFFFFF;
            --surface-2: #F8FCFC;
            --text: #1F2D2F;
            --muted: #667779;
            --border: #D8E7E7;
            --shadow: 0 18px 45px rgba(24, 46, 48, 0.08);
            --shadow-soft: 0 10px 24px rgba(24, 46, 48, 0.05);

            --success-bg: #EAF7EE;
            --success-text: #2F7A4F;

            --danger-bg: #FCEBEC;
            --danger-text: #A63B45;

            --neutral-bg: #EEF4F7;
            --neutral-text: #46616A;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(95,168,168,0.10), transparent 28%),
                radial-gradient(circle at bottom right, rgba(47,111,115,0.08), transparent 26%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        .navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            padding: 18px 24px 0;
        }

        .nav-inner {
            max-width: 1380px;
            margin: 0 auto;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 22px;
            box-shadow: var(--shadow-soft);
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-mark {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 700;
            box-shadow: var(--shadow-soft);
        }

        .brand-text h1 {
            font-size: 1.45rem;
            color: var(--primary);
            line-height: 1.1;
            margin-bottom: 4px;
        }

        .brand-text p {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .nav-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--primary);
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.93rem;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: var(--accent);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .user-pill {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.93rem;
            box-shadow: var(--shadow-soft);
        }

        .logout-btn {
            text-decoration: none;
            background: var(--primary);
            color: white;
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.93rem;
            font-weight: 700;
            transition: 0.25s ease;
            box-shadow: 0 12px 24px rgba(47,111,115,0.18);
        }

        .logout-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .shell {
            max-width: 1380px;
            margin: 0 auto;
            padding: 24px;
        }

        .page-header {
            background: linear-gradient(135deg, #ffffff, #f4fbfb);
            border: 1px solid var(--border);
            border-radius: 32px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
        }

        .page-header .badge {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .page-header h2 {
            font-size: 2.25rem;
            margin-bottom: 10px;
        }

        .page-header p {
            color: var(--muted);
            line-height: 1.8;
            max-width: 760px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 0.9fr;
            gap: 18px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 24px;
            box-shadow: var(--shadow);
        }

        .card h3 {
            font-size: 1.2rem;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .card p {
            color: var(--muted);
            line-height: 1.75;
            font-size: 0.95rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 18px;
        }

        .info-box {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 14px 16px;
        }

        .info-box strong {
            display: block;
            font-size: 0.9rem;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .info-box span {
            color: var(--muted);
            font-size: 0.93rem;
            line-height: 1.55;
        }

        .btn-primary {
            margin-top: 20px;
            width: 100%;
            border: none;
            border-radius: 16px;
            background: var(--primary);
            color: white;
            padding: 14px 18px;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s ease;
            box-shadow: 0 12px 24px rgba(47,111,115,0.18);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .msg {
            padding: 13px 14px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-size: 0.94rem;
            line-height: 1.5;
            border: 1px solid transparent;
        }

        .success {
            background: var(--success-bg);
            color: var(--success-text);
            border-color: #cce9d5;
        }

        .error {
            background: var(--danger-bg);
            color: var(--danger-text);
            border-color: #f5c9ce;
        }

        .tip-list {
            display: grid;
            gap: 12px;
            margin-top: 14px;
        }

        .tip {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 14px 16px;
        }

        .tip strong {
            display: block;
            color: var(--primary);
            margin-bottom: 4px;
            font-size: 0.93rem;
        }

        .tip span {
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.55;
        }

        @media (max-width: 980px) {
            .grid {
                grid-template-columns: 1fr;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .shell {
                padding: 16px;
            }

            .navbar {
                padding: 16px 16px 0;
            }

            .page-header {
                padding: 24px;
            }

            .page-header h2 {
                font-size: 1.85rem;
            }

            .nav-links {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="nav-inner">
            <div class="brand-wrap">
                <div class="brand-mark">Q</div>
                <div class="brand-text">
                    <h1>QueueSmart Clinic</h1>
                    <p>Patient Dashboard</p>
                </div>
            </div>

            <nav class="nav-links">
                <a href="../dashboard.php">Dashboard</a>
                <a href="../appointment/book.php">Book Appointment</a>
                <a href="../appointment/my_appointments.php">My Appointments</a>
                <a href="checkin.php" class="active">Check-in</a>
                <a href="my_queue.php">My Queue</a>
            </nav>

            <div class="nav-right">
                <div class="user-pill"><?php echo h($displayName); ?></div>
                <a href="../auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <main class="shell">
        <section class="page-header">
            <div class="badge">Clinic Arrival</div>
            <h2>Check-in</h2>
            <p>
                Confirm your arrival for your current appointment so the system can add you to the queue.
                Once checked in, you can proceed to the queue monitoring page.
            </p>
        </section>

        <?php if ($message): ?>
            <div class="msg success"><?php echo h($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="msg error"><?php echo h($error); ?></div>
        <?php endif; ?>

        <section class="grid">
            <div class="card">
                <h3>Appointment Ready for Check-in</h3>

                <?php if ($appointment): ?>
                    <p>
                        The appointment below is currently available for check-in. Review the details
                        and confirm your arrival to get your queue number.
                    </p>

                    <div class="info-grid">
                        <div class="info-box">
                            <strong>Service</strong>
                            <span><?php echo h($appointment['service']); ?></span>
                        </div>

                        <div class="info-box">
                            <strong>Date</strong>
                            <span><?php echo h($appointment['appointment_date']); ?></span>
                        </div>

                        <div class="info-box">
                            <strong>Time</strong>
                            <span><?php echo h($appointment['appointment_time']); ?></span>
                        </div>

                        <div class="info-box">
                            <strong>Provider</strong>
                            <span><?php echo h($appointment['provider_name'] ?: 'Not specified'); ?></span>
                        </div>
                    </div>

                    <form method="POST">
                        <button type="submit" name="checkin" class="btn-primary">Confirm Check-in</button>
                    </form>
                <?php else: ?>
                    <p>
                        No booked appointment is currently available for check-in. Please create an appointment first,
                        or check again later if your schedule has not been added yet.
                    </p>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Check-in Guide</h3>
                <p>
                    Follow these steps to complete your clinic check-in smoothly and avoid queue issues.
                </p>

                <div class="tip-list">
                    <div class="tip">
                        <strong>1. Confirm Appointment</strong>
                        <span>Make sure you already have a booked appointment in the system.</span>
                    </div>

                    <div class="tip">
                        <strong>2. Check in Once</strong>
                        <span>The system only allows one queue entry per appointment record.</span>
                    </div>

                    <div class="tip">
                        <strong>3. Proceed to Queue</strong>
                        <span>After successful check-in, go to My Queue to monitor your number and status.</span>
                    </div>
                </div>
            </div>
        </section>
    </main>

</body>
</html>