<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/mailer.php'; // for email receipt

$tx_ref = $_GET['tx_ref'] ?? '';
if (!$tx_ref) die("Invalid reference.");

$ch = curl_init(FLW_BASE_URL . "/transactions/verify_by_reference?tx_ref=$tx_ref");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer " . FLW_SECRET_KEY]
]);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if (isset($result['data']['status']) && $result['data']['status'] === 'successful') {
    $stmt = $pdo->prepare("UPDATE payments SET status='successful', updated_at=NOW(), flw_ref=? WHERE tx_ref=?");
    $stmt->execute([$result['data']['flw_ref'], $tx_ref]);

    // update related case
    $stmt = $pdo->prepare("SELECT case_id, user_id, amount FROM payments WHERE tx_ref=?");
    $stmt->execute([$tx_ref]);
    $p = $stmt->fetch();
    if ($p['case_id']) {
        $pdo->prepare("UPDATE cases SET status='Paid' WHERE id=?")->execute([$p['case_id']]);
    }

    // generate PDF receipt
    require_once __DIR__ . '/../src/receipt_generator.php';
    generate_receipt_pdf($tx_ref);

    // send confirmation email
    send_payment_receipt($p['user_id'], $tx_ref);

    header("Location: payments.php?success=1");
    exit;
} else {
    $pdo->prepare("UPDATE payments SET status='failed', updated_at=NOW() WHERE tx_ref=?")->execute([$tx_ref]);
    header("Location: payments.php?failed=1");
    exit;
}
