<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('officer');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT c.*,fs.score,fs.risk_level,fs.notes AS fraud_notes,fs.score_amount_flag,fs.score_frequency_flag,fs.score_missing_docs_flag,fs.score_duplicate_flag,h.hospital_name,ph.policy_type,ph.coverage_limit,ph.policy_start,ph.policy_end,ph.status AS pol_status,u.full_name AS ph_name FROM claims c LEFT JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN hospitals h ON h.id=c.hospital_id LEFT JOIN policyholders ph ON ph.id=c.policyholder_id LEFT JOIN users u ON u.id=ph.user_id WHERE c.id=?");
$stmt->execute([$id]); $c=$stmt->fetch();
if(!$c){header('Location: claims.php');exit;}
$docs=$pdo->prepare("SELECT * FROM claim_documents WHERE claim_id=?"); $docs->execute([$id]); $docs=$docs->fetchAll();
$prevApprovals=$pdo->prepare("SELECT a.*,u.full_name FROM approvals a JOIN users u ON u.id=a.officer_id WHERE a.claim_id=? ORDER BY a.decided_at DESC"); $prevApprovals->execute([$id]); $prevApprovals=$prevApprovals->fetchAll();
$success=$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $decision=$_POST['decision']??'';
    $remarks =trim($_POST['remarks']??'');
    $approvedAmt = $decision==='approved' ? (float)($_POST['approved_amount']??0) : null;
    $newStatus=['approved'=>'approved','rejected'=>'rejected','info_requested'=>'info_requested'][$decision]??null;
    if(!$newStatus){$error='Invalid decision.';}
    else{
        $pdo->prepare("UPDATE claims SET status=?,reviewed_by=?,review_date=NOW(),review_notes=? WHERE id=?")->execute([$newStatus,currentUserId(),$remarks,$id]);
        $pdo->prepare("INSERT INTO approvals (claim_id,officer_id,decision,approved_amount,remarks) VALUES (?,?,?,?,?)")->execute([$id,currentUserId(),$decision,$approvedAmt,$remarks]);
        // Notify policyholder
        $phUid=$pdo->prepare("SELECT u.id FROM policyholders p JOIN users u ON u.id=p.user_id WHERE p.id=?"); $phUid->execute([$c['policyholder_id']]); $phUid=$phUid->fetchColumn();
        if($phUid){
            $msg=$decision==='approved'?"Your claim {$c['claim_id']} approved".($approvedAmt?" for PKR ".number_format($approvedAmt,2):'')."."
                :($decision==='rejected'?"Your claim {$c['claim_id']} has been rejected. Reason: $remarks":"Additional info requested for claim {$c['claim_id']}. $remarks");
            $type=$decision==='approved'?'success':($decision==='rejected'?'danger':'info');
            $pdo->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)")->execute([$phUid,'Claim '.ucfirst($decision),$msg,$type]);
        }
        // Notify hospital user
        $hospUid=$pdo->prepare("SELECT user_id FROM hospitals WHERE id=?"); $hospUid->execute([$c['hospital_id']]); $hospUid=$hospUid->fetchColumn();
        if($hospUid){
            $pdo->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)")->execute([$hospUid,'Claim '.$decision,"Claim {$c['claim_id']} has been {$decision}.",$decision==='approved'?'success':($decision==='rejected'?'danger':'info')]);
        }
        $success="Claim <strong>{$c['claim_id']}</strong> has been <strong>{$decision}</strong>.";
        logAudit(currentUserId(),'claim_'.$decision,'claims',$id,"Decision: $decision");
        // Reload
        $stmt->execute([$id]); $c=$stmt->fetch();
    }
}

$pageTitle='Review '.$c['claim_id'];
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between">
    <div><h1><i class="bi bi-clipboard-check me-2"></i>Review: <?= htmlspecialchars($c['claim_id']) ?></h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="claims.php">Claims</a></li><li class="breadcrumb-item active">Review</li></ol></nav></div>
  </div>
  <?php if($success): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= $success ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-dismissible fade show"><?= htmlspecialchars($error) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <!-- Claim Info -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5>Claim Information</h5></div>
        <div class="shi-card-body row g-3">
          <div class="col-6"><label class="text-muted small">Patient Name</label><p class="fw-semibold"><?= htmlspecialchars($c['patient_name']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Policyholder</label><p class="fw-semibold"><?= htmlspecialchars($c['ph_name']??'—') ?></p></div>
          <div class="col-6"><label class="text-muted small">Policy Number</label><p><code><?= htmlspecialchars($c['policy_number']) ?></code></p></div>
          <div class="col-6"><label class="text-muted small">Policy Status</label><p><span class="badge <?= $c['pol_status']==='active'?'bg-success':'bg-danger' ?>"><?= ucfirst($c['pol_status']??'—') ?></span></p></div>
          <div class="col-6"><label class="text-muted small">Coverage Limit</label><p>PKR <?= number_format($c['coverage_limit']??0) ?></p></div>
          <div class="col-6"><label class="text-muted small">Claim Amount</label><p class="fw-bold text-primary fs-5">PKR <?= number_format($c['claim_amount'],2) ?></p></div>
          <div class="col-6"><label class="text-muted small">Hospital</label><p><?= htmlspecialchars($c['hospital_name']) ?></p></div>
          <div class="col-6"><label class="text-muted small">Diagnosis Code</label><p><?= htmlspecialchars($c['diagnosis_code']??'—') ?></p></div>
          <div class="col-6"><label class="text-muted small">Admission</label><p><?= $c['admission_date']??'—' ?></p></div>
          <div class="col-6"><label class="text-muted small">Discharge</label><p><?= $c['discharge_date']??'—' ?></p></div>
          <div class="col-12"><label class="text-muted small">Treatment Details</label><p><?= nl2br(htmlspecialchars($c['treatment_details'])) ?></p></div>
        </div>
      </div>
      <!-- Documents -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-paperclip me-2"></i>Documents (<?= count($docs) ?>)</h5></div>
        <div class="shi-card-body">
          <?php if($docs): ?>
          <div class="list-group list-group-flush">
            <?php foreach($docs as $d): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
              <div><i class="bi bi-file-earmark-pdf text-danger me-2"></i><?= htmlspecialchars($d['document_name']) ?><small class="text-muted ms-2">(<?= ucfirst($d['document_type']) ?>)</small></div>
              <a href="<?= APP_URL ?>/uploads/<?= htmlspecialchars($d['file_path']) ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank"><i class="bi bi-eye me-1"></i>View</a>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?><p class="text-danger mb-0"><i class="bi bi-exclamation-triangle me-2"></i>No documents uploaded (fraud flag triggered).</p><?php endif; ?>
        </div>
      </div>
      <!-- Decision Form -->
      <?php if(in_array($c['status'],['submitted','under_review','info_requested'])): ?>
      <div class="shi-card">
        <div class="shi-card-header"><h5><i class="bi bi-gavel me-2"></i>Make Decision</h5></div>
        <div class="shi-card-body">
          <form method="POST">
            <div class="mb-3">
              <label class="shi-form-label">Decision *</label>
              <div class="d-flex gap-3">
                <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="approved" id="dec_approve" required><label class="form-check-label text-success fw-semibold" for="dec_approve"><i class="bi bi-check-circle me-1"></i>Approve</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="rejected" id="dec_reject"><label class="form-check-label text-danger fw-semibold" for="dec_reject"><i class="bi bi-x-circle me-1"></i>Reject</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="info_requested" id="dec_info"><label class="form-check-label text-info fw-semibold" for="dec_info"><i class="bi bi-question-circle me-1"></i>Request Info</label></div>
              </div>
            </div>
            <div class="mb-3" id="approvedAmtDiv" style="display:none">
              <label class="shi-form-label">Approved Amount (PKR)</label>
              <input type="number" name="approved_amount" class="form-control" value="<?= $c['claim_amount'] ?>" step="0.01" min="1">
            </div>
            <div class="mb-3">
              <label class="shi-form-label">Remarks *</label>
              <textarea name="remarks" class="form-control" rows="3" placeholder="Provide reason or notes…" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send me-2"></i>Submit Decision</button>
          </form>
        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>This claim has already been <strong><?= ucfirst(str_replace('_',' ',$c['status'])) ?></strong>.</div>
      <?php endif; ?>
    </div>
    <div class="col-lg-4">
      <!-- Fraud Score -->
      <div class="shi-card mb-4">
        <div class="shi-card-header"><h5><i class="bi bi-shield-exclamation me-2"></i>Fraud Analysis</h5></div>
        <div class="shi-card-body">
          <?php if($c['score']!==null): ?>
          <div class="text-center mb-3">
            <div class="display-3 fw-bold text-<?= $c['risk_level']==='high'?'danger':($c['risk_level']==='medium'?'warning':'success') ?>"><?= $c['score'] ?></div>
            <small class="text-muted">Fraud Score / 100</small>
          </div>
          <div class="fraud-score-bar mb-3"><div class="fraud-score-fill" data-score="<?= $c['score'] ?>"></div></div>
          <div class="text-center mb-3"><span class="badge badge-risk-<?= $c['risk_level'] ?> fs-6"><?= ucfirst($c['risk_level']) ?> Risk</span></div>
          <hr>
          <ul class="list-unstyled small mb-2">
            <li class="py-1 <?= $c['score_amount_flag']?'text-danger':'text-muted' ?>"><i class="bi <?= $c['score_amount_flag']?'bi-x-circle-fill text-danger':'bi-check-circle text-success' ?> me-2"></i>High Amount (+30)</li>
            <li class="py-1 <?= $c['score_frequency_flag']?'text-danger':'text-muted' ?>"><i class="bi <?= $c['score_frequency_flag']?'bi-x-circle-fill text-danger':'bi-check-circle text-success' ?> me-2"></i>Frequent Claims (+25)</li>
            <li class="py-1 <?= $c['score_missing_docs_flag']?'text-danger':'text-muted' ?>"><i class="bi <?= $c['score_missing_docs_flag']?'bi-x-circle-fill text-danger':'bi-check-circle text-success' ?> me-2"></i>Missing Docs (+20)</li>
            <li class="py-1 <?= $c['score_duplicate_flag']?'text-danger':'text-muted' ?>"><i class="bi <?= $c['score_duplicate_flag']?'bi-x-circle-fill text-danger':'bi-check-circle text-success' ?> me-2"></i>Duplicate Treatment (+25)</li>
          </ul>
          <?php if($c['fraud_notes']): ?><p class="text-muted small"><?= htmlspecialchars($c['fraud_notes']) ?></p><?php endif; ?>
          <?php else: ?><p class="text-muted">No fraud analysis available.</p><?php endif; ?>
        </div>
      </div>
      <!-- Previous Decisions -->
      <?php if($prevApprovals): ?>
      <div class="shi-card">
        <div class="shi-card-header"><h5>Decision History</h5></div>
        <div class="shi-card-body p-0">
          <?php foreach($prevApprovals as $a): ?>
          <div class="p-3 border-bottom">
            <span class="badge <?= $a['decision']==='approved'?'bg-success':($a['decision']==='rejected'?'bg-danger':'bg-info text-dark') ?>"><?= ucfirst($a['decision']) ?></span>
            <small class="text-muted ms-2"><?= $a['full_name'] ?></small>
            <p class="mb-0 small mt-1"><?= htmlspecialchars($a['remarks']??'—') ?></p>
            <small class="text-muted"><?= $a['decided_at'] ?></small>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>
<script>
document.querySelectorAll('input[name="decision"]').forEach(r=>{
  r.addEventListener('change',function(){
    document.getElementById('approvedAmtDiv').style.display=this.value==='approved'?'block':'none';
  });
});
</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
