<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('hospital');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$hStmt = $pdo->prepare("SELECT id FROM hospitals WHERE user_id=? LIMIT 1");
$hStmt->execute([currentUserId()]); $hospital = $hStmt->fetch();
$hid = $hospital['id'] ?? 0;

$claims = $pdo->prepare("SELECT c.*, fs.score, fs.risk_level FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id WHERE c.hospital_id=? ORDER BY c.created_at DESC");
$claims->execute([$hid]); $claims=$claims->fetchAll();

$pageTitle='My Claims';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
function sb($s){$m=['submitted'=>'badge-status-submitted','under_review'=>'badge-status-under_review','approved'=>'badge-status-approved','rejected'=>'badge-status-rejected','info_requested'=>'badge-status-info_requested'];return '<span class="badge '.($m[$s]??'bg-secondary').'">'.ucfirst(str_replace('_',' ',$s)).'</span>';}
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-list-ul me-2"></i>My Claims</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Claims</li></ol></nav></div>
    <a href="submit_claim.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>New Claim</a>
  </div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>Submitted Claims (<?= count($claims) ?>)</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Policy No.</th><th>Amount</th><th>Status</th><th>Risk</th><th>Score</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($claims as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['policy_number']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?= sb($c['status']) ?></td>
            <td><?php if($c['risk_level']): ?><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span><?php else: ?>—<?php endif; ?></td>
            <td><?= $c['score'] ?? '—' ?></td>
            <td><small><?= $c['submission_date'] ?></small></td>
            <td><a href="view_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">View</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$claims): ?><tr><td colspan="9" class="text-center text-muted py-4">No claims found. <a href="submit_claim.php">Submit first claim</a></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
