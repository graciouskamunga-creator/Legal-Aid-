<?php
// src/cron_reminders.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/sms.php';

// find appointments within next 24h
$stmt = $pdo->query("SELECT a.id, a.appointment_time, u.phone, u.name
                     FROM appointments a
                     JOIN users u ON a.client_id = u.id
                     WHERE a.status='confirmed'
                     AND a.appointment_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 DAY)");

foreach ($stmt as $row) {
    if ($row['phone']) {
        $msg = "Reminder: you have a legal appointment on {$row['appointment_time']}.";
        send_sms($row['phone'],$msg);
    }
}
