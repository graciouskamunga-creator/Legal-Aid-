<?php
require_once __DIR__ . '/../src/functions.php';
if (send_mail('recipient@example.com', 'Test Email', 'This is a test message.')) {
    echo "Email sent successfully!";
} else {
    echo "Email failed.";
}
