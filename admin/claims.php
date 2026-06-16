<?php
// admin/claims.php — fixed action link to use numeric id
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();

$filter = $_GET['filter'] ?? '';
$where  = '';
$params = [];
if ($filter) {
    $where  = 'WHERE c.status = ?';
    $params = [$filter];
}

$stmt = $pdo->prepare("
    SELECT c.id, c.claim_id, c.patient_name, c.claim_amount, c.status, c.submission_date,
           fs.score, fs.risk_level,
           h.hospital_name
    FROM claims c
    LEFT JOIN fraud_scores fs ON fs.claim_id = c.id
    LEFT JOIN hospitals h ON h.id = c.hospital_id
    $where
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$claims = $stmt->fetchAll();

$pageTitle = 'All Claims';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

function statusBadge(string $s): string {
    $m = [
        'submitted'      => 'badge-status-submitted',
        'under_review'   => 'badge-status-under_review',
        'approved'       => 'badge-status-approved',
        'rejected'       => 'badge-status-rejected',
        'info_requested' => 'badge-status-info_requested',
    ];
    return '<span class="badge ' . ($m[$s] ?? 'bg-secondary') . '">' . ucfirst(str_replace('_', ' ', $s)) . '</span>';
}
?>
<main class="shi-main">
  <div class="shi-page-header d-flex justify-content-between align-items-center">
    <div>
      <h1><i class="bi bi-file-earmark-medical me-2"></i>All Claims</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
          <li class="breadcrumb-item active">Claims</li>
        </ol>
      </nav>
    </div>
  </div>

  <!-- Filter Pills -->
  <ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link <?= !$filter ? 'active' : '' ?>" href="claims.php">All</a></li>
    <li class="nav-item"><a class="nav-link <?= $filter === 'submitted'      ? 'active' : '' ?>" href="claims.php?filter=submitted">Submitted</a></li>
    <li class="nav-item"><a class="nav-link <?= $filter === 'under_review'   ? 'active' : '' ?>" href="claims.php?filter=under_review">Under Review</a></li>
    <li class="nav-item"><a class="nav-link <?= $filter === 'approved'       ? 'active' : '' ?>" href="claims.php?filter=approved">Approved</a></li>
    <li class="nav-item"><a class="nav-link <?= $filter === 'rejected'       ? 'active' : '' ?>" href="claims.php?filter=rejected">Rejected</a></li>
  </ul>

  <div class="shi-card">
    <div class="shi-card-header">
      <h5>Claims (<?= count($claims) ?>)</h5>
      <div class="input-group shi-search">
        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search claims…">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead>
          <tr>
            <th>Claim ID</th><th>Patient</th><th>Hospital</th>
            <th>Amount</th><th>Status</th><th>Risk</th><th>Score</th><th>Date</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($claims as $c): ?>
          <tr class="<?= $c['risk_level'] === 'high' ? 'table-danger' : '' ?>">
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name'] ?? '—') ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td><?= statusBadge($c['status']) ?></td>
            <td>
              <?php if ($c['risk_level']): ?>
                <span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= $c['score'] ?? '—' ?></td>
            <td><small><?= $c['submission_date'] ?></small></td>
            <td>
              <a href="claim_detail.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$claims): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">No claims found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
