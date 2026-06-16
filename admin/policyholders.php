<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_ph') {
    $uid   = (int)$_POST['user_id'];
    $pol   = trim($_POST['policy_number'] ?? '');
    $type  = $_POST['policy_type'] ?? 'standard';
    $limit = (float)($_POST['coverage_limit'] ?? 500000);
    $prem  = (float)($_POST['premium_amount'] ?? 0);
    $start = $_POST['policy_start'] ?? '';
    $end   = $_POST['policy_end'] ?? '';
    $dob   = $_POST['dob'] ?? null;
    $gen   = $_POST['gender'] ?? 'male';
    if (!$uid || !$pol || !$start || !$end) { $error = 'Required fields missing.'; }
    else {
        try {
            $pdo->prepare("INSERT INTO policyholders (user_id,policy_number,policy_type,coverage_limit,premium_amount,policy_start,policy_end,dob,gender) VALUES (?,?,?,?,?,?,?,?,?)")->execute([$uid,$pol,$type,$limit,$prem,$start,$end,$dob,$gen]);
            $success = "Policyholder added.";
        } catch(PDOException $e){ $error = 'Policy number already exists.'; }
    }
}

$phs = $pdo->query("SELECT p.*, u.full_name, u.email FROM policyholders p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC")->fetchAll();
$phUsers = $pdo->query("SELECT id,full_name,email FROM users WHERE role='policyholder'")->fetchAll();
$pageTitle = 'Policyholders';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-person-vcard me-2"></i>Policyholders</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Policyholders</li></ol></nav></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle me-1"></i>Add Policyholder</button>
  </div>
  <?php if($success): ?><div class="alert alert-success alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($error)   ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <div class="shi-card">
    <div class="shi-card-header"><h5>All Policyholders (<?= count($phs) ?>)</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>#</th><th>Name</th><th>Policy No.</th><th>Type</th><th>Coverage</th><th>Start</th><th>End</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($phs as $i=>$p): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($p['full_name']) ?><br><small class="text-muted"><?= htmlspecialchars($p['email']) ?></small></td>
            <td><code><?= htmlspecialchars($p['policy_number']) ?></code></td>
            <td><span class="badge bg-info text-dark"><?= ucfirst($p['policy_type']) ?></span></td>
            <td>PKR <?= number_format($p['coverage_limit']) ?></td>
            <td><?= $p['policy_start'] ?></td>
            <td><?= $p['policy_end'] ?></td>
            <td><span class="badge <?= $p['status']==='active'?'bg-success':($p['status']==='expired'?'bg-warning text-dark':'bg-danger') ?>"><?= ucfirst($p['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<!-- Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title">Add Policyholder</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="add_ph">
    <div class="modal-body row g-3">
      <div class="col-12"><label class="shi-form-label">User Account *</label>
        <select name="user_id" class="form-select" required><option value="">Select user</option><?php foreach($phUsers as $u): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="col-6"><label class="shi-form-label">Policy Number *</label><input name="policy_number" class="form-control" placeholder="POL-YYYY-NNNN" required></div>
      <div class="col-6"><label class="shi-form-label">Policy Type</label>
        <select name="policy_type" class="form-select"><option value="basic">Basic</option><option value="standard" selected>Standard</option><option value="premium">Premium</option></select>
      </div>
      <div class="col-6"><label class="shi-form-label">Coverage Limit (PKR)</label><input type="number" name="coverage_limit" class="form-control" value="500000" required></div>
      <div class="col-6"><label class="shi-form-label">Premium Amount (PKR)</label><input type="number" name="premium_amount" class="form-control" value="3000"></div>
      <div class="col-6"><label class="shi-form-label">Policy Start *</label><input type="date" name="policy_start" class="form-control" required></div>
      <div class="col-6"><label class="shi-form-label">Policy End *</label><input type="date" name="policy_end" class="form-control" required></div>
      <div class="col-6"><label class="shi-form-label">Date of Birth</label><input type="date" name="dob" class="form-control"></div>
      <div class="col-6"><label class="shi-form-label">Gender</label>
        <select name="gender" class="form-select"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
      </div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Add</button></div>
    </form>
  </div></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
