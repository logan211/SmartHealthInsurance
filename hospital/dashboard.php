<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('hospital');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

$hStmt = $pdo->prepare("SELECT * FROM hospitals WHERE user_id=? LIMIT 1");
$hStmt->execute([currentUserId()]); $hospital = $hStmt->fetch();

$hid = $hospital['id'] ?? 0;
$total     = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE hospital_id=?"); $total->execute([$hid]); $total=$total->fetchColumn();
$approved  = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE hospital_id=? AND status='approved'"); $approved->execute([$hid]); $approved=$approved->fetchColumn();
$rejected  = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE hospital_id=? AND status='rejected'"); $rejected->execute([$hid]); $rejected=$rejected->fetchColumn();
$pending   = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE hospital_id=? AND status IN ('submitted','under_review','info_requested')"); $pending->execute([$hid]); $pending=$pending->fetchColumn();

$recent = $pdo->prepare("SELECT c.*, fs.score, fs.risk_level FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id WHERE c.hospital_id=? ORDER BY c.created_at DESC LIMIT 6");
$recent->execute([$hid]); $recent=$recent->fetchAll();

$pageTitle='Hospital Dashboard';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
function sb($s){$m=['submitted'=>'badge-status-submitted','under_review'=>'badge-status-under_review','approved'=>'badge-status-approved','rejected'=>'badge-status-rejected','info_requested'=>'badge-status-info_requested'];return '<span class="badge '.($m[$s]??'bg-secondary').'">'.ucfirst(str_replace('_',' ',$s)).'</span>';}
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-speedometer2 me-2"></i>Hospital Dashboard</h1>
    <p class="text-muted mb-0"><?= htmlspecialchars($hospital['hospital_name'] ?? 'Unknown Hospital') ?></p></div>
    <a href="submit_claim.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Claim</a>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="shi-stat-card"><div class="shi-stat-icon blue"><i class="bi bi-file-earmark-medical"></i></div><div><div class="shi-stat-value"><?= $total ?></div><div class="shi-stat-label">Total Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card success"><div class="shi-stat-icon green"><i class="bi bi-check-circle-fill"></i></div><div><div class="shi-stat-value"><?= $approved ?></div><div class="shi-stat-label">Approved</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card danger"><div class="shi-stat-icon red"><i class="bi bi-x-circle-fill"></i></div><div><div class="shi-stat-value"><?= $rejected ?></div><div class="shi-stat-label">Rejected</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card warning"><div class="shi-stat-icon orange"><i class="bi bi-hourglass-split"></i></div><div><div class="shi-stat-value"><?= $pending ?></div><div class="shi-stat-label">Pending</div></div></div></div>
  </div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>Recent Claims</h5><a href="claims.php" class="btn btn-sm btn-outline-primary">View All</a></div>
    <div class="table-responsive">
      <table class="table shi-table mb-0">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Amount</th><th>Status</th><th>Risk</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($recent as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?= sb($c['status']) ?></td>
            <td><?php if($c['risk_level']): ?><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><small><?= $c['submission_date'] ?></small></td>
            <td><a href="view_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">View</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$recent): ?><tr><td colspan="7" class="text-center text-muted py-4">No claims yet. <a href="submit_claim.php">Submit your first claim</a></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
