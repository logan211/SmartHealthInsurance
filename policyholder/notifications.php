<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('policyholder');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
// Mark all read
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([currentUserId()]);
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC");
$notifs->execute([currentUserId()]); $notifs=$notifs->fetchAll();
$pageTitle='Notifications';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-bell-fill me-2"></i>Notifications</h1></div>
  <div class="shi-card">
    <div class="shi-card-body">
      <?php if($notifs): ?>
      <div class="list-group list-group-flush">
        <?php foreach($notifs as $n): $colors=['info'=>'primary','success'=>'success','warning'=>'warning','danger'=>'danger']; $c=$colors[$n['type']]??'secondary'; ?>
        <div class="list-group-item py-3">
          <div class="d-flex gap-3 align-items-start">
            <div class="shi-stat-icon <?= ['primary'=>'blue','success'=>'green','warning'=>'orange','danger'=>'red'][$c]??'blue' ?>" style="width:40px;height:40px;font-size:.9rem"><i class="bi bi-bell"></i></div>
            <div><div class="fw-semibold"><?= htmlspecialchars($n['title']) ?></div><div class="text-muted small"><?= htmlspecialchars($n['message']) ?></div><div class="text-muted" style="font-size:.75rem"><?= $n['created_at'] ?></div></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?><p class="text-muted text-center py-4">No notifications.</p><?php endif; ?>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
