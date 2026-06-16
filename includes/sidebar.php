<?php
// ============================================================
// includes/sidebar.php – Role-based sidebar navigation
// ============================================================
$role    = currentRole();
$current = basename($_SERVER['PHP_SELF']);

$menus = [
    'admin' => [
        ['icon'=>'bi-speedometer2',    'label'=>'Dashboard',         'href'=>'dashboard.php'],
        ['icon'=>'bi-people-fill',     'label'=>'Manage Users',      'href'=>'users.php'],
        ['icon'=>'bi-hospital-fill',   'label'=>'Hospitals',         'href'=>'hospitals.php'],
        ['icon'=>'bi-person-vcard',    'label'=>'Policyholders',     'href'=>'policyholders.php'],
        ['icon'=>'bi-file-earmark-medical','label'=>'All Claims',    'href'=>'claims.php'],
        ['icon'=>'bi-shield-exclamation','label'=>'Fraud Statistics','href'=>'fraud_stats.php'],
        ['icon'=>'bi-bar-chart-fill',  'label'=>'Reports',           'href'=>'reports.php'],
    ],
    'hospital' => [
        ['icon'=>'bi-speedometer2',    'label'=>'Dashboard',         'href'=>'dashboard.php'],
        ['icon'=>'bi-plus-circle-fill','label'=>'Submit Claim',      'href'=>'submit_claim.php'],
        ['icon'=>'bi-list-ul',         'label'=>'My Claims',         'href'=>'claims.php'],
        ['icon'=>'bi-cloud-upload',    'label'=>'Upload Documents',  'href'=>'upload_docs.php'],
    ],
    'officer' => [
        ['icon'=>'bi-speedometer2',    'label'=>'Dashboard',         'href'=>'dashboard.php'],
        ['icon'=>'bi-inbox-fill',      'label'=>'Review Claims',     'href'=>'claims.php'],
        ['icon'=>'bi-shield-check',    'label'=>'Fraud Analysis',    'href'=>'fraud.php'],
        ['icon'=>'bi-check-circle',    'label'=>'Approved Claims',   'href'=>'approved.php'],
        ['icon'=>'bi-x-circle',        'label'=>'Rejected Claims',   'href'=>'rejected.php'],
    ],
    'policyholder' => [
        ['icon'=>'bi-speedometer2',    'label'=>'Dashboard',         'href'=>'dashboard.php'],
        ['icon'=>'bi-card-list',       'label'=>'My Claims',         'href'=>'claims.php'],
        ['icon'=>'bi-file-earmark',    'label'=>'Claim History',     'href'=>'history.php'],
        ['icon'=>'bi-person-fill',     'label'=>'My Profile',        'href'=>'profile.php'],
    ],
];

$links = $menus[$role] ?? [];
?>
<aside class="shi-sidebar">
  <div class="shi-sidebar-brand">
    <i class="bi bi-heart-pulse-fill me-2 text-primary"></i>
    <span><?= ucfirst($role) ?> Panel</span>
  </div>
  <nav class="shi-sidebar-nav">
    <?php foreach ($links as $link): ?>
    <a href="<?= $link['href'] ?>"
       class="shi-sidebar-link <?= ($current === $link['href']) ? 'active' : '' ?>">
      <i class="bi <?= $link['icon'] ?>"></i>
      <span><?= $link['label'] ?></span>
    </a>
    <?php endforeach; ?>
    <hr class="shi-sidebar-divider">
    <a href="<?= APP_URL ?>/logout.php" class="shi-sidebar-link text-danger">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </nav>
</aside>
