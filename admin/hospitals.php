<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_hospital') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $name = trim($_POST['hospital_name'] ?? '');
        $lic  = trim($_POST['license_number'] ?? '');
        $addr = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $ph   = trim($_POST['phone'] ?? '');
        $em   = trim($_POST['email'] ?? '');
        if (!$uid || !$name || !$lic) { $error = 'Required fields missing.'; }
        else {
            try {
                $pdo->prepare("INSERT INTO hospitals (user_id,hospital_name,license_number,address,city,phone,email) VALUES (?,?,?,?,?,?,?)")->execute([$uid,$name,$lic,$addr,$city,$ph,$em]);
                $success = "Hospital '$name' added.";
            } catch(PDOException $e){ $error = 'License number already exists or invalid user.'; }
        }
    }
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM hospitals WHERE id=?")->execute([(int)$_POST['hid']]);
        $success = 'Hospital removed.';
    }
}

$hospitals = $pdo->query("SELECT h.*, u.full_name, u.username FROM hospitals h JOIN users u ON u.id=h.user_id ORDER BY h.created_at DESC")->fetchAll();
$hospUsers = $pdo->query("SELECT id,full_name,username FROM users WHERE role='hospital' AND status='active'")->fetchAll();

$pageTitle = 'Hospitals';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div><h1><i class="bi bi-hospital-fill me-2"></i>Hospitals</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Hospitals</li></ol></nav></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle me-1"></i>Add Hospital</button>
  </div>
  <?php if($success): ?><div class="alert alert-success alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($error)   ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <div class="shi-card">
    <div class="shi-card-header"><h5>All Hospitals (<?= count($hospitals) ?>)</h5>
      <div class="input-group shi-search"><input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>#</th><th>Hospital Name</th><th>License</th><th>City</th><th>User Account</th><th>Accreditation</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($hospitals as $i=>$h): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($h['hospital_name']) ?></strong></td>
            <td><code><?= htmlspecialchars($h['license_number']) ?></code></td>
            <td><?= htmlspecialchars($h['city'] ?? '—') ?></td>
            <td><?= htmlspecialchars($h['full_name']) ?> <small class="text-muted">(<?= $h['username'] ?>)</small></td>
            <td><span class="badge <?= $h['accreditation_status']==='accredited'?'bg-success':'bg-warning text-dark' ?>"><?= ucfirst($h['accreditation_status']) ?></span></td>
            <td>
              <form method="POST" class="d-inline" onsubmit="return confirmAction('Remove this hospital?')">
                <input type="hidden" name="action" value="delete"><input type="hidden" name="hid" value="<?= $h['id'] ?>">
                <button class="btn btn-sm btn-outline-danger py-0">Remove</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<!-- Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title">Add Hospital</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="add_hospital">
    <div class="modal-body row g-3">
      <div class="col-12"><label class="shi-form-label">Linked User Account *</label>
        <select name="user_id" class="form-select" required><option value="">Select hospital user</option><?php foreach($hospUsers as $u): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?> (<?= $u['username'] ?>)</option><?php endforeach; ?></select>
      </div>
      <div class="col-12"><label class="shi-form-label">Hospital Name *</label><input type="text" name="hospital_name" class="form-control" required></div>
      <div class="col-6"><label class="shi-form-label">License Number *</label><input type="text" name="license_number" class="form-control" required></div>
      <div class="col-6"><label class="shi-form-label">City</label><input type="text" name="city" class="form-control"></div>
      <div class="col-12"><label class="shi-form-label">Address</label><input type="text" name="address" class="form-control"></div>
      <div class="col-6"><label class="shi-form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="col-6"><label class="shi-form-label">Email</label><input type="email" name="email" class="form-control"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Add Hospital</button></div>
    </form>
  </div></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
