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

$amountValue = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amountValue = trim($_POST['amount'] ?? '');
    $amount = (float)$amountValue;

    if ($amount <= 0) {
        set_flash('danger', 'Enter a valid amount greater than zero.');
    } else {
        $mysqli->begin_transaction();
        try {
            // Lock account row
            $stmt = $mysqli->prepare('SELECT acc_no, balance FROM accounts WHERE user_id = ? FOR UPDATE');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();

            if (!$row) {
                throw new Exception('Account not found.');
            }

            if ($amount > (float)$row['balance']) {
                throw new Exception('Insufficient funds.');
            }

            $newBalance = (float)$row['balance'] - $amount;

            $stmt2 = $mysqli->prepare('UPDATE accounts SET balance = ? WHERE acc_no = ?');
            $stmt2->bind_param('di', $newBalance, $row['acc_no']);
            $stmt2->execute();
            $stmt2->close();

            $stmt3 = $mysqli->prepare('INSERT INTO transactions (acc_no, type, amount) VALUES (?, "withdraw", ?)');
            $stmt3->bind_param('id', $row['acc_no'], $amount);
            $stmt3->execute();
            $stmt3->close();

            $mysqli->commit();
            set_flash('success', 'Withdrawal successful.');
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $e) {
            $mysqli->rollback();
            $msg = $e->getMessage() === 'Insufficient funds.' ? $e->getMessage() : 'Transaction failed. Please try again.';
            set_flash('danger', $msg);
        }
    }
}
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Withdraw - MyBank</title>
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
        <li class="nav-item"><a class="nav-link active" href="withdraw.php">Withdraw</a></li>
        <li class="nav-item"><a class="nav-link" href="transactions.php">Transactions</a></li>
      </ul>
      <div class="d-flex">
        <a href="login.php?action=logout" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container py-4" style="max-width: 560px;">
  <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>">
      <?php echo h($flash['message']); ?>
    </div>
  <?php endif; ?>

  <div class="card p-4">
    <h1 class="h5 mb-3">Withdraw money</h1>
    <form method="post" action="">
      <div class="mb-3">
        <label class="form-label">Amount</label>
        <div class="input-group">
          <span class="input-group-text">$</span>
          <input type="number" step="0.01" min="0.01" class="form-control" name="amount" value="<?php echo h($amountValue); ?>" required>
        </div>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-dash-circle"></i> Withdraw</button>
        <a href="dashboard.php" class="btn btn-outline-secondary">Back to dashboard</a>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
