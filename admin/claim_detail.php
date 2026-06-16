<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT c.*, fs.score, fs.risk_level, fs.notes AS fraud_notes, fs.score_amount_flag, fs.score_frequency_flag, fs.score_missing_docs_flag, fs.score_duplicate_flag, u.full_name AS ph_name, h.hospital_name FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN policyholders p ON p.id=c.policyholder_id LEFT JOIN users u ON u.id=p.user_id LEFT JOIN hospitals h ON h.id=c.hospital_id WHERE c.id=?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if(!$c){ header('Location: claims.php'); exit; }
$docs = $pdo->prepare("SELECT * FROM claim_documents WHERE claim_id=?"); $docs->execute([$id]); $docs=$docs->fetchAll();
$approvals = $pdo->prepare("SELECT a.*, u.full_name FROM approvals a JOIN users u ON u.id=a.officer_id WHERE a.claim_id=? ORDER BY a.decided_at DESC"); $approvals->execute([$id]); $approvals=$approvals->fetchAll();
$pageTitle = 'Claim '.$c['claim_id'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between">
    <div><h1><i class="bi bi-file-earmark-text me-2"></i><?= htmlspecialchars($c['claim_id']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="claims.php">Claims</a></li><li class="breadcrumb-item active"><?= htmlspecialchars($c['claim_id']) ?></li></ol></nav></div>
  </div>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Claim Information</h5></div>
        <div class="shi-card-body">
          <div class="row g-3">
            <div class="col-6"><label class="text-muted small">Patient Name</label><p class="fw-semibold"><?= htmlspecialchars($c['patient_name']) ?></p></div>
            <div class="col-6"><label class="text-muted small">Policy Number</label><p class="fw-semibold"><?= htmlspecialchars($c['policy_number']) ?></p></div>
            <div class="col-6"><label class="text-muted small">Hospital</label><p class="fw-semibold"><?= htmlspecialchars($c['hospital_name']) ?></p></div>
            <div class="col-6"><label class="text-muted small">Claim Amount</label><p class="fw-semibold text-primary">PKR <?= number_format($c['claim_amount'],2) ?></p></div>
            <div class="col-6"><label class="text-muted small">Admission Date</label><p><?= $c['admission_date'] ?? '—' ?></p></div>
            <div class="col-6"><label class="text-muted small">Discharge Date</label><p><?= $c['discharge_date'] ?? '—' ?></p></div>
            <div class="col-6"><label class="text-muted small">Diagnosis Code</label><p><?= htmlspecialchars($c['diagnosis_code'] ?? '—') ?></p></div>
            <div class="col-6"><label class="text-muted small">Submission Date</label><p><?= $c['submission_date'] ?></p></div>
            <div class="col-12"><label class="text-muted small">Treatment Details</label><p><?= nl2br(htmlspecialchars($c['treatment_details'])) ?></p></div>
          </div>
        </div>
      </div>
      <!-- Documents -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-paperclip me-2"></i>Supporting Documents (<?= count($docs) ?>)</h5></div>
        <div class="shi-card-body">
          <?php if($docs): ?>
          <div class="list-group list-group-flush">
            <?php foreach($docs as $d): ?>
            <div class="list-group-item d-flex align-items-center justify-content-between py-2">
              <div><i class="bi bi-file-earmark-pdf text-danger me-2"></i><?= htmlspecialchars($d['document_name']) ?><small class="text-muted ms-2">(<?= ucfirst($d['document_type']) ?>)</small></div>
              <a href="<?= APP_URL ?>/uploads/<?= htmlspecialchars($d['file_path']) ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank">View</a>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?><p class="text-muted mb-0"><i class="bi bi-exclamation-triangle text-warning me-2"></i>No documents uploaded.</p><?php endif; ?>
        </div>
      </div>
      <!-- Approval History -->
      <?php if($approvals): ?>
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-clock-history me-2"></i>Decision History</h5></div>
        <div class="shi-card-body p-0">
          <table class="table shi-table mb-0">
            <thead><tr><th>Officer</th><th>Decision</th><th>Amount</th><th>Remarks</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach($approvals as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['full_name']) ?></td>
                <td><span class="badge <?= $a['decision']==='approved'?'bg-success':($a['decision']==='rejected'?'bg-danger':'bg-info text-dark') ?>"><?= ucfirst($a['decision']) ?></span></td>
                <td><?= $a['approved_amount'] ? 'PKR '.number_format($a['approved_amount'],2) : '—' ?></td>
                <td><?= htmlspecialchars($a['remarks'] ?? '—') ?></td>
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
      <!-- Status Card -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Status</h5></div>
        <div class="shi-card-body text-center">
          <?php
          $sc = ['submitted'=>'primary','under_review'=>'warning','approved'=>'success','rejected'=>'danger','info_requested'=>'info'];
          $si = ['submitted'=>'bi-send','under_review'=>'bi-hourglass-split','approved'=>'bi-check-circle-fill','rejected'=>'bi-x-circle-fill','info_requested'=>'bi-question-circle-fill'];
          $color = $sc[$c['status']] ?? 'secondary';
          $icon  = $si[$c['status']] ?? 'bi-circle';
          ?>
          <div class="mb-2" style="font-size:3rem;color:var(--bs-<?= $color ?>)"><i class="bi <?= $icon ?>"></i></div>
          <span class="badge bg-<?= $color ?> fs-6"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span>
        </div>
      </div>
      <!-- Fraud Score Card -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-shield-exclamation me-2"></i>Fraud Analysis</h5></div>
        <div class="shi-card-body">
          <?php if($c['score'] !== null): ?>
          <div class="text-center mb-3">
            <div class="display-4 fw-bold text-<?= $c['risk_level']==='high'?'danger':($c['risk_level']==='medium'?'warning':'success') ?>"><?= $c['score'] ?></div>
            <small class="text-muted">out of 100</small>
          </div>
          <div class="fraud-score-bar mb-3"><div class="fraud-score-fill" data-score="<?= $c['score'] ?>"></div></div>
          <div class="text-center mb-3"><span class="badge badge-risk-<?= $c['risk_level'] ?> fs-6"><?= ucfirst($c['risk_level']) ?> Risk</span></div>
          <hr>
          <h6 class="text-muted small mb-2">Risk Flags:</h6>
          <ul class="list-unstyled small">
            <li class="<?= $c['score_amount_flag']?'text-danger fw-semibold':'text-muted' ?>"><i class="bi <?= $c['score_amount_flag']?'bi-x-circle-fill':'bi-check-circle' ?> me-2"></i>High Amount (+30)</li>
            <li class="<?= $c['score_frequency_flag']?'text-danger fw-semibold':'text-muted' ?>"><i class="bi <?= $c['score_frequency_flag']?'bi-x-circle-fill':'bi-check-circle' ?> me-2"></i>Frequent Claims (+25)</li>
            <li class="<?= $c['score_missing_docs_flag']?'text-danger fw-semibold':'text-muted' ?>"><i class="bi <?= $c['score_missing_docs_flag']?'bi-x-circle-fill':'bi-check-circle' ?> me-2"></i>Missing Docs (+20)</li>
            <li class="<?= $c['score_duplicate_flag']?'text-danger fw-semibold':'text-muted' ?>"><i class="bi <?= $c['score_duplicate_flag']?'bi-x-circle-fill':'bi-check-circle' ?> me-2"></i>Duplicate Treatment (+25)</li>
          </ul>
          <?php if($c['fraud_notes']): ?><p class="text-muted small mt-2 mb-0"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($c['fraud_notes']) ?></p><?php endif; ?>
          <?php else: ?><p class="text-muted">No fraud analysis yet.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
