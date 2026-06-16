<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

$totalClaims  = $pdo->query("SELECT COUNT(*) FROM claims")->fetchColumn();
$totalAmount  = $pdo->query("SELECT SUM(claim_amount) FROM claims")->fetchColumn();
$approvedAmt  = $pdo->query("SELECT SUM(a.approved_amount) FROM approvals a WHERE a.decision='approved'")->fetchColumn();
$rejectedCnt  = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='rejected'")->fetchColumn();
$avgClaimAmt  = round($pdo->query("SELECT AVG(claim_amount) FROM claims")->fetchColumn(), 2);

$monthlyData  = $pdo->query("SELECT DATE_FORMAT(submission_date,'%b %Y') AS month, COUNT(*) AS cnt, SUM(claim_amount) AS total FROM claims GROUP BY DATE_FORMAT(submission_date,'%Y-%m') ORDER BY MIN(submission_date)")->fetchAll();

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-bar-chart-fill me-2"></i>Reports</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Reports</li></ol></nav>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="shi-stat-card"><div class="shi-stat-icon blue"><i class="bi bi-file-earmark-medical"></i></div><div><div class="shi-stat-value"><?= $totalClaims ?></div><div class="shi-stat-label">Total Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card teal"><div class="shi-stat-icon teal"><i class="bi bi-currency-exchange"></i></div><div><div class="shi-stat-value">PKR <?= number_format($totalAmount/1000,1) ?>K</div><div class="shi-stat-label">Total Claim Value</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card success"><div class="shi-stat-icon green"><i class="bi bi-check-circle"></i></div><div><div class="shi-stat-value">PKR <?= number_format($approvedAmt/1000,1) ?>K</div><div class="shi-stat-label">Approved Amount</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card warning"><div class="shi-stat-icon orange"><i class="bi bi-graph-up"></i></div><div><div class="shi-stat-value">PKR <?= number_format($avgClaimAmt) ?></div><div class="shi-stat-label">Avg Claim Amount</div></div></div></div>
  </div>
  <div class="shi-card mb-4">
    <div class="shi-card-header"><h5>Monthly Claims Overview</h5></div>
    <div class="shi-card-body"><div class="shi-chart-wrapper"><canvas id="monthlyChart"></canvas></div></div>
  </div>
</main>
<script>
const labels = <?= json_encode(array_column($monthlyData,'month')) ?>;
const counts = <?= json_encode(array_map('intval',array_column($monthlyData,'cnt'))) ?>;
const totals = <?= json_encode(array_map('floatval',array_column($monthlyData,'total'))) ?>;
new Chart(document.getElementById('monthlyChart'),{
  type:'bar',
  data:{labels,datasets:[
    {label:'No. of Claims',data:counts,backgroundColor:'#0a6ebd',borderRadius:6,yAxisID:'y'},
    {label:'Total Amount (PKR)',data:totals,type:'line',borderColor:'#00a99d',backgroundColor:'rgba(0,169,157,.1)',fill:true,tension:.4,yAxisID:'y1'}
  ]},
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true,grid:{color:'#edf0f5'},title:{display:true,text:'Claims'}},y1:{position:'right',beginAtZero:true,grid:{drawOnChartArea:false},title:{display:true,text:'Amount (PKR)'}}}}
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
