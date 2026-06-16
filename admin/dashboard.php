<?php
// ============================================================
// admin/dashboard.php – Admin Dashboard
// ============================================================
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';

$pdo = db();

// ── Stats ──────────────────────────────────────────────────
$stats = [];
$stats['total_claims']   = $pdo->query("SELECT COUNT(*) FROM claims")->fetchColumn();
$stats['approved']       = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='approved'")->fetchColumn();
$stats['rejected']       = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='rejected'")->fetchColumn();
$stats['pending']        = $pdo->query("SELECT COUNT(*) FROM claims WHERE status IN ('submitted','under_review','info_requested')")->fetchColumn();
$stats['high_risk']      = $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='high'")->fetchColumn();
$stats['total_users']    = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$stats['total_hospitals']= $pdo->query("SELECT COUNT(*) FROM hospitals")->fetchColumn();
$stats['total_policyholders']=$pdo->query("SELECT COUNT(*) FROM policyholders")->fetchColumn();

// Chart data – claims by status
$chartLabels = ['Approved','Rejected','Under Review','Submitted','Info Requested'];
$chartData   = [
    $pdo->query("SELECT COUNT(*) FROM claims WHERE status='approved'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM claims WHERE status='rejected'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM claims WHERE status='under_review'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM claims WHERE status='submitted'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM claims WHERE status='info_requested'")->fetchColumn(),
];

// Risk breakdown
$riskData = [
    $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='low'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='medium'")->fetchColumn(),
    $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='high'")->fetchColumn(),
];

// Recent claims
$recentClaims = $pdo->query("
    SELECT c.claim_id, c.patient_name, c.claim_amount, c.status, c.submission_date,
           fs.score, fs.risk_level,
           u.full_name AS ph_name
    FROM claims c
    LEFT JOIN fraud_scores fs ON fs.claim_id = c.id
    LEFT JOIN policyholders p ON p.id = c.policyholder_id
    LEFT JOIN users u ON u.id = p.user_id
    ORDER BY c.created_at DESC LIMIT 8
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

function statusBadge(string $status): string {
    $map = [
        'submitted'     => 'badge-status-submitted',
        'under_review'  => 'badge-status-under_review',
        'approved'      => 'badge-status-approved',
        'rejected'      => 'badge-status-rejected',
        'info_requested'=> 'badge-status-info_requested',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
}
?>

<main class="shi-main">
  <!-- Page Header -->
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div>
      <h1><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb"><li class="breadcrumb-item active">Dashboard</li></ol>
      </nav>
    </div>
    <div class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></div>
  </div>

  <!-- Stat Cards Row 1 -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="shi-stat-card">
        <div class="shi-stat-icon blue"><i class="bi bi-file-earmark-medical"></i></div>
        <div><div class="shi-stat-value"><?= $stats['total_claims'] ?></div><div class="shi-stat-label">Total Claims</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card success">
        <div class="shi-stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div><div class="shi-stat-value"><?= $stats['approved'] ?></div><div class="shi-stat-label">Approved Claims</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card danger">
        <div class="shi-stat-icon red"><i class="bi bi-x-circle-fill"></i></div>
        <div><div class="shi-stat-value"><?= $stats['rejected'] ?></div><div class="shi-stat-label">Rejected Claims</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card warning">
        <div class="shi-stat-icon orange"><i class="bi bi-hourglass-split"></i></div>
        <div><div class="shi-stat-value"><?= $stats['pending'] ?></div><div class="shi-stat-label">Pending Claims</div></div>
      </div>
    </div>
  </div>

  <!-- Stat Cards Row 2 -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="shi-stat-card danger">
        <div class="shi-stat-icon red"><i class="bi bi-shield-exclamation"></i></div>
        <div><div class="shi-stat-value"><?= $stats['high_risk'] ?></div><div class="shi-stat-label">High Risk Claims</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card teal">
        <div class="shi-stat-icon teal"><i class="bi bi-people-fill"></i></div>
        <div><div class="shi-stat-value"><?= $stats['total_users'] ?></div><div class="shi-stat-label">Active Users</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card">
        <div class="shi-stat-icon blue"><i class="bi bi-hospital-fill"></i></div>
        <div><div class="shi-stat-value"><?= $stats['total_hospitals'] ?></div><div class="shi-stat-label">Hospitals</div></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="shi-stat-card success">
        <div class="shi-stat-icon green"><i class="bi bi-person-vcard"></i></div>
        <div><div class="shi-stat-value"><?= $stats['total_policyholders'] ?></div><div class="shi-stat-label">Policyholders</div></div>
      </div>
    </div>
  </div>

  <!-- Charts Row -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-pie-chart me-2"></i>Claims by Status</h5></div>
        <div class="shi-card-body">
          <div class="shi-chart-wrapper"><canvas id="claimStatusChart"></canvas></div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-bar-chart me-2"></i>Fraud Risk Distribution</h5></div>
        <div class="shi-card-body">
          <div class="shi-chart-wrapper"><canvas id="riskChart"></canvas></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Claims Table -->
  <div class="shi-card">
    <div class="shi-card-header">
      <h5><i class="bi bi-clock-history me-2"></i>Recent Claims</h5>
      <a href="claims.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="shi-card-body p-0">
      <div class="table-responsive">
        <table class="table shi-table mb-0">
          <thead>
            <tr>
              <th>Claim ID</th><th>Patient</th><th>Amount</th>
              <th>Status</th><th>Risk</th><th>Score</th><th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentClaims as $c): ?>
            <tr>
              <td><a href="claim_detail.php?id=<?= $c['id'] ?>" class="fw-semibold text-primary"><?= htmlspecialchars($c['claim_id']) ?></a></td>
              <td><?= htmlspecialchars($c['patient_name']) ?></td>
              <td>PKR <?= number_format($c['claim_amount']) ?></td>
              <td><?= statusBadge($c['status']) ?></td>
              <td>
                <?php if ($c['risk_level']): ?>
                  <span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?> Risk</span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td>
                <?php if ($c['score'] !== null): ?>
                <div class="fraud-score-bar" style="width:100px">
                  <div class="fraud-score-fill" data-score="<?= $c['score'] ?>"></div>
                </div>
                <small class="text-muted"><?= $c['score'] ?>/100</small>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td><small><?= $c['submission_date'] ?></small></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<script>
// Claims Status Doughnut
new Chart(document.getElementById('claimStatusChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{ data: <?= json_encode($chartData) ?>,
      backgroundColor: ['#198754','#dc3545','#0a6ebd','#fd7e14','#0dcaf0'],
      borderWidth: 0
    }]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// Risk Bar Chart
new Chart(document.getElementById('riskChart'), {
  type: 'bar',
  data: {
    labels: ['Low Risk','Medium Risk','High Risk'],
    datasets: [{ label: 'Claims', data: <?= json_encode($riskData) ?>,
      backgroundColor: ['#198754','#fd7e14','#dc3545'], borderRadius: 6, borderWidth: 0
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, grid: { color: '#edf0f5' } }, x: { grid: { display: false } } }
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
