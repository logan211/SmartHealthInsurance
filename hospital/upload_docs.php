<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('hospital');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/fraud.php';
$pdo = db();
$hStmt=$pdo->prepare("SELECT id FROM hospitals WHERE user_id=? LIMIT 1"); $hStmt->execute([currentUserId()]); $hospital=$hStmt->fetch();
$success=$error='';
$claims=$pdo->prepare("SELECT id,claim_id,patient_name FROM claims WHERE hospital_id=? ORDER BY created_at DESC"); $claims->execute([$hospital['id']??0]); $claims=$claims->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
    $claimDbId=(int)($_POST['claim_id']??0);
    // Verify claim belongs to this hospital
    $ck=$pdo->prepare("SELECT id FROM claims WHERE id=? AND hospital_id=?"); $ck->execute([$claimDbId,$hospital['id']??0]); $ck=$ck->fetch();
    if(!$ck){$error='Invalid claim.';}
    elseif(empty($_FILES['documents']['name'][0])){$error='Please select at least one file.';}
    else{
        $allowed=['pdf','jpg','jpeg','png']; $uploaded=0;
        foreach($_FILES['documents']['tmp_name'] as $i=>$tmp){
            if($_FILES['documents']['error'][$i]!==0) continue;
            $ext=strtolower(pathinfo($_FILES['documents']['name'][$i],PATHINFO_EXTENSION));
            if(!in_array($ext,$allowed)||$_FILES['documents']['size'][$i]>MAX_FILE_SIZE) continue;
            $saveName=uniqid('doc_').'.'.$ext;
            if(move_uploaded_file($tmp,UPLOAD_PATH.$saveName)){
                $pdo->prepare("INSERT INTO claim_documents (claim_id,document_name,document_type,file_path,file_size) VALUES (?,?,?,?,?)")->execute([$claimDbId,$_FILES['documents']['name'][$i],$_POST['doc_type'][$i]??'other',$saveName,$_FILES['documents']['size'][$i]]);
                $uploaded++;
            }
        }
        FraudEngine::evaluate($claimDbId);
        $success="$uploaded document(s) uploaded. Fraud score recalculated.";
    }
}

$pageTitle='Upload Documents';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-cloud-upload me-2"></i>Upload Documents</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Upload Documents</li></ol></nav>
  </div>
  <?php if($success): ?><div class="alert alert-success alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($error)   ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="shi-card">
        <div class="shi-card-header"><h5>Upload Supporting Documents</h5></div>
        <div class="shi-card-body">
          <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="shi-form-label">Select Claim *</label>
              <select name="claim_id" class="form-select" required>
                <option value="">— Select a claim —</option>
                <?php foreach($claims as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= isset($_GET['claim_id'])&&$_GET['claim_id']==$cl['id']?'selected':'' ?>><?= htmlspecialchars($cl['claim_id']) ?> — <?= htmlspecialchars($cl['patient_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="shi-form-label">Documents (PDF, JPG, PNG – max 5MB each)</label>
              <div class="upload-zone" id="uploadZone">
                <i class="bi bi-cloud-upload fs-2 text-muted d-block mb-2"></i>
                <span class="upload-label text-muted">Click or drag files here</span>
                <input type="file" id="documentFiles" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="d-none">
              </div>
            </div>
            <div id="docTypeRow" class="mb-3 row g-2"></div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-2"></i>Upload</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
document.getElementById('documentFiles').addEventListener('change',function(){
  const row=document.getElementById('docTypeRow'); row.innerHTML='';
  Array.from(this.files).forEach((f,i)=>{
    row.innerHTML+=`<div class="col-12 d-flex align-items-center gap-2"><small class="text-truncate" style="max-width:200px">${f.name}</small><select name="doc_type[]" class="form-select form-select-sm"><option value="prescription">Prescription</option><option value="lab_report">Lab Report</option><option value="discharge_summary">Discharge Summary</option><option value="invoice">Invoice</option><option value="other">Other</option></select></div>`;
  });
  document.querySelector('.upload-label').textContent=this.files.length+' file(s) selected';
});
</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
