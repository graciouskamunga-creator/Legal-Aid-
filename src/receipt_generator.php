<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Dompdf\Dompdf;

function generate_receipt_pdf($payment, $user, $savePath) {
    $dompdf = new Dompdf();
    $html = '
    <h2 style="text-align:center;">Payment Receipt</h2>
    <hr>
    <p><b>Receipt No:</b> ' . htmlspecialchars($payment['tx_ref']) . '</p>
    <p><b>Name:</b> ' . htmlspecialchars($user['name']) . '</p>
    <p><b>Email:</b> ' . htmlspecialchars($user['email']) . '</p>
    <p><b>Amount:</b> ' . htmlspecialchars($payment['amount']) . ' ' . htmlspecialchars($payment['currency']) . '</p>
    <p><b>Status:</b> ' . htmlspecialchars($payment['status']) . '</p>
    <p><b>Date:</b> ' . htmlspecialchars($payment['created_at']) . '</p>
    <hr>
    <p>Thank you for your payment!</p>
    ';
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    file_put_contents($savePath, $dompdf->output());
    return $savePath;
}
