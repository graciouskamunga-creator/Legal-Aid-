<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

//require_login();
//require_role('admin');

$action = $_GET['action'] ?? '';

// Promote user role
if ($action === 'promote' && isset($_GET['id']) && isset($_GET['role'])) {
    $id = (int)$_GET['id'];
    $role = in_array($_GET['role'], ['admin','lawyer','paralegal','staff','client']) ? $_GET['role'] : 'client';
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $id]);
    flash_set('success','User role updated.');
    log_action($_SESSION['user_id'],'promote_user',"User $id promoted to $role");
    header('Location: users.php'); exit;
}

// Toggle user active/inactive status
if ($action === 'toggle' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if ($user) {
        $newStatus = $user['is_active'] ? 0 : 1;
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        flash_set('success', $newStatus ? 'User reactivated.' : 'User deactivated.');
    }
    header('Location: users.php'); exit;
}

// "Delete" user = set inactive
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id === $_SESSION['user_id']) { 
        flash_set('error','You cannot deactivate your own account.'); 
        header('Location: users.php'); exit; 
    }
    $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
    flash_set('success','User set to inactive.');
    header('Location: users.php'); exit;
}

// Fetch users
$users = $pdo->query("SELECT id, role, name, email, phone, is_active, created_at FROM users ORDER BY created_at DESC")->fetchAll();

render_header('User Management');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4>Users</h4>
  <a class="btn btn-primary" href="register.php">Create User</a>
</div>

<?php if ($msg = flash_get('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash_get('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>

<table class="table table-striped">
<thead>
<tr>
    <th>#</th>
    <th>Name</th>
    <th>Email</th>
    <th>Role</th>
    <th>Phone</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($users as $u): ?>
<tr>
  <td><?= e($u['id']) ?></td>
  <td><?= e($u['name']) ?></td>
  <td><?= e($u['email']) ?></td>
  <td><?= e($u['role']) ?></td>
  <td><?= e($u['phone']) ?></td>
  <td>
      <?= $u['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?>
  </td>
  <td>
    <div class="btn-group">
      <a class="btn btn-sm btn-outline-primary" href="users.php?action=promote&id=<?=e($u['id'])?>&role=admin">Make Admin</a>
      <a class="btn btn-sm btn-outline-secondary" href="users.php?action=promote&id=<?=e($u['id'])?>&role=lawyer">Make Lawyer</a>
      <a class="btn btn-sm btn-outline-secondary" href="users.php?action=promote&id=<?=e($u['id'])?>&role=paralegal">Make Paralegal</a>
      <a class="btn btn-sm btn-outline-warning" href="users.php?action=toggle&id=<?=e($u['id'])?>">
        <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
      </a>
      <?php if ($u['id'] !== $_SESSION['user_id']): ?>
      <a class="btn btn-sm btn-danger" href="users.php?action=delete&id=<?=e($u['id'])?>" onclick="return confirm('Set this user to inactive?')">Set Inactive</a>
      <?php endif; ?>
    </div>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php render_footer(); ?>
