<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('officer');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$claims=$pdo->query("SELECT c.*,fs.score,fs.risk_level,h.hospital_name,a.approved_amount,a.decided_at FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN hospitals h ON h.id=c.hospital_id LEFT JOIN approvals a ON a.claim_id=c.id AND a.decision='approved' WHERE c.status='approved' ORDER BY a.decided_at DESC")->fetchAll();
$pageTitle='Approved Claims';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-check-circle-fill text-success me-2"></i>Approved Claims</h1></div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>Approved Claims (<?= count($claims) ?>)</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Claim Amt</th><th>Approved Amt</th><th>Risk</th><th>Decided</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($claims as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td class="text-success fw-semibold">PKR <?= number_format($c['approved_amount']??0) ?></td>
            <td><?php if($c['risk_level']): ?><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span><?php else: ?>—<?php endif; ?></td>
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
