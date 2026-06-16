<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('policyholder');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$phStmt=$pdo->prepare("SELECT * FROM policyholders WHERE user_id=? LIMIT 1"); $phStmt->execute([currentUserId()]); $ph=$phStmt->fetch();
$phId=$ph['id']??0;

$total    =$pdo->prepare("SELECT COUNT(*) FROM claims WHERE policyholder_id=?"); $total->execute([$phId]); $total=$total->fetchColumn();
$approved =$pdo->prepare("SELECT COUNT(*) FROM claims WHERE policyholder_id=? AND status='approved'"); $approved->execute([$phId]); $approved=$approved->fetchColumn();
$rejected =$pdo->prepare("SELECT COUNT(*) FROM claims WHERE policyholder_id=? AND status='rejected'"); $rejected->execute([$phId]); $rejected=$rejected->fetchColumn();
$pending  =$pdo->prepare("SELECT COUNT(*) FROM claims WHERE policyholder_id=? AND status IN ('submitted','under_review','info_requested')"); $pending->execute([$phId]); $pending=$pending->fetchColumn();

$recent=$pdo->prepare("SELECT c.*,fs.score,fs.risk_level,h.hospital_name FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN hospitals h ON h.id=c.hospital_id WHERE c.policyholder_id=? ORDER BY c.created_at DESC LIMIT 5"); $recent->execute([$phId]); $recent=$recent->fetchAll();

$pageTitle='My Dashboard';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
function sb($s){$m=['submitted'=>'badge-status-submitted','under_review'=>'badge-status-under_review','approved'=>'badge-status-approved','rejected'=>'badge-status-rejected','info_requested'=>'badge-status-info_requested'];return '<span class="badge '.($m[$s]??'bg-secondary').'">'.ucfirst(str_replace('_',' ',$s)).'</span>';}
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-speedometer2 me-2"></i>My Dashboard</h1>
    <p class="text-muted mb-0">Welcome, <?= htmlspecialchars(currentUser()['full_name']) ?></p></div>
  </div>

  <?php if($ph): ?>
  <!-- Policy Card -->
  <div class="shi-card mb-4" style="background:linear-gradient(135deg,var(--shi-primary-d),var(--shi-teal));color:#fff">
    <div class="shi-card-body">
      <div class="row align-items-center">
        <div class="col-md-7">
          <p class="mb-1 opacity-75 small text-uppercase fw-bold">Health Insurance Policy</p>
          <h3 class="fw-bold mb-1"><?= htmlspecialchars(currentUser()['full_name']) ?></h3>
          <p class="mb-1"><i class="bi bi-credit-card me-2"></i><?= htmlspecialchars($ph['policy_number']) ?></p>
          <p class="mb-0"><i class="bi bi-calendar3 me-2"></i><?= $ph['policy_start'] ?> – <?= $ph['policy_end'] ?></p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0">
          <span class="badge <?= $ph['status']==='active'?'bg-success':'bg-danger' ?> mb-2"><?= ucfirst($ph['status']) ?></span>
          <p class="h4 mb-1">PKR <?= number_format($ph['coverage_limit']) ?></p>
          <p class="mb-0 opacity-75 small">Coverage Limit</p>
          <p class="mb-0 mt-1"><span class="badge bg-light text-dark"><?= ucfirst($ph['policy_type']) ?> Plan</span></p>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="shi-stat-card"><div class="shi-stat-icon blue"><i class="bi bi-file-earmark-medical"></i></div><div><div class="shi-stat-value"><?= $total ?></div><div class="shi-stat-label">Total Claims</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card success"><div class="shi-stat-icon green"><i class="bi bi-check-circle-fill"></i></div><div><div class="shi-stat-value"><?= $approved ?></div><div class="shi-stat-label">Approved</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card danger"><div class="shi-stat-icon red"><i class="bi bi-x-circle-fill"></i></div><div><div class="shi-stat-value"><?= $rejected ?></div><div class="shi-stat-label">Rejected</div></div></div></div>
    <div class="col-md-3"><div class="shi-stat-card warning"><div class="shi-stat-icon orange"><i class="bi bi-hourglass-split"></i></div><div><div class="shi-stat-value"><?= $pending ?></div><div class="shi-stat-label">Pending</div></div></div></div>
  </div>

  <div class="shi-card">
    <div class="shi-card-header"><h5><i class="bi bi-clock-history me-2"></i>Recent Claims</h5><a href="claims.php" class="btn btn-sm btn-outline-primary">View All</a></div>
    <div class="table-responsive">
      <table class="table shi-table mb-0">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($recent as $c): ?>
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
          <?php if(!$recent): ?><tr><td colspan="7" class="text-center text-muted py-4">No claims submitted yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
