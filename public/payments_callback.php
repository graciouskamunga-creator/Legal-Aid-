<?php
// public/payments_callback.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/mail.php';
require_once __DIR__ . '/../src/sms.php';
require_once __DIR__ .'/../public/layout.php';

if (!isset($_GET['tx_ref'])) {
    flash_set('error','Invalid callback data.');
    header('Location: payments.php'); exit;
}
$tx_ref = $_GET['tx_ref'];

// Verify via Flutterwave API (verify_by_reference)
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, FLW_BASE_URL . '/transactions/verify_by_reference?tx_ref=' . urlencode($tx_ref));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . FLW_SECRET_KEY]);
$res = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    flash_set('error','Verification error: ' . $err);
    header('Location: payments.php'); exit;
}

$j = json_decode($res, true);
if (empty($j) || ($j['status'] ?? '') !== 'success') {
    flash_set('error','Could not verify transaction with gateway.');
    header('Location: payments.php'); exit;
}

$data = $j['data']; // includes status, id, amount, currency, tx_ref

// idempotent update: mark success only if status is successful
if ($data['status'] === 'successful') {
    $stmt = $pdo->prepare("UPDATE payments SET status = ?, flw_ref = ?, currency = ?, webhook_processed = 1, metadata = ? WHERE tx_ref = ?");
    $meta = json_encode($data);
    $stmt->execute(['success', $data['id'] ?? null, $data['currency'] ?? null, $meta, $tx_ref]);

    // Notify user via email/SMS (optional)
    $stmt = $pdo->prepare("SELECT u.email, u.phone, u.name FROM users u JOIN payments p ON p.user_id = u.id WHERE p.tx_ref = ?");
    $stmt->execute([$tx_ref]);
    $usr = $stmt->fetch();
    if ($usr) {
        $subject = "Payment Received — " . SITE_NAME;
        $html = "<p>Dear {$usr['name']},</p>
                 <p>We have received your payment of <b>{$data['amount']} {$data['currency']}</b>.</p>
                 <p>Reference: <b>{$tx_ref}</b></p>";
        send_email($usr['email'], $subject, $html);
        if (!empty($usr['phone'])) {
            send_sms($usr['phone'], "Payment received: {$data['amount']} {$data['currency']}. Ref: {$tx_ref}");
        }
    }
    flash_set('success','Payment successful and verified.');
} else {
    $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE tx_ref = ?");
    $stmt->execute([$data['status'], $tx_ref]);
    flash_set('error','Payment not successful: ' . e($data['status']));
}

header('Location: payments.php');
exit;
