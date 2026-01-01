<?php
// public/admin_payments.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

require_login();
if ($_SESSION['role'] !== 'admin') { header('Location: index.php'); exit; }

if (isset($_GET['reverify']) && is_numeric($_GET['reverify'])) {
    $id = (int)$_GET['reverify'];
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if ($p && !empty($p['flw_ref'])) {
        // verify via flutterwave transactions/{flw_ref}/verify
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => FLW_BASE_URL . "/transactions/" . intval($p['flw_ref']) . "/verify",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer " . FLW_SECRET_KEY]
        ]);
        $resp = curl_exec($ch); curl_close($ch);
        $res = json_decode($resp, true);
        if (isset($res['status']) && $res['status'] === 'success') {
            $data = $res['data'];
            $status = $data['status'] ?? $p['status'];
            $meta = json_encode($data);
            $u = $pdo->prepare("UPDATE payments SET status = ?, metadata = ?, updated_at = NOW() WHERE id = ?");
            $u->execute([$status, $meta, $id]);
            flash_set('success', 'Payment re-verified: ' . $status);
        } else {
            flash_set('error', 'Verification failed.');
        }
    } else {
        flash_set('error','Payment not found or missing flw_ref.');
    }
    header('Location: admin_payments.php'); exit;
}

$payments = $pdo->query("SELECT p.*, u.name AS user_name FROM payments p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC")->fetchAll();
render_header('Payments - Admin');
?>
<div class="container py-4 main-content">
  <h3>All Payments</h3>
  <?php if ($m=flash_get('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m=flash_get('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>

  <table class="table table-striped">
    <thead><tr><th>#</th><th>User</th><th>Tx Ref</th><th>FLW Ref</th><th>Amount</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($payments as $p): ?>
        <tr>
          <td><?= e($p['id']) ?></td>
          <td><?= e($p['user_name']) ?></td>
          <td><?= e($p['tx_ref']) ?></td>
          <td><?= e($p['flw_ref']) ?></td>
          <td><?= e(number_format($p['amount'],2)) ?></td>
          <td><?= e($p['status']) ?></td>
          <td><?= e($p['created_at']) ?></td>
          <td>
            <?php if ($p['flw_ref']): ?>
              <a class="btn btn-sm btn-outline-primary" href="?reverify=<?= e($p['id']) ?>">Re-verify</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
