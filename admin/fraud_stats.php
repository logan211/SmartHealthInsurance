<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

$lowCount  = $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='low'")->fetchColumn();
$medCount  = $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='medium'")->fetchColumn();
$highCount = $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='high'")->fetchColumn();
$avgScore  = round($pdo->query("SELECT AVG(score) FROM fraud_scores")->fetchColumn(), 1);

$highRiskClaims = $pdo->query("
    SELECT c.id, c.claim_id, c.patient_name, c.claim_amount, c.status, c.submission_date,
           fs.score, fs.risk_level, fs.notes AS fraud_notes,
           h.hospital_name
    FROM claims c
    JOIN fraud_scores fs ON fs.claim_id=c.id
    LEFT JOIN hospitals h ON h.id=c.hospital_id
    WHERE fs.risk_level='high'
    ORDER BY fs.score DESC
")->fetchAll();

$pageTitle = 'Fraud Statistics';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-shield-exclamation me-2"></i>Fraud Statistics</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Fraud Statistics</li></ol></nav>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="shi-stat-card success"><div class="shi-stat-icon green"><i class="bi bi-shield-check"></i></div><div><div class="shi-stat-value"><?= $lowCount ?></div><div class="shi-stat-label">Low Risk Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card warning"><div class="shi-stat-icon orange"><i class="bi bi-shield-half"></i></div><div><div class="shi-stat-value"><?= $medCount ?></div><div class="shi-stat-label">Medium Risk Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card danger"><div class="shi-stat-icon red"><i class="bi bi-shield-exclamation"></i></div><div><div class="shi-stat-value"><?= $highCount ?></div><div class="shi-stat-label">High Risk Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card teal"><div class="shi-stat-icon teal"><i class="bi bi-graph-up"></i></div><div><div class="shi-stat-value"><?= $avgScore ?></div><div class="shi-stat-label">Average Fraud Score</div></div></div></div>
  </div>
  <div class="row g-4 mb-4">
    <div class="col-md-5">
      <div class="shi-card h-100">
        <div class="shi-card-header"><h5>Risk Distribution</h5></div>
        <div class="shi-card-body"><div class="shi-chart-wrapper"><canvas id="riskPie"></canvas></div></div>
      </div>
    </div>
    <div class="col-md-7">
      <div class="shi-card h-100">
        <div class="shi-card-header"><h5><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>High Risk Claims</h5></div>
        <div class="table-responsive">
          <table class="table shi-table mb-0">
            <thead><tr><th>Claim ID</th><th>Patient</th><th>Amount</th><th>Score</th><th>Flags</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach($highRiskClaims as $c): ?>
              <tr>
                <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
                <td><?= htmlspecialchars($c['patient_name']) ?></td>
                <td>PKR <?= number_format($c['claim_amount']) ?></td>
                <td><span class="badge bg-danger"><?= $c['score'] ?>/100</span></td>
                <td><small class="text-muted"><?= htmlspecialchars(substr($c['fraud_notes'] ?? '', 0, 60)) ?>…</small></td>
                <td><a href="claim_detail.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger py-0">Review</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
new Chart(document.getElementById('riskPie'),{type:'doughnut',data:{labels:['Low Risk','Medium Risk','High Risk'],datasets:[{data:[<?= $lowCount ?>,<?= $medCount ?>,<?= $highCount ?>],backgroundColor:['#198754','#fd7e14','#dc3545'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
