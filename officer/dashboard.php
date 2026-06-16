<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('officer');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

$total    = $pdo->query("SELECT COUNT(*) FROM claims")->fetchColumn();
$pending  = $pdo->query("SELECT COUNT(*) FROM claims WHERE status IN ('submitted','under_review','info_requested')")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='approved'")->fetchColumn();
$rejected = $pdo->query("SELECT COUNT(*) FROM claims WHERE status='rejected'")->fetchColumn();
$highRisk = $pdo->query("SELECT COUNT(*) FROM fraud_scores WHERE risk_level='high'")->fetchColumn();

$pendingClaims = $pdo->query("
    SELECT c.*, fs.score, fs.risk_level, h.hospital_name
    FROM claims c
    LEFT JOIN fraud_scores fs ON fs.claim_id=c.id
    LEFT JOIN hospitals h ON h.id=c.hospital_id
    WHERE c.status IN ('submitted','under_review','info_requested')
    ORDER BY CASE WHEN fs.risk_level='high' THEN 1 WHEN fs.risk_level='medium' THEN 2 ELSE 3 END, c.created_at ASC
    LIMIT 8
")->fetchAll();

$pageTitle='Officer Dashboard';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
function sb($s){$m=['submitted'=>'badge-status-submitted','under_review'=>'badge-status-under_review','approved'=>'badge-status-approved','rejected'=>'badge-status-rejected','info_requested'=>'badge-status-info_requested'];return '<span class="badge '.($m[$s]??'bg-secondary').'">'.ucfirst(str_replace('_',' ',$s)).'</span>';}
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-speedometer2 me-2"></i>Officer Dashboard</h1>
    <p class="text-muted mb-0">Welcome, <?= htmlspecialchars(currentUser()['full_name']) ?></p></div>
    <div class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-md-4 col-lg"><div class="shi-stat-card"><div class="shi-stat-icon blue"><i class="bi bi-file-earmark-medical"></i></div><div><div class="shi-stat-value"><?= $total ?></div><div class="shi-stat-label">Total Claims</div></div></div></div>
    <div class="col-md-4 col-lg"><div class="shi-stat-card warning"><div class="shi-stat-icon orange"><i class="bi bi-hourglass-split"></i></div><div><div class="shi-stat-value"><?= $pending ?></div><div class="shi-stat-label">Pending Review</div></div></div></div>
    <div class="col-md-4 col-lg"><div class="shi-stat-card success"><div class="shi-stat-icon green"><i class="bi bi-check-circle-fill"></i></div><div><div class="shi-stat-value"><?= $approved ?></div><div class="shi-stat-label">Approved</div></div></div></div>
    <div class="col-md-4 col-lg"><div class="shi-stat-card danger"><div class="shi-stat-icon red"><i class="bi bi-x-circle-fill"></i></div><div><div class="shi-stat-value"><?= $rejected ?></div><div class="shi-stat-label">Rejected</div></div></div></div>
    <div class="col-md-4 col-lg"><div class="shi-stat-card danger"><div class="shi-stat-icon red"><i class="bi bi-shield-exclamation"></i></div><div><div class="shi-stat-value"><?= $highRisk ?></div><div class="shi-stat-label">High Risk</div></div></div></div>
  </div>
  <div class="shi-card">
    <div class="shi-card-header"><h5><i class="bi bi-inbox-fill me-2"></i>Claims Pending Review <span class="badge bg-warning text-dark ms-1"><?= $pending ?></span></h5><a href="claims.php" class="btn btn-sm btn-outline-primary">All Claims</a></div>
    <div class="table-responsive">
      <table class="table shi-table mb-0">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Status</th><th>Risk</th><th>Score</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($pendingClaims as $c): ?>
          <tr <?= $c['risk_level']==='high'?'class="table-danger"':'' ?>>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?= sb($c['status']) ?></td>
            <td><?php if($c['risk_level']): ?><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><?= $c['score'] ?? '—' ?></td>
            <td><a href="review_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary py-0">Review</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$pendingClaims): ?><tr><td colspan="8" class="text-center text-muted py-4">No pending claims!</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
