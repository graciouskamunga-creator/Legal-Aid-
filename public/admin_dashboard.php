<?php
// public/admin_dashboard.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

// Require login & admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$user = current_user();

// KPIs
$totalUsers   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalClients = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$totalStaff   = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('lawyer','paralegal')")->fetchColumn();
$totalCases   = $pdo->query("SELECT COUNT(*) FROM cases")->fetchColumn();
$pendingAppts = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();

// Payments
$paidTotal    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('success','successful')")->fetchColumn();
$pendingTotal = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='pending'")->fetchColumn();
$failedTotal  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('failed','cancelled')")->fetchColumn();

// Recent payments
$recentPayments = $pdo->query("
    SELECT p.*, u.name AS payer_name, COALESCE(u.email,'-') AS payer_email
    FROM payments p
    LEFT JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 10
")->fetchAll();

// Recent cases
$recentCases = $pdo->query("
    SELECT c.*, u.name AS client_name
    FROM cases c
    LEFT JOIN users u ON c.client_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 8
")->fetchAll();

// Render header (navbar included)
render_header('Admin Dashboard');
?>

<div class="container-fluid px-4 py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="dashboard-title">Welcome, <?= htmlspecialchars($user['name']) ?></h2>
      <p class="text-muted small mb-0">Administrator overview and system controls</p>
    </div>
  </div>

  <!-- KPI CARDS -->
  <div class="row g-4">
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card p-3 text-center shadow-sm">
        <h6>Total Users</h6>
        <h3><?= (int)$totalUsers ?></h3>
        <small class="text-muted">Clients & staff</small>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card p-3 text-center shadow-sm">
        <h6>Clients</h6>
        <h3><?= (int)$totalClients ?></h3>
        <small class="text-muted">Registered clients</small>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card p-3 text-center shadow-sm">
        <h6>Cases</h6>
        <h3><?= (int)$totalCases ?></h3>
        <small class="text-muted">All cases</small>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card p-3 text-center shadow-sm">
        <h6>Pending Appointments</h6>
        <h3><?= (int)$pendingAppts ?></h3>
        <small class="text-muted">Needs approval</small>
      </div>
    </div>
  </div>

  <!-- PAYMENTS SUMMARY -->
  <div class="row mt-4 g-4">
    <div class="col-12 col-lg-4">
      <div class="card p-3 shadow-sm">
        <h6>Total Paid</h6>
        <h3>MWK <?= number_format($paidTotal,2) ?></h3>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="card p-3 shadow-sm">
        <h6>Pending Payments</h6>
        <h3>MWK <?= number_format($pendingTotal,2) ?></h3>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="card p-3 shadow-sm">
        <h6>Failed / Cancelled</h6>
        <h3>MWK <?= number_format($failedTotal,2) ?></h3>
      </div>
    </div>
  </div>

  <!-- RECENT PAYMENTS AND CASES -->
  <div class="row mt-4 g-4">
    <div class="col-12 col-lg-7">
      <div class="card p-3 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="mb-0">Recent Payments</h5>
          <a href="admin_payments.php" class="btn btn-sm btn-outline-primary">View all</a>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead>
              <tr><th>#</th><th>Payer</th><th>Amount</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
              <?php if ($recentPayments): foreach ($recentPayments as $p): ?>
              <tr>
                <td><?= (int)$p['id'] ?></td>
                <td><?= htmlspecialchars($p['payer_name'] ?: $p['payer_email'] ?: '—') ?></td>
                <td><?= number_format($p['amount'],2) ?></td>
                <td>
                  <?php
                    $s = strtolower($p['status'] ?? '');
                    $cls = $s === 'successful' || $s === 'success' ? 'success' : ($s === 'pending' ? 'warning' : 'secondary');
                  ?>
                  <span class="badge bg-<?= $cls ?>"><?= ucfirst($s ?: 'unknown') ?></span>
                </td>
                <td><?= htmlspecialchars($p['created_at'] ?? '-') ?></td>
              </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="5" class="text-center text-muted">No payments yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <div class="card p-3 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="mb-0">Recent Cases</h5>
          <a href="cases.php" class="btn btn-sm btn-outline-primary">View all</a>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle small">
            <thead><tr><th>#</th><th>Case</th><th>Client</th><th>Date</th></tr></thead>
            <tbody>
              <?php if ($recentCases): foreach ($recentCases as $c): ?>
                <tr>
                  <td><?= (int)$c['id'] ?></td>
                  <td><?= htmlspecialchars($c['case_number']) ?></td>
                  <td><?= htmlspecialchars($c['client_name'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($c['created_at']) ?></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center text-muted">No cases yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
//  Render footer (closes HTML correctly)
render_footer();
?>
