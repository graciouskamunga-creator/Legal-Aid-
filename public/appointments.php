<?php
// public/appointments.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$user = current_user();
$role = $_SESSION['role'];
$uid = $_SESSION['user_id'];

// Create appointment (client)
if ($role === 'client' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request') {
    $case_id = intval($_POST['case_id'] ?? 0);
    $when = trim($_POST['appointment_time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (!$case_id || !$when) { 
        flash_set('error','Case and date/time required.');
        header('Location: appointments.php'); exit;
    }
    $stmt = $pdo->prepare("INSERT INTO appointments (case_id, client_id, appointment_time, status, notes, created_at) VALUES (?, ?, ?, 'pending', ?, NOW())");
    $stmt->execute([$case_id, $uid, $when, $notes]);
    flash_set('success','Appointment requested; awaiting admin approval.');
    header('Location: appointments.php'); exit;
}

// Admin approve/cancel
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['approve','cancel'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        $newStatus = $_POST['action'] === 'approve' ? 'confirmed' : 'cancelled';
        $stmt = $pdo->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        flash_set('success', "Appointment {$newStatus}.");
    }
    header('Location: appointments.php'); exit;
}

// Lawyer/Paralegal reschedule
if (in_array($role, ['lawyer','paralegal']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reschedule') {
    $id = intval($_POST['id'] ?? 0);
    $newTime = trim($_POST['appointment_time'] ?? '');
    if ($id && $newTime) {
        $stmt = $pdo->prepare("UPDATE appointments SET appointment_time = ?, status = 'rescheduled', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newTime, $id]);
        flash_set('success','Appointment rescheduled (admin will review).');
    }
    header('Location: appointments.php'); exit;
}

// List appointments according to role
if ($role === 'client') {
    $stmt = $pdo->prepare("
        SELECT a.*, c.title AS case_title, u.name AS staff_name
        FROM appointments a
        LEFT JOIN cases c ON a.case_id=c.id
        LEFT JOIN users u ON a.staff_id=u.id
        WHERE a.client_id = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$uid]);
    $appts = $stmt->fetchAll();
} elseif ($role === 'admin') {
    $appts = $pdo->query("
        SELECT a.*, c.title AS case_title, cu.name AS client_name, su.name AS staff_name
        FROM appointments a
        LEFT JOIN cases c ON a.case_id=c.id
        LEFT JOIN users cu ON a.client_id=cu.id
        LEFT JOIN users su ON a.staff_id=su.id
        ORDER BY a.created_at DESC
    ")->fetchAll();
} else { // lawyer/paralegal
    $stmt = $pdo->prepare("
        SELECT a.*, c.title AS case_title, cu.name AS client_name
        FROM appointments a
        LEFT JOIN cases c ON a.case_id=c.id
        LEFT JOIN users cu ON a.client_id=cu.id
        WHERE a.staff_id = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$uid]);
    $appts = $stmt->fetchAll();
}

// fetch cases for client when requesting
$myCases = [];
if ($role === 'client') {
    $stmt = $pdo->prepare("SELECT id, case_number, title FROM cases WHERE client_id = ?");
    $stmt->execute([$uid]);
    $myCases = $stmt->fetchAll();
}

if (function_exists('render_header')) render_header('Appointments');
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="dashboard-title">Appointments</h2>
    <?php if ($role === 'client'): ?>
      <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestModal">Request Appointment</button>
    <?php endif; ?>
  </div>

  <?php if ($m = flash_get('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash_get('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>

  <div class="card p-3">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr><th>#</th><th>Case</th><th>Client</th><th>Staff</th><th>When</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($appts): foreach ($appts as $a): ?>
            <tr>
              <td><?= e($a['id']) ?></td>
              <td><?= e($a['case_title'] ?? '-') ?></td>
              <td><?= e($a['client_name'] ?? '-') ?></td>
              <td><?= e($a['staff_name'] ?? '-') ?></td>
              <td><?= e($a['appointment_time'] ?? '-') ?></td>
              <td><?= e(ucfirst($a['status'] ?? '-')) ?></td>
              <td>
                <?php if ($role === 'admin'): ?>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-success">Approve</button>
                  </form>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-sm btn-danger">Cancel</button>
                  </form>
                <?php elseif (in_array($role,['lawyer','paralegal'])): ?>
                  <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#rescheduleModal" data-id="<?= e($a['id']) ?>">Reschedule</button>
                <?php else: ?>
                  — 
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="text-center text-muted">No appointments.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Request Modal (client) -->
<div class="modal fade" id="requestModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="request">
      <div class="modal-header"><h5 class="modal-title">Request Appointment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Case</label>
          <select name="case_id" class="form-select" required>
            <option value="">Select case</option>
            <?php foreach($myCases as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['case_number']) ?> — <?= e($c['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label>Date & Time</label><input name="appointment_time" type="datetime-local" class="form-control" required></div>
        <div class="mb-2"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Request</button></div>
    </form>
  </div>
</div>

<!-- Reschedule Modal (lawyer/paralegal) -->
<div class="modal fade" id="rescheduleModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="reschedule">
      <input type="hidden" name="id" id="reschedule_id">
      <div class="modal-header"><h5 class="modal-title">Reschedule Appointment</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>New Date & Time</label><input name="appointment_time" id="reschedule_time" type="datetime-local" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Reschedule</button></div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
var resModal = document.getElementById('rescheduleModal');
if (resModal) resModal.addEventListener('show.bs.modal', function(e){
  var btn = e.relatedTarget;
  document.getElementById('reschedule_id').value = btn.getAttribute('data-id');
});
</script>

<?php if (function_exists('render_footer')) render_footer(); ?>
