<?php
session_start();
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

$patient_id = (int) ($_SESSION['patient_id'] ?? $_SESSION['user_id']);
$patient_name = $_SESSION['patient_name'] ?? ($_SESSION['full_name'] ?? 'Patient');
$patient_email = $_SESSION['patient_email'] ?? ($_SESSION['email'] ?? '');
$patient_phone = $_SESSION['patient_phone'] ?? ($_SESSION['phone'] ?? '');

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function statusBadgeClass(string $status): string {
    $status = strtolower(trim($status));

    return match ($status) {
        'pending' => 'badge badge-pending',
        'approved' => 'badge badge-approved',
        'scheduled' => 'badge badge-approved',
        'checked in' => 'badge badge-checkedin',
        'waiting' => 'badge badge-pending',
        'in consultation' => 'badge badge-checkedin',
        'completed' => 'badge badge-completed',
        'cancelled' => 'badge badge-cancelled',
        default => 'badge badge-default',
    };
}

$success = '';
$error = '';

if (isset($_POST['reschedule_appointment'])) {
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);
    $newDate = trim($_POST['new_date'] ?? '');
    $newTime = trim($_POST['new_time'] ?? '');

    if ($appointmentId <= 0 || $newDate === '' || $newTime === '') {
        $error = 'Please select a valid new date and time.';
    } else {
        try {
            $checkStmt = $pdo->prepare("
                SELECT appointment_date, appointment_time
                FROM appointments
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $checkStmt->execute([$appointmentId, $patient_id]);
            $currentAppointment = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if (!$currentAppointment) {
                $error = 'Appointment not found.';
            } elseif (
                $currentAppointment['appointment_date'] === $newDate &&
                $currentAppointment['appointment_time'] === $newTime
            ) {
                $error = 'No changes were made. Please choose a different date or time.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE appointments
                    SET appointment_date = ?, appointment_time = ?, status = 'Pending'
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$newDate, $newTime, $appointmentId, $patient_id]);
                $success = 'Appointment rescheduled successfully.';
            }
        } catch (PDOException $e) {
            $error = 'Failed to reschedule appointment.';
        }
    }
}

if (isset($_POST['cancel_appointment'])) {
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    if ($appointmentId <= 0) {
        $error = 'Invalid appointment selected.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE appointments
                SET status = 'Cancelled'
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$appointmentId, $patient_id]);
            $success = 'Appointment cancelled successfully.';
        } catch (PDOException $e) {
            $error = 'Failed to cancel appointment.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT *
    FROM appointments
    WHERE user_id = ?
    ORDER BY appointment_date DESC, appointment_time DESC
");
$stmt->execute([$patient_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$active = 'appointments';
$canQueue = $canQueue ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Appointments | QueueSmart Clinic</title>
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
        --danger: #dc2626;
        --danger-soft: #fef2f2;
        --success: #166534;
        --success-soft: #dcfce7;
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
        font-size: 38px;
        line-height: 0.95;
        font-weight: 900;
        letter-spacing: -1.8px;
        color: #fff;
    }

    .brand-box p {
        margin-top: 10px;
        color: #cbd5e1;
        font-size: 14px;
    }

    .patient-card {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.10);
        border-radius: 22px;
        padding: 16px;
        backdrop-filter: blur(8px);
    }

    .patient-card .avatar {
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
        box-shadow: 0 10px 20px rgba(37,99,235,0.28);
    }

    .patient-card strong {
        display: block;
        font-size: 15px;
        color: #fff;
        margin-bottom: 4px;
    }

    .patient-card span {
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
        margin-top: 4px;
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
        text-decoration: none;
        font-weight: 600;
        font-size: 15px;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }

    .nav a:hover {
        background: rgba(255,255,255,0.08);
        border-color: rgba(255,255,255,0.08);
        color: #ffffff;
        transform: translateX(4px);
    }

    .nav a.active {
        background: linear-gradient(135deg, var(--primary), var(--primary2));
        color: #ffffff;
        box-shadow: 0 12px 24px rgba(37,99,235,0.26);
    }

    .nav-icon {
        width: 20px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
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

    .hero {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 22px;
        margin-bottom: 26px;
        background: rgba(255,255,255,0.55);
        border: 1px solid rgba(255,255,255,0.75);
        box-shadow: var(--shadow);
        border-radius: 32px;
        padding: 30px;
        backdrop-filter: blur(12px);
    }

    .hero-left {
        flex: 1;
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 999px;
        background: var(--primary-soft);
        border: 1px solid #bfdbfe;
        color: var(--primary);
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.9px;
        text-transform: uppercase;
        margin-bottom: 16px;
    }

    .hero-left h1 {
        font-size: 46px;
        line-height: 1.02;
        font-weight: 900;
        letter-spacing: -2px;
        margin-bottom: 14px;
        color: var(--text);
    }

    .hero-left p {
        color: var(--muted);
        font-size: 16px;
        line-height: 1.8;
        max-width: 760px;
    }

    .hero-right {
        min-width: 260px;
    }

    .profile-panel {
        background: rgba(255,255,255,0.90);
        border: 1px solid #dbeafe;
        border-radius: 24px;
        padding: 18px;
        box-shadow: var(--shadow-soft);
    }

    .profile-panel strong {
        display: block;
        font-size: 18px;
        margin-bottom: 6px;
        text-align: right;
    }

    .profile-panel span {
        display: block;
        font-size: 13px;
        color: var(--muted);
        text-align: right;
        line-height: 1.6;
    }

    .alert {
        padding: 16px 18px;
        border-radius: 18px;
        margin-bottom: 18px;
        font-size: 14px;
        font-weight: 600;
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

    .panel {
        background: rgba(255,255,255,0.92);
        border: 1px solid #dbeafe;
        border-radius: 30px;
        padding: 24px;
        box-shadow: var(--shadow);
    }

    .panel h3 {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.8px;
        margin-bottom: 8px;
        color: var(--text);
    }

    .panel p.sub {
        color: var(--muted);
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .appointments-grid {
        display: grid;
        gap: 16px;
    }

    .appt-card {
        background: linear-gradient(180deg, #f8fbff, #eef6ff);
        border: 1px solid #dbeafe;
        border-radius: 24px;
        padding: 20px;
    }

    .appt-top {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        align-items: flex-start;
        margin-bottom: 12px;
    }

    .appt-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--text);
    }

    .appt-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(180px, 1fr));
        gap: 12px 18px;
        margin-top: 12px;
    }

    .meta-item {
        background: rgba(255,255,255,0.72);
        border: 1px solid rgba(219,234,254,0.9);
        border-radius: 18px;
        padding: 14px 16px;
    }

    .meta-item strong {
        display: block;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .meta-item span {
        font-size: 14px;
        font-weight: 700;
        color: var(--text);
        line-height: 1.5;
    }

    .appt-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    .btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        padding: 12px 16px;
        text-decoration: none;
        border-radius: 14px;
        font-weight: 700;
        font-size: 14px;
        transition: 0.2s ease;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--primary2));
        color: #fff;
        box-shadow: 0 12px 24px rgba(37,99,235,0.20);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: #fff;
        color: var(--primary);
        border-color: #bfdbfe;
    }

    .btn-secondary:hover {
        background: var(--primary-soft);
    }

    .btn-danger {
        background: #fff;
        color: #dc2626;
        border-color: #fecaca;
    }

    .btn-danger:hover {
        background: #fef2f2;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        padding: 8px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: capitalize;
    }

    .badge-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-approved {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .badge-checkedin {
        background: #e0f2fe;
        color: #0369a1;
    }

    .badge-completed {
        background: #dcfce7;
        color: #166534;
    }

    .badge-cancelled {
        background: #fee2e2;
        color: #b91c1c;
    }

    .badge-default {
        background: #e5e7eb;
        color: #374151;
    }

    .empty-box {
        padding: 30px 22px;
        text-align: center;
        border-radius: 22px;
        border: 1px dashed #bfdbfe;
        background: #f8fbff;
        color: var(--muted);
        font-size: 16px;
    }

    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 9999;
    }

    .modal-backdrop.show {
        display: flex;
    }

    .modal {
        width: 100%;
        max-width: 460px;
        background: #ffffff;
        border-radius: 28px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.20);
        padding: 26px;
        animation: modalIn 0.18s ease;
    }

    @keyframes modalIn {
        from {
            opacity: 0;
            transform: translateY(8px) scale(0.98);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-icon {
        width: 54px;
        height: 54px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .modal-icon-danger {
        background: #fef2f2;
        color: #dc2626;
    }

    .modal-icon-primary {
        background: #eff6ff;
        color: #2563eb;
    }

    .modal h4 {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.8px;
        margin-bottom: 10px;
        color: var(--text);
    }

    .modal p {
        font-size: 14px;
        line-height: 1.8;
        color: var(--muted);
        margin-bottom: 22px;
    }

    .modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .modal-btn {
        min-width: 120px;
        padding: 13px 16px;
        border-radius: 14px;
        border: 1px solid transparent;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .modal-btn-cancel {
        background: #fff;
        color: var(--text);
        border-color: #e2e8f0;
    }

    .modal-btn-cancel:hover {
        background: #f8fafc;
    }

    .modal-btn-danger {
        background: #dc2626;
        color: #fff;
    }

    .modal-btn-danger:hover {
        background: #b91c1c;
    }

    .modal-btn-primary {
        background: #2563eb;
        color: #fff;
    }

    .modal-btn-primary:hover {
        background: #1d4ed8;
    }

    .reschedule-grid {
        display: grid;
        gap: 14px;
        margin-bottom: 20px;
    }

    .reschedule-group label {
        display: block;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 8px;
    }

    .reschedule-group input {
        width: 100%;
        height: 52px;
        border: 1px solid #dbe7f3;
        border-radius: 14px;
        background: #f8fbff;
        padding: 0 14px;
        font-size: 14px;
        color: #0f172a;
        outline: none;
    }

    .reschedule-group input:focus {
        border-color: #93c5fd;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.10);
        background: #ffffff;
    }

    @media (max-width: 1200px) {
        .hero {
            flex-direction: column;
        }

        .hero-right {
            width: 100%;
            min-width: 100%;
        }

        .profile-panel strong,
        .profile-panel span {
            text-align: left;
        }
    }

    @media (max-width: 900px) {
        .app {
            grid-template-columns: 1fr;
        }

        .sidebar {
            padding: 20px 16px;
        }

        .main {
            padding: 18px;
        }

        .hero-left h1 {
            font-size: 34px;
            letter-spacing: -1.2px;
        }

        .brand-box h2 {
            font-size: 30px;
        }

        .appt-meta {
            grid-template-columns: 1fr;
        }

        .appt-top {
            flex-direction: column;
            align-items: flex-start;
        }

        .modal-actions {
            flex-direction: column;
        }

        .modal-btn {
            width: 100%;
        }
    }
</style>
</head>
<body>

<div class="app">

    <?php include 'sidebar.php'; ?>


    <main class="main">
        <section class="hero">
            <div class="hero-left">
                <div class="eyebrow">My Appointments</div>
                <h1>Hello, <?php echo e($patient_name); ?></h1>
                <p>
                    View your appointment history, track current bookings, and manage reschedule or cancellation requests.
                </p>
            </div>

            <div class="hero-right">
                <div class="profile-panel">
                    <strong><?php echo e($patient_name); ?></strong>
                    <span><?php echo e($patient_email ?: 'No email available'); ?></span>
                    <span><?php echo e($patient_phone ?: 'No mobile number available'); ?></span>
                </div>
            </div>
        </section>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="panel">
            <h3>Appointment Records</h3>
            <p class="sub">Here are all your saved appointments in the system.</p>

            <?php if (!empty($appointments)) { ?>
                <div class="appointments-grid">
                    <?php foreach ($appointments as $appt): ?>
                        <?php $currentStatus = strtolower(trim((string)($appt['status'] ?? 'unknown'))); ?>
                        <div class="appt-card">
                            <div class="appt-top">
                                <div>
                                    <div class="appt-title"><?php echo e($appt['service_name'] ?? 'Appointment'); ?></div>
                                </div>
                                <div class="<?php echo statusBadgeClass($appt['status'] ?? 'Unknown'); ?>">
                                    <?php echo e($appt['status'] ?? 'Unknown'); ?>
                                </div>
                            </div>

                            <div class="appt-meta">
                                <div class="meta-item">
                                    <strong>Date</strong>
                                    <span><?php echo e($appt['appointment_date'] ?? 'N/A'); ?></span>
                                </div>

                                <div class="meta-item">
                                    <strong>Time</strong>
                                    <span><?php echo e($appt['appointment_time'] ?? 'N/A'); ?></span>
                                </div>

                                <div class="meta-item">
                                    <strong>Service</strong>
                                    <span><?php echo e($appt['service_name'] ?? 'N/A'); ?></span>
                                </div>

                                <div class="meta-item">
                                    <strong>Status</strong>
                                    <span><?php echo e($appt['status'] ?? 'N/A'); ?></span>
                                </div>
                            </div>

                            <?php if (in_array($currentStatus, ['pending', 'approved'])): ?>
                                <div class="appt-actions">
                                    <button
                                        type="button"
                                        class="btn btn-secondary open-reschedule-modal"
                                        data-id="<?php echo (int)($appt['id'] ?? 0); ?>"
                                        data-date="<?php echo e($appt['appointment_date'] ?? ''); ?>"
                                        data-time="<?php echo e($appt['appointment_time'] ?? ''); ?>"
                                    >
                                        Reschedule
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-danger open-cancel-modal"
                                        data-id="<?php echo (int)($appt['id'] ?? 0); ?>"
                                        data-service="<?php echo e($appt['service_name'] ?? 'Appointment'); ?>"
                                        data-date="<?php echo e($appt['appointment_date'] ?? 'N/A'); ?>"
                                        data-time="<?php echo e($appt['appointment_time'] ?? 'N/A'); ?>"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php } else { ?>
                <div class="empty-box">No appointments found yet.</div>
            <?php } ?>
        </section>
    </main>
</div>

<div class="modal-backdrop" id="cancelModal">
    <div class="modal">
        <div class="modal-icon modal-icon-danger">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                <path d="M12 9V13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M12 17H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M10.29 3.86L1.82 18C1.64 18.31 1.54 18.66 1.54 19.02C1.54 20.11 2.43 21 3.52 21H20.48C21.57 21 22.46 20.11 22.46 19.02C22.46 18.66 22.36 18.31 22.18 18L13.71 3.86C13.53 3.55 13.28 3.29 12.97 3.11C12.03 2.57 10.83 2.89 10.29 3.86Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>

        <h4>Cancel appointment?</h4>
        <p id="cancelModalText">
            Are you sure you want to cancel this appointment?
        </p>

        <form method="POST">
            <input type="hidden" name="appointment_id" id="cancelAppointmentId">
            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-cancel" id="closeCancelModal">Keep Appointment</button>
                <button type="submit" name="cancel_appointment" class="modal-btn modal-btn-danger">Yes, Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="rescheduleModal">
    <div class="modal">
        <div class="modal-icon modal-icon-primary">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                <path d="M12 8V12L15 15" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.2"/>
            </svg>
        </div>

        <h4>Reschedule appointment?</h4>
        <p>
            Update your appointment by choosing a new date and time below.
        </p>

        <form method="POST">
            <input type="hidden" name="appointment_id" id="rescheduleAppointmentId">

            <div class="reschedule-grid">
                <div class="reschedule-group">
                    <label for="rescheduleDate">New Date</label>
                    <input type="date" id="rescheduleDate" name="new_date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="reschedule-group">
                    <label for="rescheduleTime">New Time</label>
                    <input type="time" id="rescheduleTime" name="new_time" required>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-cancel" id="closeRescheduleModal">Keep Current Schedule</button>
                <button type="submit" name="reschedule_appointment" class="modal-btn modal-btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    const cancelModal = document.getElementById('cancelModal');
    const closeCancelModal = document.getElementById('closeCancelModal');
    const cancelButtons = document.querySelectorAll('.open-cancel-modal');
    const cancelModalText = document.getElementById('cancelModalText');
    const cancelAppointmentId = document.getElementById('cancelAppointmentId');

    cancelButtons.forEach(button => {
        button.addEventListener('click', () => {
            const id = button.dataset.id;
            const service = button.dataset.service;
            const date = button.dataset.date;
            const time = button.dataset.time;

            cancelAppointmentId.value = id;
            cancelModalText.textContent = `You are about to cancel "${service}" scheduled on ${date} at ${time}.`;
            cancelModal.classList.add('show');
        });
    });

    closeCancelModal.addEventListener('click', () => {
        cancelModal.classList.remove('show');
    });

    cancelModal.addEventListener('click', (e) => {
        if (e.target === cancelModal) {
            cancelModal.classList.remove('show');
        }
    });

    const rescheduleModal = document.getElementById('rescheduleModal');
    const closeRescheduleModal = document.getElementById('closeRescheduleModal');
    const rescheduleButtons = document.querySelectorAll('.open-reschedule-modal');
    const rescheduleAppointmentId = document.getElementById('rescheduleAppointmentId');
    const rescheduleDate = document.getElementById('rescheduleDate');
    const rescheduleTime = document.getElementById('rescheduleTime');

    rescheduleButtons.forEach(button => {
        button.addEventListener('click', () => {
            rescheduleAppointmentId.value = button.dataset.id;
            rescheduleDate.value = button.dataset.date;
            rescheduleTime.value = button.dataset.time;
            rescheduleModal.classList.add('show');
        });
    });

    closeRescheduleModal.addEventListener('click', () => {
        rescheduleModal.classList.remove('show');
    });

    rescheduleModal.addEventListener('click', (e) => {
        if (e.target === rescheduleModal) {
            rescheduleModal.classList.remove('show');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            cancelModal.classList.remove('show');
            rescheduleModal.classList.remove('show');
        }
    });
</script>
</body>
</html>