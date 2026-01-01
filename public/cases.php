<?php
// public/cases.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php'; // optional, provides render_header/render_footer

// require login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}
$user = current_user();
$role = $_SESSION['role'] ?? 'guest';
$uid = $_SESSION['user_id'];

// Handle create (admin)
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $client_id = intval($_POST['client_id'] ?? 0);

    if (!$title || !$client_id) {
        flash_set('error', 'Title and client required.');
        header('Location: cases.php'); exit;
    }
    $case_number = 'CASE-' . strtoupper(bin2hex(random_bytes(3)));
    $stmt = $pdo->prepare("INSERT INTO cases (case_number, title, description, client_id, status, created_at) VALUES (?, ?, ?, ?, 'Open', NOW())");
    $stmt->execute([$case_number, $title, $description, $client_id]);
    flash_set('success', 'Case created.');
    header('Location: cases.php'); exit;
}

// Handle assign (admin)
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign') {
    $case_id = intval($_POST['case_id'] ?? 0);
    $assigned_to = intval($_POST['assigned_to'] ?? 0);
    if ($case_id && $assigned_to) {
        $stmt = $pdo->prepare("UPDATE cases SET assigned_to = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$assigned_to, $case_id]);
        flash_set('success', 'Case assigned.');
    }
    header('Location: cases.php'); exit;
}

// Handle add note (lawyer/paralegal)
if (in_array($role, ['lawyer','paralegal']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_note') {
    $case_id = intval($_POST['case_id'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    if ($case_id && $note) {
        $stmt = $pdo->prepare("INSERT INTO notes (case_id, user_id, note, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$case_id, $uid, $note]);
        flash_set('success', 'Note added to case.');
    }
    header('Location: cases.php'); exit;
}

// Listing logic
if ($role === 'client') {
    $stmt = $pdo->prepare("SELECT c.*, u.name AS assigned_name FROM cases c LEFT JOIN users u ON c.assigned_to = u.id WHERE c.client_id = ? ORDER BY c.created_at DESC");
    $stmt->execute([$uid]);
    $cases = $stmt->fetchAll();
} elseif (in_array($role, ['lawyer','paralegal'])) {
    $stmt = $pdo->prepare("SELECT c.*, u.name AS client_name FROM cases c LEFT JOIN users u ON c.client_id = u.id WHERE c.assigned_to = ? ORDER BY c.created_at DESC");
    $stmt->execute([$uid]);
    $cases = $stmt->fetchAll();
} else { // admin or others
    $cases = $pdo->query("SELECT c.*, cu.name AS client_name, au.name AS assigned_name FROM cases c LEFT JOIN users cu ON c.client_id=cu.id LEFT JOIN users au ON c.assigned_to=au.id ORDER BY c.created_at DESC")->fetchAll();
}

// load staff for assignment (admin)
$staff = [];
if ($role === 'admin') {
    $staff = $pdo->query("SELECT id,name,role FROM users WHERE role IN ('lawyer','paralegal') ORDER BY name")->fetchAll();
}

// load clients (admin to create-case)
$clients = [];
if ($role === 'admin') {
    $clients = $pdo->query("SELECT id,name,email FROM users WHERE role='client' ORDER BY name")->fetchAll();
}

// render header (if present)
if (function_exists('render_header')) render_header('Cases');
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="dashboard-title">Cases</h2>
    <?php if ($role === 'admin'): ?>
      <div>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#createCaseModal">Create Case</button>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($m = flash_get('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash_get('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>

  <div class="card p-3">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr><th>#</th><th>Case No.</th><th>Title</th><th>Client</th><th>Assigned</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($cases): foreach ($cases as $c): ?>
            <tr>
              <td><?= e($c['id']) ?></td>
              <td><?= e($c['case_number']) ?></td>
              <td><?= e($c['title']) ?></td>
              <td><?= e($c['client_name'] ?? '-') ?></td>
              <td><?= e($c['assigned_name'] ?? '-') ?></td>
              <td><?= e($c['status'] ?? '-') ?></td>
              <td>
                <a class="btn btn-sm btn-outline-primary" href="case_view.php?id=<?= e($c['id']) ?>">View</a>
                <?php if ($role === 'admin'): ?>
                  <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#assignModal" data-case="<?= e($c['id']) ?>">Assign</button>
                <?php endif; ?>
                <?php if (in_array($role, ['lawyer','paralegal'])): ?>
                  <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#noteModal" data-case="<?= e($c['id']) ?>">Add Note</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="text-center text-muted">No cases found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Create Case Modal (admin) -->
<div class="modal fade" id="createCaseModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="create">
      <div class="modal-header"><h5 class="modal-title">Create Case</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Title</label><input name="title" class="form-control" required></div>
        <div class="mb-2"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
        <div class="mb-2"><label>Client</label>
          <select name="client_id" class="form-select" required>
            <option value="">Select client</option>
            <?php foreach($clients as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> &lt;<?= e($c['email']) ?>&gt;</option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Create</button></div>
    </form>
  </div>
</div>

<!-- Assign Modal (admin) -->
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="assign">
      <input type="hidden" name="case_id" id="assign_case_id">
      <div class="modal-header"><h5 class="modal-title">Assign Case</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Assign to</label>
          <select name="assigned_to" class="form-select" required>
            <option value="">Select staff</option>
            <?php foreach($staff as $s): ?><option value="<?= e($s['id']) ?>"><?= e($s['name']) ?> (<?= e($s['role']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Assign</button></div>
    </form>
  </div>
</div>

<!-- Add Note Modal (lawyer/paralegal) -->
<div class="modal fade" id="noteModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="add_note">
      <input type="hidden" name="case_id" id="note_case_id">
      <div class="modal-header"><h5 class="modal-title">Add Note</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><textarea name="note" class="form-control" rows="5" placeholder="Add note..." required></textarea></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Save Note</button></div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
var assignModal = document.getElementById('assignModal');
if (assignModal) assignModal.addEventListener('show.bs.modal', function(e){
  var btn = e.relatedTarget;
  document.getElementById('assign_case_id').value = btn.getAttribute('data-case');
});
var noteModal = document.getElementById('noteModal');
if (noteModal) noteModal.addEventListener('show.bs.modal', function(e){
  var btn = e.relatedTarget;
  document.getElementById('note_case_id').value = btn.getAttribute('data-case');
});
</script>

<?php if (function_exists('render_footer')) render_footer(); ?>
