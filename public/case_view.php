<?php
// public/case_view.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$user = current_user();
$id = $_GET['id'] ?? 0;

// Fetch case details
$stmt = $pdo->prepare("SELECT c.*, u.name AS client_name, a.name AS assigned_name 
                       FROM cases c
                       LEFT JOIN users u ON c.client_id=u.id
                       LEFT JOIN users a ON c.assigned_to=a.id
                       WHERE c.id=?");
$stmt->execute([$id]);
$case = $stmt->fetch();

if (!$case) { die("Case not found."); }

// Handle new note submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['note'])) {
    $note = trim($_POST['note']);
    if ($note && $user['role'] === 'lawyer') {
        $stmt = $pdo->prepare("INSERT INTO case_notes (case_id, user_id, note) VALUES (?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $note]);
        flash_set('success', 'Note added successfully.');
        header("Location: case_view.php?id=" . $id);
        exit;
    }
}

// Fetch notes
$stmt = $pdo->prepare("SELECT n.*, u.name FROM case_notes n JOIN users u ON n.user_id=u.id WHERE n.case_id=? ORDER BY n.created_at DESC");
$stmt->execute([$id]);
$notes = $stmt->fetchAll();

$succ = flash_get('success');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Case Details - <?= SITE_NAME ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/main.css" rel="stylesheet">
</head>
<body>
<div class="container my-5">
  <h3 class="mb-3 text-primary">Case Details</h3>

  <?php if ($succ): ?><div class="alert alert-success"><?= e($succ) ?></div><?php endif; ?>

  <div class="card p-3 mb-4">
    <h5 class="text-dark"><?= e($case['title']) ?></h5>
    <p><strong>Case Number:</strong> <?= e($case['case_number']) ?></p>
    <p><strong>Client:</strong> <?= e($case['client_name']) ?></p>
    <p><strong>Assigned Lawyer:</strong> <?= e($case['assigned_name'] ?? 'Unassigned') ?></p>
    <p><strong>Status:</strong> <span class="badge bg-secondary"><?= e($case['status']) ?></span></p>
    <hr>
    <p><strong>Description:</strong><br><?= nl2br(e($case['description'])) ?></p>
  </div>

  <?php if ($user['role'] === 'lawyer'): ?>
  <div class="card p-3 mb-4">
    <h5>Add Note</h5>
    <form method="post">
      <textarea name="note" class="form-control mb-2" rows="3" placeholder="Write your note here..." required></textarea>
      <button class="btn btn-primary">Save Note</button>
    </form>
  </div>
  <?php endif; ?>

  <div class="card p-3">
    <h5 class="mb-3">Case Notes</h5>
    <?php if (empty($notes)): ?>
      <p class="text-muted">No notes added yet.</p>
    <?php else: ?>
      <?php foreach ($notes as $n): ?>
        <div class="border-bottom pb-2 mb-2">
          <p class="mb-1"><strong><?= e($n['name']) ?></strong> <small class="text-muted">(<?= e($n['created_at']) ?>)</small></p>
          <p><?= nl2br(e($n['note'])) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <a href="cases.php" class="btn btn-outline-primary mt-4">← Back to Cases</a>
</div>
</body>
</html>
