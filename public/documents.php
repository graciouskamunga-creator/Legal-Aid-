<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($_SESSION['user_id'])) { 
    header('Location: index.php'); 
    exit;
}
$user = current_user();
$role = $_SESSION['role']; 
$uid = $_SESSION['user_id'];

// Upload handling
if (in_array($role, ['lawyer','paralegal','admin']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $case_id = intval($_POST['case_id'] ?? 0);
    if (!$case_id || empty($_FILES['file']['name'])) {
        flash_set('error','Case and file required.');
        header('Location: documents.php'); exit;
    }

    $f = $_FILES['file'];
    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $fn = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/' . $fn;
    if (!is_dir(__DIR__ . '/../uploads')) mkdir(__DIR__ . '/../uploads', 0777, true);

    if (move_uploaded_file($f['tmp_name'], $dest)) {
        $stmt = $pdo->prepare("INSERT INTO documents (case_id, uploaded_by, filename, original_name, mime, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$case_id, $uid, $fn, $f['name'], $f['type']]);
        flash_set('success','File uploaded.');
    } else {
        flash_set('error','Upload failed.');
    }
    header('Location: documents.php'); exit;
}

// Download
if (isset($_GET['download']) && is_numeric($_GET['download'])) {
    $docId = intval($_GET['download']);
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
    $stmt->execute([$docId]);
    $doc = $stmt->fetch();
    if ($doc) {
        $file = __DIR__ . '/../uploads/' . $doc['filename'];
        if (file_exists($file)) {
            // Clients can only access their cases
            if ($role === 'client') {
                $c = $pdo->prepare("SELECT client_id FROM cases WHERE id = ?");
                $c->execute([$doc['case_id']]); $cx = $c->fetch();
                if (!$cx || $cx['client_id'] != $uid) { http_response_code(403); echo "Forbidden"; exit; }
            }
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="'.basename($doc['original_name']).'"');
            header('Content-Length: ' . filesize($file));
            readfile($file); exit;
        }
    }
    http_response_code(404); echo "Not found"; exit;
}

// List documents
if ($role === 'client') {
    $stmt = $pdo->prepare("SELECT d.*, c.case_number FROM documents d JOIN cases c ON d.case_id=c.id WHERE c.client_id = ? ORDER BY d.uploaded_at DESC");
    $stmt->execute([$uid]);
    $docs = $stmt->fetchAll();
} elseif (in_array($role, ['lawyer','paralegal'])) {
    $stmt = $pdo->prepare("SELECT d.*, c.case_number FROM documents d JOIN cases c ON d.case_id=c.id WHERE d.uploaded_by = ? ORDER BY d.uploaded_at DESC");
    $stmt->execute([$uid]);
    $docs = $stmt->fetchAll();
} else { // admin
    $docs = $pdo->query("SELECT d.*, c.case_number FROM documents d JOIN cases c ON d.case_id=c.id ORDER BY d.uploaded_at DESC")->fetchAll();
}

// Cases for upload select
$casesForUpload = $pdo->query("SELECT id, case_number, title FROM cases ORDER BY id DESC")->fetchAll();

if (function_exists('render_header')) render_header('Documents');
?>
<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="dashboard-title">Documents</h2>
    <?php if (in_array($role,['lawyer','paralegal','admin'])): ?>
      <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">Upload Document</button>
    <?php endif; ?>
  </div>

  <?php if ($m = flash_get('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash_get('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>

  <div class="card p-3">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Case</th><th>File</th><th>Uploaded By</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($docs): foreach ($docs as $d): 
            $uploader = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $uploader->execute([$d['uploaded_by']]); 
            $up = $uploader->fetch(); ?>
            <tr>
              <td><?= e($d['id']) ?></td>
              <td><?= e($d['case_number']) ?></td>
              <td><?= e($d['original_name']) ?></td>
              <td><?= e($up['name'] ?? '—') ?></td>
              <td><?= e($d['uploaded_at']) ?></td>
              <td><a class="btn btn-sm btn-primary" href="documents.php?download=<?= e($d['id']) ?>">Download</a></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="6" class="text-center text-muted">No documents found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="action" value="upload">
      <div class="modal-header"><h5 class="modal-title">Upload Document</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Case</label>
          <select name="case_id" class="form-select" required>
            <option value="">Select case</option>
            <?php foreach($casesForUpload as $c): ?>
              <option value="<?= e($c['id']) ?>"><?= e($c['case_number']) ?> — <?= e($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label>File</label><input type="file" name="file" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Upload</button></div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if (function_exists('render_footer')) render_footer(); ?>
