<?php
// public/client_dashboard.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'client') {
    header('Location: index.php'); exit;
}

$user = current_user();
$uid = $_SESSION['user_id'];

// client-specific KPIs
$myCases = $pdo->prepare("SELECT COUNT(*) FROM cases WHERE client_id = ?");
$myCases->execute([$uid]); $myCasesCount = $myCases->fetchColumn();

$myAppointments = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = ? AND appointment_time > NOW() AND status IN ('confirmed','rescheduled')");
$myAppointments->execute([$uid]); $myAppointmentsCount = $myAppointments->fetchColumn();

$myPaid = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id = ? AND status='successful'");
$myPaid->execute([$uid]); $myPaidTotal = $myPaid->fetchColumn();

$myPending = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id = ? AND status='pending'");
$myPending->execute([$uid]); $myPendingTotal = $myPending->fetchColumn();

render_header('Client Dashboard');
?>
<div class="container main-content">
  <div class="row mb-3">
    <div class="col-12">
      <p class="text-muted">Welcome, <?= e($user['name']) ?> — quick access to your cases, appointments and payments.</p>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-4"><div class="card p-3 stats-card"><h6>My Cases</h6><h2><?= e($myCasesCount) ?></h2></div></div>
    <div class="col-md-4"><div class="card p-3 stats-card"><h6>Appointments</h6><h2><?= e($myAppointmentsCount) ?></h2></div></div>
    <div class="col-md-4"><div class="card p-3 stats-card"><h6>Total Paid</h6><h2>MK <?= number_format($myPaidTotal,2) ?></h2><small class="text-muted">Pending: MK <?= number_format($myPendingTotal,2) ?></small></div></div>
  </div>

  <div class="row mt-3">
    <div class="col-md-6">
      <div class="card p-3">
        <h6>Quick Actions</h6>
        <div class="d-grid gap-2">
          <a class="btn btn-primary" href="cases.php">View My Cases</a>
          <a class="btn btn-outline-primary" href="appointments.php">Request Appointment</a>
          <a class="btn btn-outline-primary" href="payments.php">Make Payment</a>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card p-3">
        <h6>Support</h6>
        <p class="text-muted">Need help? Contact your assigned lawyer via the case view or contact admin.</p>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
