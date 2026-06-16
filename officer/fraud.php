<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin('officer');
require_once __DIR__ . '/../includes/db.php';
$pdo = db();
$fraudClaims=$pdo->query("SELECT c.id,c.claim_id,c.patient_name,c.claim_amount,c.status,c.submission_date,fs.*,h.hospital_name FROM claims c JOIN fraud_scores fs ON fs.claim_id=c.id LEFT JOIN hospitals h ON h.id=c.hospital_id ORDER BY fs.score DESC")->fetchAll();
$pageTitle='Fraud Analysis';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/sidebar.php';
?>
<main class="shi-main">
  <div class="shi-page-header"><h1><i class="bi bi-shield-check me-2"></i>Fraud Analysis</h1>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Fraud</li></ol></nav>
  </div>
  <div class="shi-card">
    <div class="shi-card-header"><h5>All Fraud Scores</h5>
      <div class="input-group shi-search"><input id="searchInput" class="form-control form-control-sm" placeholder="Search…"><span class="input-group-text"><i class="bi bi-search"></i></span></div>
    </div>
    <div class="table-responsive">
      <table class="table shi-table mb-0" id="mainTable">
        <thead><tr><th>Claim ID</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Score</th><th>Risk</th><th>Amount Flag</th><th>Freq Flag</th><th>Docs Flag</th><th>Dup Flag</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($fraudClaims as $c): ?>
          <tr <?= $c['risk_level']==='high'?'class="table-danger"':'' ?>>
            <td><strong><?= htmlspecialchars($c['claim_id']) ?></strong></td>
            <td><?= htmlspecialchars($c['patient_name']) ?></td>
            <td><?= htmlspecialchars($c['hospital_name']) ?></td>
            <td>PKR <?= number_format($c['claim_amount']) ?></td>
            <td>
              <div class="fraud-score-bar" style="width:80px;display:inline-block;vertical-align:middle"><div class="fraud-score-fill" data-score="<?= $c['score'] ?>"></div></div>
              <strong class="ms-2"><?= $c['score'] ?></strong>
            </td>
            <td><span class="badge badge-risk-<?= $c['risk_level'] ?>"><?= ucfirst($c['risk_level']) ?></span></td>
            <td class="text-center"><?= $c['score_amount_flag']?'<i class="bi bi-x-circle-fill text-danger"></i>':'<i class="bi bi-check-circle-fill text-success"></i>' ?></td>
            <td class="text-center"><?= $c['score_frequency_flag']?'<i class="bi bi-x-circle-fill text-danger"></i>':'<i class="bi bi-check-circle-fill text-success"></i>' ?></td>
            <td class="text-center"><?= $c['score_missing_docs_flag']?'<i class="bi bi-x-circle-fill text-danger"></i>':'<i class="bi bi-check-circle-fill text-success"></i>' ?></td>
            <td class="text-center"><?= $c['score_duplicate_flag']?'<i class="bi bi-x-circle-fill text-danger"></i>':'<i class="bi bi-check-circle-fill text-success"></i>' ?></td>
            <td><a href="review_claim.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">Review</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
