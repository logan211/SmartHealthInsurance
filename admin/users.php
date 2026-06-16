<?php
// admin/users.php – Manage Users
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

// ── Handle POST actions ─────────────────────────────────────
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $fullname  = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? '';
        $phone     = trim($_POST['phone'] ?? '');
        $password  = $_POST['password'] ?? '';

        if (!$username || !$email || !$fullname || !$role || !$password) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (username,email,password_hash,role,full_name,phone) VALUES (?,?,?,?,?,?)")
                    ->execute([$username,$email,$hash,$role,$fullname,$phone]);
                $success = "User '{$username}' created successfully.";
            } catch (PDOException $e) {
                $error = 'Username or email already exists.';
            }
        }
    }

    if ($action === 'toggle_status') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $cur = $pdo->prepare("SELECT status FROM users WHERE id = ?")->execute([$uid]) ? null : null;
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?"); $stmt->execute([$uid]);
        $cur = $stmt->fetchColumn();
        $new = ($cur === 'active') ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role != 'admin'")->execute([$new, $uid]);
        $success = "User status updated.";
    }

    if ($action === 'delete_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$uid]);
        $success = "User deleted.";
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div>
      <h1><i class="bi bi-people-fill me-2"></i>Manage Users</h1>
      <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Users</li></ol></nav>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
      <i class="bi bi-plus-circle me-1"></i>Add User
    </button>
  </div>

  <?php if ($success): ?><div class="alert alert-success alert-auto-dismiss alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-danger  alert-auto-dismiss alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

  <div class="shi-card">
    <div class="shi-card-header">
      <h5><i class="bi bi-list-ul me-2"></i>All Users (<?= count($users) ?>)</h5>
      <div class="input-group shi-search">
        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search users…">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($users as $i => $u): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><div class="d-flex align-items-center gap-2"><div class="avatar-sm"><?= strtoupper(substr($u['full_name'],0,1)) ?></div><?= htmlspecialchars($u['full_name']) ?></div></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge bg-<?= ['admin'=>'dark','hospital'=>'primary','officer'=>'success','policyholder'=>'info text-dark'][$u['role']] ?? 'secondary' ?>"><?= ucfirst($u['role']) ?></span></td>
            <td>
              <span class="badge <?= $u['status']==='active' ? 'bg-success' : 'bg-secondary' ?>">
                <?= ucfirst($u['status']) ?>
              </span>
            </td>
            <td><small class="text-muted"><?= $u['last_login'] ? date('d M Y H:i', strtotime($u['last_login'])) : 'Never' ?></small></td>
            <td>
              <?php if ($u['role'] !== 'admin'): ?>
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-xs btn-outline-<?= $u['status']==='active'?'warning':'success' ?> btn-sm py-0">
                  <?= $u['status']==='active'?'Disable':'Enable' ?>
                </button>
              </form>
              <form method="POST" class="d-inline" onsubmit="return confirmAction('Delete this user?')">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0">Delete</button>
              </form>
              <?php else: ?>
              <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="add_user">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="shi-form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="col-6"><label class="shi-form-label">Username *</label><input type="text" name="username" class="form-control" required></div>
          <div class="col-6"><label class="shi-form-label">Role *</label>
            <select name="role" class="form-select" required>
              <option value="">Select Role</option>
              <option value="hospital">Hospital</option>
              <option value="officer">Officer</option>
              <option value="policyholder">Policyholder</option>
            </select>
          </div>
          <div class="col-12"><label class="shi-form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
          <div class="col-6"><label class="shi-form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
          <div class="col-6"><label class="shi-form-label">Password *</label><input type="password" name="password" class="form-control" minlength="8" required></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
