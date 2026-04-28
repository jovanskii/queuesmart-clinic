<?php
$patient_name = $patient_name ?? ($_SESSION['patient_name'] ?? $_SESSION['full_name'] ?? 'Patient');
$patient_email = $patient_email ?? ($_SESSION['patient_email'] ?? $_SESSION['email'] ?? '');
$active = $active ?? '';
$canQueue = $canQueue ?? false;

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<aside class="sidebar">
    <div class="brand-box">
        <h2>QueueSmart</h2>
        <p>Patient Portal</p>
    </div>

    <div class="patient-card">
        <div class="avatar">
            <?php echo strtoupper(substr($patient_name, 0, 1)); ?>
        </div>
        <strong><?php echo e($patient_name); ?></strong>
        <span><?php echo e($patient_email ?: 'No email available'); ?></span>
    </div>

    <div class="menu-title">Navigation</div>

    <nav class="nav">

        <!-- DASHBOARD -->
        <a href="dashboard.php" class="<?php echo ($active === 'dashboard') ? 'active' : ''; ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M3 13L12 4L21 13V20C21 20.55 20.55 21 20 21H4C3.45 21 3 20.55 3 20V13Z"
                        stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                </svg>
            </span>
            <span>Dashboard</span>
        </a>

        <!-- APPOINTMENTS -->
        <a href="my_appointments.php" class="<?php echo ($active === 'appointments') ? 'active' : ''; ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <rect x="4" y="5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="2"/>
                    <path d="M8 3V7M16 3V7M8 11H16M8 15H13"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span>My Appointments</span>
        </a>

        <!-- BOOK -->
        <a href="book_appointment.php" class="<?php echo ($active === 'book') ? 'active' : ''; ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M12 5V19M5 12H19"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Book Appointment</span>
        </a>

        <!-- QUEUE -->
        <a href="queue_status.php" class="<?php echo ($active === 'queue') ? 'active' : ''; ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M8 6H20M8 12H20M8 18H20M4 6H4.01M4 12H4.01M4 18H4.01"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Queue</span>
        </a>

        <!-- PROFILE -->
        <a href="profile.php" class="<?php echo ($active === 'profile') ? 'active' : ''; ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z"
                        stroke="currentColor" stroke-width="2"/>
                    <path d="M4 21C4 17.6863 7.58172 15 12 15C16.4183 15 20 17.6863 20 21"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Profile</span>
        </a>

        <!-- LOGOUT -->
        <a href="../logout.php">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M15 17L20 12L15 7"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M20 12H9"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M12 21H5C4.45 21 4 20.55 4 20V4C4 3.45 4.45 3 5 3H12"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span>Logout</span>
        </a>

    </nav>

    <div class="sidebar-footer">
        QueueSmart Clinic Patient Portal<br>
        Clean, modern, and easy to use.
    </div>
</aside>