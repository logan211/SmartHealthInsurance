<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('officer');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$claims=$pdo->query("SELECT c.*,fs.score,fs.risk_level,h.hospital_name,a.remarks,a.decided_at FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN hospitals h ON h.id=c.hospital_id LEFT JOIN approvals a ON a.claim_id=c.id AND a.decision='rejected' WHERE c.status='rejected' ORDER BY a.decided_at DESC")->fetchAll();
$pageTitle='Rejected Claims';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-x-circle-fill text-danger me-2"></i>Rejected Claims</h1></div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>Rejected Claims (<?= count($claims) ?>)</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Risk</th><th>Reason</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($claims as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?php if($c['risk_level']): ?><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><small><?= htmlspecialchars(substr($c['remarks']??'—',0,50)) ?></small></td>
            <td><small><?= $c['decided_at']??'—' ?></small></td>
            <td><a href="review_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary py-0">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
