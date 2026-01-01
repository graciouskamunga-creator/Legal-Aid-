<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = $_POST['to_id'];
    $msg = trim($_POST['message']);
    if ($msg) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id,receiver_id,message) VALUES (?,?,?)");
        $stmt->execute([$_SESSION['user_id'],$to,$msg]);
    }
    header('Location: messages.php'); exit;
}

$users = $pdo->query("SELECT id,name,role FROM users WHERE id<>".$_SESSION['user_id']." ORDER BY name")->fetchAll();

$stmt = $pdo->prepare("SELECT m.*, s.name AS sender, r.name AS receiver FROM messages m 
                       LEFT JOIN users s ON m.sender_id=s.id 
                       LEFT JOIN users r ON m.receiver_id=r.id 
                       WHERE sender_id=? OR receiver_id=? ORDER BY m.created_at DESC");
$stmt->execute([$_SESSION['user_id'],$_SESSION['user_id']]);
$msgs = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Messages</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/main.css" rel="stylesheet"></head>
<body>
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Messages</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#messageModal">Send Message</button>
  </div>

  <table class="table table-hover">
    <thead><tr><th>From</th><th>To</th><th>Message</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach($msgs as $m): ?>
      <tr>
        <td><?=e($m['sender'])?></td>
        <td><?=e($m['receiver'])?></td>
        <td><?=e($m['message'])?></td>
        <td><?=e($m['created_at'])?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title">Send Message</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label>Recipient</label>
          <select name="to_id" class="form-select" required>
            <?php foreach($users as $u): ?>
              <option value="<?=$u['id']?>"><?=$u['name']?> (<?=$u['role']?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label>Message</label><textarea name="message" class="form-control" required></textarea></div>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      <button class="btn btn-primary">Send</button></div>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
