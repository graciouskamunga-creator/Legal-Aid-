<?php
// public/payment_return.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/auth.php';

$tx_ref = $_GET['tx_ref'] ?? ($_GET['flw_ref'] ?? null);
$transaction_id = $_GET['transaction_id'] ?? null;

// Prefer verify by reference if tx_ref available
if ($tx_ref) {
    $verify_url = FLW_BASE_URL . "/transactions/verify_by_reference?tx_ref=" . urlencode($tx_ref);
} elseif ($transaction_id) {
    $verify_url = FLW_BASE_URL . "/transactions/" . intval($transaction_id) . "/verify";
} else {
    flash_set('error','Missing transaction reference.');
    header('Location: payments.php'); exit;
}

$ch = curl_init($verify_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer " . FLW_SECRET_KEY]);
$resp = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    flash_set('error','Gateway verify error: ' . $err); header('Location: payments.php'); exit;
}

$res = json_decode($resp, true);
if (!isset($res['status']) || $res['status'] !== 'success') {
    flash_set('error','Payment verification failed.');
    header('Location: payments.php'); exit;
}

$data = $res['data'] ?? $res;
$flw_status = $data['status'] ?? '';
$flw_ref = $data['id'] ?? ($data['tx_ref'] ?? '');
$amount = $data['amount'] ?? null;
$currency = $data['currency'] ?? null;

// Update local payment row by tx_ref
$local = $pdo->prepare("SELECT * FROM payments WHERE tx_ref = ?");
$local->execute([$tx_ref]);
$lp = $local->fetch();
if (!$lp) {
    // fallback: try to find by user_id and amount & recent
    flash_set('error','Local payment record not found.'); header('Location: payments.php'); exit;
}

// Update record
$meta = json_encode($data);
$status = in_array(strtolower($flw_status), ['successful','success']) ? 'successful' : strtolower($flw_status);
$u = $pdo->prepare("UPDATE payments SET flw_ref = ?, status = ?, metadata = ?, webhook_processed = 0, updated_at = NOW() WHERE tx_ref = ?");
$u->execute([$flw_ref, $status, $meta, $tx_ref]);

// If successful, optionally mark case paid
if ($status === 'successful' && !empty($lp['case_id'])) {
    $pdo->prepare("UPDATE cases SET status = 'Paid' WHERE id = ?")->execute([$lp['case_id']]);
}

// generate receipt or email if desired (call your functions)

if ($status === 'successful') flash_set('success','Payment successful. Thank you.');
else flash_set('error','Payment not successful: ' . $status);

header('Location: payments.php'); exit;
