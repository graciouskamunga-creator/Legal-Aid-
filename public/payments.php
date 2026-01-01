<?php
// public/payments.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$user = current_user();
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Handle admin approve/cancel actions
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $id = intval($_POST['id']);
    if ($id) {
        $status = $_POST['action'] === 'approve' ? 'successful' : 'cancelled';
        $stmt = $pdo->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $id]);
        flash_set('success', "Payment {$status}.");
        header('Location: payments.php'); exit;
    }
}

// Handle user payment request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    $amount = floatval($_POST['amount'] ?? 0);
    $case_id = intval($_POST['case_id'] ?? 0);
    if ($amount <= 0) { flash_set('error','Enter a valid amount.'); header('Location: payments.php'); exit; }

    $tx_ref = 'LAID-' . time() . '-' . bin2hex(random_bytes(4));

    // Insert local payment row
    $stmt = $pdo->prepare("INSERT INTO payments (tx_ref, user_id, case_id, amount, currency, provider, status, webhook_processed, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, NOW())");
    $stmt->execute([$tx_ref, $uid, $case_id ?: null, $amount, 'MWK', 'flutterwave']);

    // Prepare payload for Flutterwave
    $payload = [
        "tx_ref" => $tx_ref,
        "amount" => (string)$amount,
        "currency" => "MWK",
        "redirect_url" => APP_BASE_URL . "/payment_return.php",
        "customer" => [
            "email" => $user['email'] ?? '',
            "name" => $user['name'] ?? ''
        ],
        "meta" => ["case_id" => $case_id, "user_id" => $uid],
        "customizations" => [
            "title" => SITE_NAME,
            "description" => "Payment for Legal Services"
        ]
    ];

    // Call Flutterwave API
    $ch = curl_init(FLW_BASE_URL . "/payments");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . FLW_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        flash_set('error','Payment gateway error: ' . $err);
        header('Location: payments.php'); exit;
    }

    $res = json_decode($resp, true);
    if ($res && isset($res['status']) && $res['status'] === 'success' && !empty($res['data']['link'])) {
        header('Location: ' . $res['data']['link']); exit;
    } else {
        flash_set('error','Payment initialization failed.');
        header('Location: payments.php'); exit;
    }
}

// Fetch payments
if ($role === 'admin') {
    $stmt = $pdo->query("
        SELECT p.*, c.case_number, u.name AS payer_name
        FROM payments p
        LEFT JOIN cases c ON p.case_id=c.id
        LEFT JOIN users u ON p.user_id=u.id
        ORDER BY p.created_at DESC
    ");
    $payments = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, c.case_number 
        FROM payments p 
        LEFT JOIN cases c ON p.case_id=c.id 
        WHERE p.user_id = ? 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$uid]);
    $payments = $stmt->fetchAll();
}

// Fetch client cases
$cases = $pdo->prepare("SELECT id, case_number, title FROM cases WHERE client_id = ?");
$cases->execute([$uid]);
$myCases = $cases->fetchAll();

if (function_exists('render_header')) render_header('Payments');
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="dashboard-title">Payments</h2>
    <?php if($role !== 'admin'): ?>
      <a href="#" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#payModal">Make Payment</a>
    <?php endif; ?>
  </div>

  <?php if ($m = flash_get('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash_get('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>

  <div class="card p-3">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Tx Ref</th><th>FLW Ref</th><th>Case</th><th>Payer</th><th>Amount</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($payments): foreach ($payments as $p): ?>
            <tr>
              <td><?= e($p['id']) ?></td>
              <td><?= e($p['tx_ref']) ?></td>
              <td><?= e($p['flw_ref'] ?? '-') ?></td>
              <td><?= e($p['case_number'] ?? '-') ?></td>
              <td><?= e($p['payer_name'] ?? '-') ?></td>
              <td><?= number_format($p['amount'],2) ?> <?= e($p['currency'] ?? 'MWK') ?></td>
              <td>
                <?php 
                $s = strtolower($p['status'] ?? 'pending'); 
                $cls = $s === 'successful' ? 'success' : ($s === 'pending' ? 'warning' : 'secondary'); 
                ?>
                <span class="badge bg-<?= e($cls) ?>"><?= ucfirst(e($s)) ?></span>
              </td>
              <td><?= e($p['created_at']) ?></td>
              <td>
                <?php if ($role === 'admin' && $s === 'pending'): ?>
                  <form method="post" class="d-inline">
                      <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                      <input type="hidden" name="action" value="approve">
                      <button class="btn btn-sm btn-success">Approve</button>
                  </form>
                  <form method="post" class="d-inline ms-1">
                      <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                      <input type="hidden" name="action" value="cancel">
                      <button class="btn btn-sm btn-danger">Cancel</button>
                  </form>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="9" class="text-center text-muted">No payments yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Make Payment Modal -->
<?php if($role !== 'admin'): ?>
<div class="modal fade" id="payModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Make Payment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Case (optional)</label>
          <select name="case_id" class="form-select">
            <option value="">-- No case --</option>
            <?php foreach($myCases as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['case_number']) ?> — <?= e($c['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label>Amount (MWK)</label><input name="amount" type="number" step="0.01" min="1" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Proceed to Pay</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if (function_exists('render_footer')) render_footer(); ?>
