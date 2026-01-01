<?php
// public/initiate_payment.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/functions.php';

header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['tx_ref'])) {
    echo json_encode(['status'=>'error','message'=>'Invalid request']); exit;
}
$tx_ref = $input['tx_ref'];

// find local payment
$stmt = $pdo->prepare("SELECT * FROM payments WHERE tx_ref = ?");
$stmt->execute([$tx_ref]);
$payment = $stmt->fetch();
if (!$payment) {
    echo json_encode(['status'=>'error','message'=>'Payment record not found']); exit;
}
if ($payment['status'] === 'successful') {
    echo json_encode(['status'=>'error','message'=>'Payment already successful']); exit;
}

// prepare payload
$payload = [
    "tx_ref" => $payment['tx_ref'],
    "amount" => (string)$payment['amount'],
    "currency" => $payment['currency'] ?? 'MWK',
    "redirect_url" => APP_BASE_URL . "/payments.php",
    "customer" => [
        "email" => $pdo->prepare("SELECT email FROM users WHERE id = ?")->execute([$payment['user_id']]) // we'll fetch below
    ]
];

// fetch user email properly
$u = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
$u->execute([$payment['user_id']]);
$user = $u->fetch();
if (!$user) {
    echo json_encode(['status'=>'error','message'=>'User not found']); exit;
}
$payload['customer'] = ['email' => $user['email'], 'name' => $user['name']];

// call Flutterwave /payments
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => FLW_BASE_URL . "/payments",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . FLW_SECRET_KEY,
        "Content-Type: application/json"
    ],
]);
$resp = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo json_encode(['status'=>'error','message'=>'Gateway error: ' . $err]); exit;
}
$res = json_decode($resp, true);
if (isset($res['status']) && $res['status'] === 'success' && isset($res['data']['link'])) {
    // update local payment as pending
    $u = $pdo->prepare("UPDATE payments SET status = 'pending' WHERE tx_ref = ?");
    $u->execute([$tx_ref]);

    echo json_encode(['status'=>'success','checkout_url' => $res['data']['link']]);
    exit;
}

$msg = $res['message'] ?? 'Unknown gateway response';
echo json_encode(['status'=>'error','message'=>$msg]);
