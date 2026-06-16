<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('policyholder');
require_once __DIR__ . '/../includes/db.php';
$pdo=db();
$phStmt=$pdo->prepare("SELECT id FROM policyholders WHERE user_id=? LIMIT 1"); $phStmt->execute([currentUserId()]); $ph=$phStmt->fetch();
$claims=$pdo->prepare("SELECT c.*,h.hospital_name FROM claims c LEFT JOIN hospitals h ON h.id=c.hospital_id WHERE c.policyholder_id=? ORDER BY c.created_at DESC"); $claims->execute([$ph['id']??0]); $claims=$claims->fetchAll();
$pageTitle='My Claims';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
function sb($s){$m=['submitted'=>'badge-status-submitted','under_review'=>'badge-status-under_review','approved'=>'badge-status-approved','rejected'=>'badge-status-rejected','info_requested'=>'badge-status-info_requested'];return '<span class="badge '.($m[$s]??'bg-secondary').'">'.ucfirst(str_replace('_',' ',$s)).'</span>';}
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-card-list me-2"></i>My Claims</h1></div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>Claims (<?= count($claims) ?>)</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($claims as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?= sb($c['status']) ?></td>
            <td><small><?= $c['submission_date'] ?></small></td>
            <td><a href="view_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
