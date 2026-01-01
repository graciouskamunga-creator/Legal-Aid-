<?php
// public/flutterwave_webhook.php
require_once __DIR__ . '/../src/config.php';

// Read raw body & headers
$raw = file_get_contents('php://input');
$headers = getallheaders();
$verif = $headers['verif-hash'] ?? $headers['VERIF-HASH'] ?? $headers['Verif-Hash'] ?? '';

if (empty($verif) || $verif !== FLW_SECRET_HASH) {
    http_response_code(403);
    error_log("Webhook: invalid signature: $verif");
    echo "Invalid signature";
    exit;
}

$payload = json_decode($raw, true);
if (!$payload || !isset($payload['data'])) {
    http_response_code(400); echo "Invalid payload"; exit;
}

$data = $payload['data'];
$tx_ref = $data['tx_ref'] ?? null;
$flw_ref = $data['id'] ?? null;
$status = $data['status'] ?? null;
$amount = $data['amount'] ?? null;
$currency = $data['currency'] ?? null;
$meta = json_encode($data);

// find local payment
$stmt = $pdo->prepare("SELECT * FROM payments WHERE tx_ref = ?");
$stmt->execute([$tx_ref]);
$local = $stmt->fetch();

if ($local) {
    // update local payment (idempotent)
    $up = $pdo->prepare("UPDATE payments SET flw_ref = ?, status = ?, metadata = ?, webhook_processed = 1, updated_at = NOW() WHERE tx_ref = ?");
    $up->execute([$flw_ref, $status, $meta, $tx_ref]);

    // if successful, mark case as paid
    if (strtolower($status) === 'successful' && !empty($local['case_id'])) {
        $pdo->prepare("UPDATE cases SET status = 'Paid' WHERE id = ?")->execute([$local['case_id']]);
    }
} else {
    // Optionally create record if none exists
    $user_id = $data['meta']['user_id'] ?? null;
    $case_id = $data['meta']['case_id'] ?? null;
    $in = $pdo->prepare("INSERT INTO payments (tx_ref, flw_ref, user_id, case_id, amount, currency, provider, provider_txn_id, status, webhook_processed, metadata, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())");
    $in->execute([$tx_ref, $flw_ref, $user_id, $case_id, $amount, $currency, 'flutterwave', $flw_ref, $status, $meta]);
}

http_response_code(200);
echo "OK";
