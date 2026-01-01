<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { die("Invalid request."); }

$user_id = $_SESSION['user_id'];
$case_id = $_POST['case_id'] ?? null;
$amount = floatval($_POST['amount']);
$tx_ref = 'TX-' . strtoupper(bin2hex(random_bytes(4)));

$stmt = $pdo->prepare("INSERT INTO payments (user_id, case_id, tx_ref, amount, status) VALUES (?,?,?,?,?)");
$stmt->execute([$user_id, $case_id, $tx_ref, $amount, 'pending']);

$data = [
    "tx_ref" => $tx_ref,
    "amount" => $amount,
    "currency" => "MWK",
    "redirect_url" => APP_BASE_URL . "/payment_verify.php?tx_ref=$tx_ref",
    "customer" => [
        "email" => $_SESSION['email'],
        "name" => $_SESSION['name']
    ],
    "meta" => ["case_id" => $case_id, "user_id" => $user_id],
    "customizations" => [
        "title" => SITE_NAME,
        "description" => "Legal Aid Payment"
    ]
];

$ch = curl_init(FLW_BASE_URL . "/payments");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . FLW_SECRET_KEY,
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($data)
]);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if (!empty($result['data']['link'])) {
    header("Location: " . $result['data']['link']);
    exit;
} else {
    die("Payment initialization failed.");
}
