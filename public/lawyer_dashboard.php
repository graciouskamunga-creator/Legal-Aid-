<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

// Ensure user is logged in and is a lawyer
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'lawyer') {
    header('Location: index.php'); 
    exit;
}

$user = current_user();
$uid = $user['id'];

// KPIs

// Assigned cases
$assignedCasesStmt = $pdo->prepare("SELECT COUNT(*) FROM cases WHERE assigned_to = ?");
$assignedCasesStmt->execute([$uid]);
$assignedCases = $assignedCasesStmt->fetchColumn();

// Upcoming appointments (use staff_id instead of lawyer_id)
$upcomingStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE staff_id = ? AND appointment_time > NOW() AND status IN ('confirmed','rescheduled')");
$upcomingStmt->execute([$uid]);
$upcomingAppts = $upcomingStmt->fetchColumn();

// Documents associated with assigned cases
$docStmt = $pdo->prepare("SELECT COUNT(*) FROM documents d JOIN cases c ON d.case_id = c.id WHERE c.assigned_to = ?");
$docStmt->execute([$uid]);
$myDocs = $docStmt->fetchColumn();

// Recent assigned cases
$recentCasesStmt = $pdo->prepare("SELECT c.*, u.name AS client_name FROM cases c LEFT JOIN users u ON c.client_id = u.id WHERE c.assigned_to = ? ORDER BY c.created_at DESC LIMIT 10");
$recentCasesStmt->execute([$uid]);
$recentCases = $recentCasesStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Lawyer Dashboard — <?= htmlspecialchars(SITE_NAME) ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="assets/css/main.css" rel="stylesheet">
  
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold" href="#">Lawyer Panel</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navLawyer"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="navLawyer">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'lawyer_dashboard.php' ? 'active' : '' ?>" href="lawyer_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="cases.php"><i class="bi bi-folder"></i> My Cases</a></li>
        <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
        <li class="nav-item"><a class="nav-link" href="documents.php"><i class="bi bi-file-earmark-text"></i> Documents</a></li>
        <li class="nav-item"><a class="nav-link text-warning" href="index.php?logout=1"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="dashboard-title">Welcome, <?= htmlspecialchars($user['name']) ?></h2>
      <p class="text-muted small mb-0">Cases and appointments assigned to you</p>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-12 col-sm-6 col-lg-4">
      <div class="card p-3 text-center">
        <h6>Assigned Cases</h6>
        <h3><?= (int)$assignedCases ?></h3>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-4">
      <div class="card p-3 text-center">
        <h6>Upcoming Appointments</h6>
        <h3><?= (int)$upcomingAppts ?></h3>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-4">
      <div class="card p-3 text-center">
        <h6>Documents (Assigned)</h6>
        <h3><?= (int)$myDocs ?></h3>
      </div>
    </div>
  </div>

  <div class="row mt-4">
    <div class="col-12">
      <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="mb-0">Recent Assigned Cases</h5>
          <a href="cases.php" class="btn btn-sm btn-outline-primary">Manage Cases</a>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead><tr><th>#</th><th>Case No.</th><th>Title</th><th>Client</th><th>Date</th></tr></thead>
            <tbody>
              <?php if ($recentCases): foreach ($recentCases as $c): ?>
                <tr>
                  <td><?= (int)$c['id'] ?></td>
                  <td><?= htmlspecialchars($c['case_number']) ?></td>
                  <td><?= htmlspecialchars($c['title']) ?></td>
                  <td><?= htmlspecialchars($c['client_name'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($c['created_at']) ?></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="5" class="text-center text-muted">No cases assigned.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php render_footer(); ?>
