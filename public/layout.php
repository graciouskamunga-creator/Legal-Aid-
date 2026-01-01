<?php
// public/layout.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

function render_header($title = '') {
  $user = current_user();
  $role = $user['role'] ?? 'guest';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= SITE_NAME ?><?= $title ? ' — ' . e($title) : '' ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
</head>
<body>

  <nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
      <a class="navbar-brand" href="#">
        <?= ucfirst($role) ?> Panel
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarMain">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">

          <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_dashboard.php' ? 'active' : '' ?>" href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="users.php"><i class="bi bi-people"></i> Users</a></li>
            <li class="nav-item"><a class="nav-link" href="cases.php"><i class="bi bi-folder"></i> Cases</a></li>
            <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_payments.php"><i class="bi bi-currency-exchange"></i> Payments</a></li>
            <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-clipboard-data"></i> Reports</a></li>

          <?php elseif ($role === 'lawyer'): ?>
            <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'lawyer_dashboard.php' ? 'active' : '' ?>" href="lawyer_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="cases.php"><i class="bi bi-folder"></i> My Cases</a></li>
            <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
            <li class="nav-item"><a class="nav-link" href="documents.php"><i class="bi bi-file-earmark-text"></i> Documents</a></li>

          <?php elseif ($role === 'paralegal'): ?>
            <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'paralegal_dashboard.php' ? 'active' : '' ?>" href="paralegal_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="cases.php"><i class="bi bi-folder"></i> My Cases</a></li>
            <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
            <li class="nav-item"><a class="nav-link" href="documents.php"><i class="bi bi-file-earmark-text"></i> Documents</a></li>

          <?php elseif ($role === 'client'): ?>
            <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'client_dashboard.php' ? 'active' : '' ?>" href="client_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="cases.php"><i class="bi bi-folder"></i> My Cases</a></li>
            <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
            <li class="nav-item"><a class="nav-link" href="payments.php"><i class="bi bi-currency-exchange"></i> Payments</a></li>
          <?php endif; ?>

          <?php if ($role !== 'guest'): ?>
            <li class="nav-item"><a class="nav-link text-warning" href="index.php?logout=1"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <main class="py-4">
<?php
}

function render_footer() { ?>
  </main>
  <footer class="text-center text-muted py-3 small">
    © <?= date('Y') ?> <?= SITE_NAME ?> — All Rights Reserved.<br>
    <p class="mt-2 mb-0">Developed by <strong>Gracious Kamunga</strong></p>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php } ?>
