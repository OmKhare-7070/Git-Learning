<?php
require_once __DIR__ . '/config.php';
require_user();

$userId = (int)$_SESSION['user_id'];
$userName = $_SESSION['name'] ?? '';

$account = get_account_by_user($mysqli, $userId);
if (!$account) {
    // Ensure account exists for a valid user
    $stmt = $mysqli->prepare('INSERT INTO accounts (user_id, balance) VALUES (?, 0.00)');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
    $account = get_account_by_user($mysqli, $userId);
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - MyBank</title>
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
        <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="deposit.php">Deposit</a></li>
        <li class="nav-item"><a class="nav-link" href="withdraw.php">Withdraw</a></li>
        <li class="nav-item"><a class="nav-link" href="transactions.php">Transactions</a></li>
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

  <div class="row g-4">
    <div class="col-md-6">
      <div class="card p-4 h-100">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted">Welcome</div>
            <h2 class="h4 mb-0"><?php echo h($userName); ?></h2>
          </div>
          <i class="bi bi-person-circle fs-1 text-primary"></i>
        </div>
        <hr>
        <div class="text-muted">Account number</div>
        <div class="h5 mb-3"><?php echo h((string)$account['acc_no']); ?></div>
        <div class="text-muted">Current balance</div>
        <div class="balance-display text-success">$ <?php echo h(format_money((float)$account['balance'])); ?></div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card p-4 h-100">
        <h2 class="h5">Quick actions</h2>
        <div class="d-grid gap-2 mt-3">
          <a href="deposit.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Deposit money</a>
          <a href="withdraw.php" class="btn btn-outline-primary"><i class="bi bi-dash-circle"></i> Withdraw money</a>
          <a href="transactions.php" class="btn btn-outline-secondary"><i class="bi bi-clock-history"></i> View transactions</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
