<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('policyholder');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$success=$error='';
$u = currentUser();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $fn=trim($_POST['full_name']??''); $ph=trim($_POST['phone']??'');
    $np=$_POST['new_password']??''; $cp=$_POST['current_password']??'';
    if(!$fn){$error='Name required.';}
    else{
        if($np){
            if(!password_verify($cp,$u['password_hash'])){$error='Current password incorrect.';}
            elseif(strlen($np)<8){$error='New password too short.';}
            else{$pdo->prepare("UPDATE users SET full_name=?,phone=?,password_hash=? WHERE id=?")->execute([$fn,$ph,password_hash($np,PASSWORD_DEFAULT),$u['id']]);$success='Profile updated.';}
        } else {
            $pdo->prepare("UPDATE users SET full_name=?,phone=? WHERE id=?")->execute([$fn,$ph,$u['id']]);$success='Profile updated.';
        }
        if($success){$_SESSION['user']['full_name']=$fn;}
    }
}
$u=db()->prepare("SELECT * FROM users WHERE id=?"); $u->execute([currentUserId()]); $u=$u->fetch();
$pageTitle='Profile';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-person-fill me-2"></i>My Profile</h1></div>
  <?php if($success): ?><div class="alert alert-success alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger  alert-auto-dismiss alert-dismissible fade show"><?= htmlspecialchars($error) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
  <div class="row g-4">
    <div class="col-md-4">
      <div class="shi-card text-center p-4">
        <div class="avatar-sm mx-auto mb-3" style="width:80px;height:80px;font-size:2rem"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
        <h5><?= htmlspecialchars($u['full_name']) ?></h5>
        <span class="badge bg-dark"><?= ucfirst($u['role']) ?></span>
        <p class="text-muted mt-2 small"><?= htmlspecialchars($u['email']) ?></p>
      </div>
    </div>
    <div class="col-md-8">
      <div class="shi-card">
        <div class="shi-card-header"><h5>Edit Profile</h5></div>
        <div class="shi-card-body">
          <form method="POST" class="row g-3">
            <div class="col-6"><label class="shi-form-label">Full Name</label><input name="full_name" class="form-control" value="<?= htmlspecialchars($u['full_name']) ?>" required></div>
            <div class="col-6"><label class="shi-form-label">Phone</label><input name="phone" class="form-control" value="<?= htmlspecialchars($u['phone']??'') ?>"></div>
            <div class="col-12"><label class="shi-form-label">Email</label><input class="form-control" value="<?= htmlspecialchars($u['email']) ?>" readonly></div>
            <hr>
            <div class="col-12"><h6 class="text-muted">Change Password (leave blank to keep current)</h6></div>
            <div class="col-6"><label class="shi-form-label">Current Password</label><input type="password" name="current_password" class="form-control"></div>
            <div class="col-6"><label class="shi-form-label">New Password</label><input type="password" name="new_password" class="form-control" minlength="8"></div>
            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
