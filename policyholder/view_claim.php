<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('policyholder');
require_once __DIR__ . '/../includes/db.php';
$pdo=db();
$phStmt=$pdo->prepare("SELECT id FROM policyholders WHERE user_id=? LIMIT 1"); $phStmt->execute([currentUserId()]); $ph=$phStmt->fetch();
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT c.*,h.hospital_name FROM claims c LEFT JOIN hospitals h ON h.id=c.hospital_id WHERE c.id=? AND c.policyholder_id=?");
$stmt->execute([$id,$ph['id']??0]); $c=$stmt->fetch();
if(!$c){header('Location: claims.php');exit;}
$appr=$pdo->prepare("SELECT a.*,u.full_name FROM approvals a JOIN users u ON u.id=a.officer_id WHERE a.claim_id=? ORDER BY a.decided_at DESC"); $appr->execute([$id]); $appr=$appr->fetchAll();
$docs=$pdo->prepare("SELECT * FROM claim_documents WHERE claim_id=?"); $docs->execute([$id]); $docs=$docs->fetchAll();
$pageTitle='Claim '.$c['claim_id'];
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><?= htmlspecialchars($c['claim_id']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="claims.php">Claims</a></li><li class="breadcrumb-item active"><?= htmlspecialchars($c['claim_id']) ?></li></ol></nav>
  </div>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Claim Details</h5></div>
        <div class="shi-card-body row g-3">
          <div class="col-6"><label class="text-muted small">Patient Name</label><p class="fw-semibold"><?= htmlspecialchars($c['patient_name']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Policy Number</label><p><code><?= htmlspecialchars($c['policy_number']) ?></code></p></div>
          <div class="col-6"><label class="text-muted small">Hospital</label><p><?= htmlspecialchars($c['hospital_name']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Claim Amount</label><p class="fw-bold text-primary">PKR <?= number_format($c['claim_amount'],2) ?></p></div>
          <div class="col-6"><label class="text-muted small">Admission</label><p><?= $c['admission_date']??'—' ?></p></div>
          <div class="col-6"><label class="text-muted small">Discharge</label><p><?= $c['discharge_date']??'—' ?></p></div>
          <div class="col-12"><label class="text-muted small">Treatment Details</label><p><?= nl2br(htmlspecialchars($c['treatment_details'])) ?></p></div>
        </div>
      </div>
      <?php if($appr): ?>
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-clipboard-check me-2"></i>Decision</h5></div>
        <div class="shi-card-body">
          <?php foreach($appr as $a): ?>
          <div class="d-flex gap-3 align-items-start mb-3">
            <div class="shi-stat-icon <?= $a['decision']==='approved'?'green':($a['decision']==='rejected'?'red':'blue') ?>" style="width:40px;height:40px;font-size:.9rem"><i class="bi <?= $a['decision']==='approved'?'bi-check':'bi-x' ?>-circle-fill"></i></div>
            <div><span class="badge <?= $a['decision']==='approved'?'bg-success':($a['decision']==='rejected'?'bg-danger':'bg-info text-dark') ?> mb-1"><?= ucfirst($a['decision']) ?></span>
            <?php if($a['approved_amount']): ?><p class="mb-1 fw-semibold text-success">PKR <?= number_format($a['approved_amount'],2) ?> approved</p><?php endif; ?>
            <p class="mb-0 text-muted small"><?= htmlspecialchars($a['remarks']??'') ?></p>
            <small class="text-muted"><?= $a['decided_at'] ?> by <?= htmlspecialchars($a['full_name']) ?></small></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-paperclip me-2"></i>Documents (<?= count($docs) ?>)</h5></div>
        <div class="shi-card-body">
          <?php if($docs): ?>
          <div class="list-group list-group-flush">
            <?php foreach($docs as $d): ?><div class="list-group-item d-flex justify-content-between py-2"><span><i class="bi bi-file-earmark-pdf text-danger me-2"></i><?= htmlspecialchars($d['document_name']) ?></span><a href="<?= APP_URL ?>/uploads/<?= htmlspecialchars($d['file_path']) ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank">View</a></div><?php endforeach; ?>
          </div>
          <?php else: ?><p class="text-muted mb-0">No documents.</p><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="shi-card">
        <div class="shi-card-header"><h5>Status</h5></div>
        <div class="shi-card-body text-center">
          <?php $sc=['submitted'=>'primary','under_review'=>'warning','approved'=>'success','rejected'=>'danger','info_requested'=>'info']; $si=['submitted'=>'bi-send','under_review'=>'bi-hourglass-split','approved'=>'bi-check-circle-fill','rejected'=>'bi-x-circle-fill','info_requested'=>'bi-question-circle-fill']; $color=$sc[$c['status']]??'secondary'; $icon=$si[$c['status']]??'bi-circle'; ?>
          <div style="font-size:3rem;color:var(--bs-<?= $color ?>)"><i class="bi <?= $icon ?>"></i></div>
          <span class="badge bg-<?= $color ?> fs-6 mt-2"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span>
          <p class="text-muted small mt-3">Submitted: <?= $c['submission_date'] ?></p>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
