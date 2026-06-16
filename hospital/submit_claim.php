<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('hospital');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/fraud.php';
$pdo = db();

$hStmt = $pdo->prepare("SELECT * FROM hospitals WHERE user_id=? LIMIT 1");
$hStmt->execute([currentUserId()]); $hospital = $hStmt->fetch();
if (!$hospital) { die('<div class="alert alert-danger m-4">No hospital profile linked to your account. Contact admin.</div>'); }

$success=$error=$validationMsg='';
$policyInfo=null;

// ── Policy Lookup via AJAX-like POST ─────────────────────
if (isset($_POST['lookup_policy'])) {
    $polNum = trim($_POST['policy_number'] ?? '');
    if ($polNum) {
        $ps = $pdo->prepare("SELECT p.*, u.full_name FROM policyholders p JOIN users u ON u.id=p.user_id WHERE p.policy_number=?");
        $ps->execute([$polNum]); $policyInfo=$ps->fetch();
    }
}

// ── Submit Claim ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_claim'])) {
    $polNum   = trim($_POST['policy_number'] ?? '');
    $patient  = trim($_POST['patient_name'] ?? '');
    $treatDtl = trim($_POST['treatment_details'] ?? '');
    $diagCode = trim($_POST['diagnosis_code'] ?? '');
    $admDate  = $_POST['admission_date'] ?? '';
    $disDate  = $_POST['discharge_date'] ?? '';
    $amount   = (float)($_POST['claim_amount'] ?? 0);

    if (!$polNum || !$patient || !$treatDtl || $amount <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        // Validate policy
        $ps = $pdo->prepare("SELECT * FROM policyholders WHERE policy_number=?");
        $ps->execute([$polNum]); $pol = $ps->fetch();

        if (!$pol) {
            $error = 'Policy number not found in the system.';
        } elseif ($pol['status'] !== 'active') {
            $error = 'Policy is ' . $pol['status'] . '. Cannot submit claim.';
        } elseif ($pol['coverage_limit'] < $amount) {
            $error = 'Claim amount (PKR ' . number_format($amount) . ') exceeds policy coverage limit (PKR ' . number_format($pol['coverage_limit']) . ').';
        } else {
            // Generate claim ID
            $year    = date('Y');
            $cntStmt = $pdo->query("SELECT COUNT(*)+1 FROM claims WHERE YEAR(submission_date)=$year");
            $seq     = str_pad($cntStmt->fetchColumn(), 4, '0', STR_PAD_LEFT);
            $claimId = "CLM-{$year}-{$seq}";

            try {
                $pdo->prepare("INSERT INTO claims (claim_id,policyholder_id,hospital_id,patient_name,policy_number,hospital_name,treatment_details,diagnosis_code,admission_date,discharge_date,claim_amount,status,submission_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,'submitted',CURDATE())")
                    ->execute([$claimId,$pol['id'],$hospital['id'],$patient,$polNum,$hospital['hospital_name'],$treatDtl,$diagCode,$admDate,$disDate,$amount]);

                $newClaimId = $pdo->lastInsertId();

                // Handle document uploads
                if (!empty($_FILES['documents']['name'][0])) {
                    $allowed = ['pdf','jpg','jpeg','png'];
                    foreach ($_FILES['documents']['tmp_name'] as $i => $tmp) {
                        if ($_FILES['documents']['error'][$i] !== 0) continue;
                        $origName = $_FILES['documents']['name'][$i];
                        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowed)) continue;
                        if ($_FILES['documents']['size'][$i] > MAX_FILE_SIZE) continue;
                        $saveName = uniqid('doc_') . '.' . $ext;
                        $docType  = $_POST['doc_type'][$i] ?? 'other';
                        if (move_uploaded_file($tmp, UPLOAD_PATH . $saveName)) {
                            $pdo->prepare("INSERT INTO claim_documents (claim_id,document_name,document_type,file_path,file_size) VALUES (?,?,?,?,?)")
                                ->execute([$newClaimId,$origName,$docType,$saveName,$_FILES['documents']['size'][$i]]);
                        }
                    }
                }

                // Run fraud detection
                FraudEngine::evaluate($newClaimId);

                // Notify officer(s)
                $officers = $pdo->query("SELECT id FROM users WHERE role='officer' AND status='active'")->fetchAll();
                foreach ($officers as $off) {
                    $pdo->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)")
                        ->execute([$off['id'], 'New Claim Submitted', "Claim $claimId submitted by {$hospital['hospital_name']}. Please review.", 'info']);
                }

                $success = "Claim <strong>$claimId</strong> submitted successfully! Fraud analysis complete.";
                logAudit(currentUserId(), 'claim_submitted', 'claims', $newClaimId, "Claim $claimId");
            } catch (PDOException $e) {
                $error = 'Error submitting claim: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle='Submit Claim';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header">
    <h1><i class="bi bi-plus-circle me-2"></i>Submit Insurance Claim</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Submit Claim</li></ol></nav>
  </div>
  <?php if($success): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= $success ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="shi-card">
        <div class="shi-card-header"><h5>Claim Information</h5></div>
        <div class="shi-card-body">
          <form method="POST" enctype="multipart/form-data" novalidate>

            <!-- Policy Validation -->
            <div class="border rounded p-3 mb-4 bg-light">
              <h6 class="fw-bold mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Policy Validation</h6>
              <div class="row g-2 align-items-end">
                <div class="col-8">
                  <label class="shi-form-label">Policy Number *</label>
                  <input type="text" name="policy_number" id="policy_number" class="form-control" placeholder="POL-YYYY-NNNN" value="<?= htmlspecialchars($_POST['policy_number'] ?? '') ?>" required>
                </div>
                <div class="col-4">
                  <button type="submit" name="lookup_policy" class="btn btn-outline-primary w-100"><i class="bi bi-search me-1"></i>Verify</button>
                </div>
              </div>
              <?php if (isset($_POST['lookup_policy'])): ?>
              <div class="mt-3">
                <?php if($policyInfo): ?>
                <div class="alert alert-<?= $policyInfo['status']==='active'?'success':'danger' ?> mb-0 py-2">
                  <strong><?= $policyInfo['status']==='active'?'✓ Valid Policy':'✗ Policy Inactive' ?></strong><br>
                  Holder: <strong><?= htmlspecialchars($policyInfo['full_name']) ?></strong> |
                  Type: <?= ucfirst($policyInfo['policy_type']) ?> |
                  Coverage: PKR <?= number_format($policyInfo['coverage_limit']) ?> |
                  Valid: <?= $policyInfo['policy_start'] ?> to <?= $policyInfo['policy_end'] ?>
                </div>
                <?php else: ?>
                <div class="alert alert-danger mb-0 py-2">✗ Policy number not found.</div>
                <?php endif; ?>
              </div>
              <?php endif; ?>
            </div>

            <div class="row g-3">
              <div class="col-6">
                <label class="shi-form-label">Patient Name *</label>
                <input type="text" name="patient_name" class="form-control" value="<?= htmlspecialchars($_POST['patient_name']??'') ?>" required>
              </div>
              <div class="col-6">
                <label class="shi-form-label">Claim Amount (PKR) *</label>
                <input type="number" name="claim_amount" class="form-control" min="1" step="0.01" value="<?= htmlspecialchars($_POST['claim_amount']??'') ?>" required>
              </div>
              <div class="col-6">
                <label class="shi-form-label">Admission Date</label>
                <input type="date" name="admission_date" class="form-control" value="<?= htmlspecialchars($_POST['admission_date']??'') ?>">
              </div>
              <div class="col-6">
                <label class="shi-form-label">Discharge Date</label>
                <input type="date" name="discharge_date" class="form-control" value="<?= htmlspecialchars($_POST['discharge_date']??'') ?>">
              </div>
              <div class="col-6">
                <label class="shi-form-label">Diagnosis Code (ICD-10)</label>
                <input type="text" name="diagnosis_code" class="form-control" placeholder="e.g. K35.2" value="<?= htmlspecialchars($_POST['diagnosis_code']??'') ?>">
              </div>
              <div class="col-12">
                <label class="shi-form-label">Treatment Details *</label>
                <textarea name="treatment_details" class="form-control" rows="4" placeholder="Describe the treatment, procedures, medications…" required><?= htmlspecialchars($_POST['treatment_details']??'') ?></textarea>
              </div>

              <!-- Document Upload -->
              <div class="col-12">
                <label class="shi-form-label">Supporting Documents</label>
                <div class="upload-zone" id="uploadZone">
                  <i class="bi bi-cloud-upload fs-2 text-muted d-block mb-2"></i>
                  <span class="upload-label text-muted">Drag &amp; drop or click to upload (PDF, JPG, PNG – max 5MB each)</span>
                  <input type="file" id="documentFiles" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="d-none">
                </div>
                <div id="fileList" class="mt-2"></div>
              </div>
              <div class="col-12">
                <label class="shi-form-label">Document Types</label>
                <div class="row g-2" id="docTypeRow">
                  <p class="text-muted small">Document type fields appear after file selection.</p>
                </div>
              </div>
            </div>

            <hr class="shi-divider">
            <div class="d-flex gap-2">
              <button type="submit" name="submit_claim" class="btn btn-primary px-4"><i class="bi bi-send me-2"></i>Submit Claim</button>
              <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="shi-card mb-3">
        <div class="shi-card-header"><h5><i class="bi bi-info-circle me-2"></i>Fraud Detection Info</h5></div>
        <div class="shi-card-body small text-muted">
          <p>Fraud scoring is automatic after submission:</p>
          <ul>
            <li>Amount &gt; PKR 2,00,000 <span class="badge bg-danger">+30</span></li>
            <li>Multiple claims in 30 days <span class="badge bg-warning text-dark">+25</span></li>
            <li>No documents uploaded <span class="badge bg-warning text-dark">+20</span></li>
            <li>Duplicate diagnosis code <span class="badge bg-danger">+25</span></li>
          </ul>
          <div class="mt-2">
            <span class="badge bg-success">0–30 Low</span>
            <span class="badge bg-warning text-dark">31–60 Medium</span>
            <span class="badge bg-danger">61–100 High</span>
          </div>
        </div>
      </div>
      <div class="shi-card">
        <div class="shi-card-header"><h5>Hospital Info</h5></div>
        <div class="shi-card-body small">
          <p class="mb-1"><strong><?= htmlspecialchars($hospital['hospital_name']) ?></strong></p>
          <p class="text-muted mb-1">License: <?= htmlspecialchars($hospital['license_number']) ?></p>
          <p class="text-muted mb-0">City: <?= htmlspecialchars($hospital['city']??'—') ?></p>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
// Show doc type dropdowns per file
document.getElementById('documentFiles').addEventListener('change', function(){
  const row = document.getElementById('docTypeRow');
  row.innerHTML='';
  Array.from(this.files).forEach((f,i)=>{
    row.innerHTML += `<div class="col-12 d-flex align-items-center gap-2">
      <small class="text-muted" style="min-width:160px">${f.name.substring(0,25)}…</small>
      <select name="doc_type[]" class="form-select form-select-sm">
        <option value="prescription">Prescription</option>
        <option value="lab_report">Lab Report</option>
        <option value="discharge_summary">Discharge Summary</option>
        <option value="invoice">Invoice</option>
        <option value="other">Other</option>
      </select></div>`;
  });
  document.querySelector('.upload-label').textContent = this.files.length + ' file(s) selected';
});
</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
