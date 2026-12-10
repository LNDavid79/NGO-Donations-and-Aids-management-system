<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['distribution_type'];
    $date = $_POST['distribution_date'];
    $location = $_POST['location'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    $created_by = $_SESSION['user_id'];

    try {
        $stmt = $pdo->prepare("
            INSERT INTO distributions (distribution_code, distribution_type, distribution_date, location, status, notes, created_by)
            VALUES (:code, :type, :date, :location, :status, :notes, :created_by)
        ");
        $code = 'DIST-' . strtoupper(uniqid());
        $stmt->execute([
            ':code' => $code,
            ':type' => $type,
            ':date' => $date,
            ':location' => $location,
            ':status' => $status,
            ':notes' => $notes,
            ':created_by' => $created_by
        ]);

        $_SESSION['success_message'] = "Distribution created successfully!";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error creating distribution: " . $e->getMessage();
    }
}

header('Location: distributions.php');
exit;
