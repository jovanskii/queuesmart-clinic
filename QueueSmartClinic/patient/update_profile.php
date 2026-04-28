<?php
session_start();

$db = new SQLite3(__DIR__ . '/../clinic.db');
$db->busyTimeout(5000);

$db->exec("
    CREATE TABLE IF NOT EXISTS patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT,
        email TEXT,
        mobile TEXT
    )
");

$patient_id = $_SESSION['patient_id'] ?? 1;

$checkStmt = $db->prepare("SELECT id FROM patients WHERE id = :id LIMIT 1");
$checkStmt->bindValue(':id', $patient_id, SQLITE3_INTEGER);
$checkResult = $checkStmt->execute();
$existingPatient = $checkResult->fetchArray(SQLITE3_ASSOC);

if (!$existingPatient) {
    $insertStmt = $db->prepare("
        INSERT INTO patients (id, full_name, email, mobile)
        VALUES (:id, :full_name, :email, :mobile)
    ");
    $insertStmt->bindValue(':id', $patient_id, SQLITE3_INTEGER);
    $insertStmt->bindValue(':full_name', $_SESSION['patient_name'] ?? 'Jovannah Reyes', SQLITE3_TEXT);
    $insertStmt->bindValue(':email', $_SESSION['patient_email'] ?? '', SQLITE3_TEXT);
    $insertStmt->bindValue(':mobile', $_SESSION['patient_phone'] ?? '09911940205', SQLITE3_TEXT);
    $insertStmt->execute();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    $stmt = $db->prepare("
        UPDATE patients
        SET full_name = :full_name,
            email = :email,
            mobile = :mobile
        WHERE id = :id
    ");

    $stmt->bindValue(':full_name', $full_name, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':mobile', $mobile, SQLITE3_TEXT);
    $stmt->bindValue(':id', $patient_id, SQLITE3_INTEGER);
    $stmt->execute();

    $_SESSION['patient_name'] = $full_name;
    $_SESSION['patient_email'] = $email;
    $_SESSION['patient_phone'] = $mobile;

    header("Location: profile.php?updated=1");
    exit();
}

header("Location: profile.php");
exit();