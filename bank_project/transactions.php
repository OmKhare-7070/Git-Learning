<?php
require_once __DIR__ . '/config.php';
require_user();

$userId = (int)$_SESSION['user_id'];
$account = get_account_by_user($mysqli, $userId);
if (!$account) {
    set_flash('danger', 'Account not found.');
    header('Location: dashboard.php');
    exit;
}

$transactions = [];
$stmt = $mysqli->prepare('SELECT id, type, amount, date FROM transactions WHERE acc_no = ? ORDER BY date DESC, id DESC');
$stmt->bind_param('i', $account['acc_no']);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transactions - MyBank</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">MyBank</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="deposit.php">Deposit</a></li>
        <li class="nav-item"><a class="nav-link" href="withdraw.php">Withdraw</a></li>
        <li class="nav-item"><a class="nav-link active" href="transactions.php">Transactions</a></li>
      </ul>
      <div class="d-flex">
        <a href="login.php?action=logout" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container py-4">
  <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>">
      <?php echo h($flash['message']); ?>
    </div>
  <?php endif; ?>

  <div class="card p-3">
    <div class="d-flex justify-content-between align-items-center">
      <h1 class="h5 mb-0">Transaction history</h1>
      <span class="text-muted">Account #<?php echo h((string)$account['acc_no']); ?></span>
    </div>
    <div class="table-responsive mt-3">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Type</th>
            <th class="text-end">Amount ($)</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="4" class="text-center text-muted">No transactions yet.</td></tr>
        <?php else: ?>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td><?php echo h((string)$t['id']); ?></td>
              <td><?php echo h($t['date']); ?></td>
              <td>
                <?php if ($t['type'] === 'deposit'): ?>
                  <span class="badge bg-success">Deposit</span>
                <?php else: ?>
                  <span class="badge bg-danger">Withdraw</span>
                <?php endif; ?>
              </td>
              <td class="text-end"><?php echo h(format_money((float)$t['amount'])); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
