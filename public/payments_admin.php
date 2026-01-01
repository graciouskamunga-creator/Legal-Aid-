<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

require_login();
require_role('admin');

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;

if ($action === 'verify' && $id) {
    $stmt = $pdo->prepare("UPDATE payments SET status='success' WHERE id=?");
    $stmt->execute([(int)$id]);
    flash_set('success','Payment marked as success.');
    header('Location: payments_admin.php'); exit;
}

if ($action === 'fail' && $id) {
    $stmt = $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?");
    $stmt->execute([(int)$id]);
    flash_set('success','Payment marked as failed.');
    header('Location: payments_admin.php'); exit;
}

if ($action === 'refund' && $id) {
    $stmt = $pdo->prepare("UPDATE payments SET status='refunded' WHERE id=?");
    $stmt->execute([(int)$id]);
    flash_set('success','Payment marked as refunded.');
    header('Location: payments_admin.php'); exit;
}

$payments = $pdo->query("SELECT p.*, u.name AS user_name FROM payments p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC")->fetchAll();

render_header('Payments Management');
?>
<h4>Payments</h4>
<?php if ($msg = flash_get('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<table class="table table-hover">
<thead><tr><th>#</th><th>User</th><th>Tx Ref</th><th>Amount</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($payments as $p): ?>
<tr>
  <td><?= e($p['id']) ?></td>
  <td><?= e($p['user_name']) ?></td>
  <td><?= e($p['tx_ref']) ?></td>
  <td><?= e($p['amount']) ?> <?= e($p['currency']) ?></td>
  <td><?= e($p['status']) ?></td>
  <td><?= e($p['created_at']) ?></td>
  <td>
    <?php if ($p['status'] !== 'success'): ?>
      <a class="btn btn-sm btn-success" href="payments_admin.php?action=verify&id=<?=e($p['id'])?>">Verify</a>
    <?php endif; ?>
    <?php if ($p['status'] !== 'refunded'): ?>
      <a class="btn btn-sm btn-warning" href="payments_admin.php?action=refund&id=<?=e($p['id'])?>">Refund</a>
    <?php endif; ?>
    <a class="btn btn-sm btn-danger" href="payments_admin.php?action=fail&id=<?=e($p['id'])?>">Mark Failed</a>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php render_footer(); ?>
