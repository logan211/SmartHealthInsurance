<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('hospital');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$hStmt=$pdo->prepare("SELECT id FROM hospitals WHERE user_id=? LIMIT 1"); $hStmt->execute([currentUserId()]); $hospital=$hStmt->fetch();
$id = (int)($_GET['id'] ?? 0);
$stmt=$pdo->prepare("SELECT c.*,fs.score,fs.risk_level,fs.notes AS fraud_notes,fs.score_amount_flag,fs.score_frequency_flag,fs.score_missing_docs_flag,fs.score_duplicate_flag FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id WHERE c.id=? AND c.hospital_id=?");
$stmt->execute([$id,$hospital['id']??0]); $c=$stmt->fetch();
if(!$c){header('Location: claims.php');exit;}
$docs=$pdo->prepare("SELECT * FROM claim_documents WHERE claim_id=?"); $docs->execute([$id]); $docs=$docs->fetchAll();
$appr=$pdo->prepare("SELECT a.*,u.full_name FROM approvals a JOIN users u ON u.id=a.officer_id WHERE a.claim_id=? ORDER BY a.decided_at DESC"); $appr->execute([$id]); $appr=$appr->fetchAll();
$pageTitle='Claim '.$c['claim_id'];
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between">
    <div><h1><?= htmlspecialchars($c['claim_id']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="claims.php">Claims</a></li><li class="breadcrumb-item active"><?= htmlspecialchars($c['claim_id']) ?></li></ol></nav></div>
  </div>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Claim Details</h5></div>
        <div class="shi-card-body row g-3">
          <div class="col-6"><label class="text-muted small">Patient Name</label><p class="fw-semibold"><?= htmlspecialchars($c['patient_name']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Policy Number</label><p class="fw-semibold"><?= htmlspecialchars($c['policy_number']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Claim Amount</label><p class="fw-semibold text-primary">PKR <?= number_format($c['claim_amount'],2) ?></p></div>
          <div class="col-6"><label class="text-muted small">Diagnosis Code</label><p><?= htmlspecialchars($c['diagnosis_code']??'—') ?></p></div>
          <div class="col-6"><label class="text-muted small">Admission</label><p><?= $c['admission_date']??'—' ?></p></div>
          <div class="col-6"><label class="text-muted small">Discharge</label><p><?= $c['discharge_date']??'—' ?></p></div>
          <div class="col-12"><label class="text-muted small">Treatment Details</label><p><?= nl2br(htmlspecialchars($c['treatment_details'])) ?></p></div>
        </div>
      </div>
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-paperclip me-2"></i>Documents (<?= count($docs) ?>)</h5>
          <a href="upload_docs.php?claim_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">Add Docs</a>
        </div>
        <div class="shi-card-body">
          <?php if($docs): ?>
          <div class="list-group list-group-flush">
            <?php foreach($docs as $d): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
              <div><i class="bi bi-file-earmark-pdf text-danger me-2"></i><?= htmlspecialchars($d['document_name']) ?><small class="text-muted ms-2">(<?= ucfirst($d['document_type']) ?>)</small></div>
              <a href="<?= APP_URL ?>/uploads/<?= htmlspecialchars($d['file_path']) ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank">View</a>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?><p class="text-muted mb-0"><i class="bi bi-exclamation-triangle text-warning me-2"></i>No documents. Upload to reduce fraud score.</p><?php endif; ?>
        </div>
      </div>
      <?php if($appr): ?>
      <div class="shi-card">
        <div class="shi-card-header"><h5>Officer Decisions</h5></div>
        <div class="table-responsive">
          <table class="table shi-table mb-0">
            <thead><tr><th>Officer</th><th>Decision</th><th>Amount</th><th>Remarks</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach($appr as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['full_name']) ?></td>
                <td><span class="badge <?= $a['decision']==='approved'?'bg-success':($a['decision']==='rejected'?'bg-danger':'bg-info text-dark') ?>"><?= ucfirst($a['decision']) ?></span></td>
                <td><?= $a['approved_amount']?'PKR '.number_format($a['approved_amount'],2):'—' ?></td>
                <td><?= htmlspecialchars($a['remarks']??'—') ?></td>
                <td><small><?= $a['decided_at'] ?></small></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="col-lg-4">
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Status</h5></div>
        <div class="shi-card-body text-center">
          <?php $sc=['submitted'=>'primary','under_review'=>'warning','approved'=>'success','rejected'=>'danger','info_requested'=>'info']; $si=['submitted'=>'bi-send','under_review'=>'bi-hourglass-split','approved'=>'bi-check-circle-fill','rejected'=>'bi-x-circle-fill','info_requested'=>'bi-question-circle-fill']; $color=$sc[$c['status']]??'secondary'; $icon=$si[$c['status']]??'bi-circle'; ?>
          <div style="font-size:3rem;color:var(--bs-<?= $color ?>)"><i class="bi <?= $icon ?>"></i></div>
          <span class="badge bg-<?= $color ?> fs-6"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span>
        </div>
      </div>
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-shield-exclamation me-2"></i>Fraud Score</h5></div>
        <div class="shi-card-body">
          <?php if($c['score']!==null): ?>
          <div class="text-center mb-2"><div class="display-4 fw-bold text-<?= $c['risk_level']==='high'?'danger':($c['risk_level']==='medium'?'warning':'success') ?>"><?= $c['score'] ?></div><small class="text-muted">/100</small></div>
          <div class="fraud-score-bar mb-3"><div class="fraud-score-fill" data-score="<?= $c['score'] ?>"></div></div>
          <div class="text-center"><span class="badge badge-risk-<?= $c['risk_level'] ?> fs-6"><?= ucfirst($c['risk_level']) ?> Risk</span></div>
          <?php else: ?><p class="text-muted small">No fraud analysis yet.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
