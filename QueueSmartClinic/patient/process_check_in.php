<?php
session_start();

// Check if form submitted
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: check_in.php");
    exit;
}

// Get input
$patient_name = trim($_POST['patient_name'] ?? '');

// Validate
if ($patient_name === "") {
    $_SESSION['error'] = "Please enter patient name.";
    header("Location: check_in.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| SAMPLE LOGIC (PALITAN MO LATER NG DATABASE)
|--------------------------------------------------------------------------
*/

// Generate queue number (example)
$prefix = "A-";
$number = rand(105, 199);
$queue_number = $prefix . $number;

// Save to session (temporary)
$_SESSION['success'] = "Check-in successful!";
$_SESSION['patient_name'] = $patient_name;
$_SESSION['queue_number'] = $queue_number;

// Redirect to queue page
header("Location: queue.php");
exit;
?>