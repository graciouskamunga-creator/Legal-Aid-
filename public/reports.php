<?php
// public/reports.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/layout.php';

if ($_SESSION['role'] !== 'admin') { header('Location: index.php'); exit; }

render_header('Reports');

// Export to CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=report.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Case ID', 'Client', 'Lawyer', 'Status', 'Created']);
    $rows = $pdo->query("SELECT c.id,u.name AS client,a.name AS lawyer,c.status,c.created_at FROM cases c
        LEFT JOIN users u ON c.client_id=u.id
        LEFT JOIN users a ON c.assigned_to=a.id")->fetchAll();
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

// Totals
$totalCases    = $pdo->query("SELECT COUNT(*) FROM cases")->fetchColumn();
$totalPayments = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='successful'")->fetchColumn();
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Case status distribution for pie chart
$statusData = $pdo->query("SELECT status, COUNT(*) as count FROM cases GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$statuses = array_column($statusData, 'status');
$statusCounts = array_column($statusData, 'count');
?>
<h3>Reports Dashboard</h3>
<div class="row g-3 mt-3">
    <div class="col-md-4">
        <div class="card p-3 text-center">
            <h6>Total Cases</h6>
            <h2><?= e($totalCases) ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 text-center">
            <h6>Total Payments</h6>
            <h2>MWK <?= e(number_format($totalPayments,2)) ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 text-center">
            <h6>Total Users</h6>
            <h2><?= e($totalUsers) ?></h2>
        </div>
    </div>
</div>

<div class="row mt-5">
    <div class="col-md-6">
        <div class="card p-3">
            <h6 class="mb-3">Totals Overview</h6>
            <canvas id="totalsChart"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3">
            <h6 class="mb-3">Case Status Distribution</h6>
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<div class="mt-4">
    <a href="?export=1" class="btn btn-primary">Export Case Report (CSV)</a>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const totalsCtx = document.getElementById('totalsChart').getContext('2d');
const totalsChart = new Chart(totalsCtx, {
    type: 'bar',
    data: {
        labels: ['Cases', 'Payments', 'Users'],
        datasets: [{
            label: 'Counts / Amounts',
            data: [<?= (int)$totalCases ?>, <?= (float)$totalPayments ?>, <?= (int)$totalUsers ?>],
            backgroundColor: ['#0d6efd','#198754','#ffc107']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'pie',
    data: {
        labels: <?= json_encode($statuses) ?>,
        datasets: [{
            data: <?= json_encode($statusCounts) ?>,
            backgroundColor: ['#0d6efd','#198754','#ffc107','#dc3545','#6c757d']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<?php render_footer(); ?>
