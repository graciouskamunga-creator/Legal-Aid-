<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

require_login();

$user = current_user();
$id = $_GET['id'] ?? null;
$status = $_GET['status'] ?? null;

$allowedStatuses = ['confirmed', 'cancelled']; // match your enum exactly

if (!$id || !$status || !in_array(strtolower($status), $allowedStatuses)) {
    flash_set('error','Invalid request');
    header('Location: appointments.php'); exit;
}

// Fetch appointment
$stmt = $pdo->prepare("SELECT * FROM appointments WHERE id=?");
$stmt->execute([$id]);
$appt = $stmt->fetch();

if (!$appt) {
    flash_set('error','Appointment not found');
    header('Location: appointments.php'); exit;
}

// Only admin or assigned lawyer can update
$canUpdate = ($user['role'] === 'admin') || ($user['role'] === 'lawyer' && $appt['staff_id'] == $user['id']);

if (!$canUpdate) {
    flash_set('error','You are not authorized to update this appointment');
    header('Location: appointments.php'); exit;
}

// Update status
$u = $pdo->prepare("UPDATE appointments SET status=? WHERE id=?");
$u->execute([strtolower($status), $id]);

flash_set('success', "Appointment ".ucfirst($status)." successfully.");
header('Location: appointments.php');
exit;
