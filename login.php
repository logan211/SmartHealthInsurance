<?php
// ============================================================
// login.php – Unified login page for all roles
// ============================================================
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/' . currentRole() . '/dashboard.php');
    exit;
}

$error = '';
$msg   = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out') $msg = 'You have been logged out successfully.';
if (isset($_GET['error']) && $_GET['error'] === 'access_denied') $error = 'Access denied. Please login with the correct account.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } elseif (login($username, $password)) {
        $role = currentRole();
        header('Location: ' . APP_URL . '/' . $role . '/dashboard.php');
        exit;
    } else {
        $error = 'Invalid credentials or account inactive.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login – <?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="shi-login-page">
  <div class="shi-login-card">
    <div class="shi-login-header">
      <div class="logo-icon"><i class="bi bi-heart-pulse-fill"></i></div>
      <h2><?= APP_NAME ?></h2>
      <p>Smart Claim Processing &amp; Fraud Detection</p>
    </div>
    <div class="shi-login-body">
      <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <div class="mb-3">
          <label class="shi-form-label" for="username"><i class="bi bi-person me-1"></i>Username or Email</label>
          <input type="text" class="form-control" id="username" name="username"
                 value="<?= sanitize($_POST['username'] ?? '') ?>"
                 placeholder="Enter username or email" required autofocus>
        </div>
        <div class="mb-4">
          <label class="shi-form-label" for="password"><i class="bi bi-lock me-1"></i>Password</label>
          <div class="input-group">
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Enter password" required>
            <button class="btn btn-outline-secondary" type="button" onclick="togglePwd()">
              <i class="bi bi-eye" id="pwdEyeIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
        </button>
      </form>

      <hr class="my-4">
      <p class="text-muted small text-center mb-2"><strong>Demo Accounts</strong> (Password: <code>Password@123</code>)</p>
      <div class="row g-1 text-center" style="font-size:.78rem">
        <div class="col-6"><span class="badge bg-dark w-100 py-2">admin</span></div>
        <div class="col-6"><span class="badge bg-primary w-100 py-2">city_hosp</span></div>
        <div class="col-6"><span class="badge bg-success w-100 py-2">officer1</span></div>
        <div class="col-6"><span class="badge bg-info text-dark w-100 py-2">john_doe</span></div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  const inp = document.getElementById('password');
  const icon = document.getElementById('pwdEyeIcon');
  if (inp.type === 'password') { inp.type = 'text';     icon.className = 'bi bi-eye-slash'; }
  else                         { inp.type = 'password'; icon.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
