<?php
require_once __DIR__ . '/db.php';

try {
    $pdo->exec("ALTER TABLE appointments ADD COLUMN notes TEXT");
    echo "Appointments table updated successfully.";
} catch (PDOException $e) {
    echo "Update note: " . $e->getMessage();
}
?>