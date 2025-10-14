<?php
require_once __DIR__ . '/config.php';
require_admin();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    if ($action && $userId > 0) {
        $targetUser = get_user_by_id($mysqli, $userId);
        if (!$targetUser) {
            set_flash('danger', 'User not found.');
            header('Location: admin_dashboard.php');
            exit;
        }
        if ($targetUser['role'] === 'admin') {
            set_flash('danger', 'Cannot perform this action on admin.');
            header('Location: admin_dashboard.php');
            exit;
        }

        if ($action === 'delete_user') {
            $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'User deleted successfully.');
            header('Location: admin_dashboard.php');
            exit;
        } elseif ($action === 'reset_balance') {
            $mysqli->begin_transaction();
            try {
                // Lock account and get current balance
                $stmt = $mysqli->prepare('SELECT acc_no, balance FROM accounts WHERE user_id = ? FOR UPDATE');
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                $acc = $res->fetch_assoc();
                $stmt->close();

                if (!$acc) {
                    throw new Exception('Account not found.');
                }

                $oldBalance = (float)$acc['balance'];

                $stmt2 = $mysqli->prepare('UPDATE accounts SET balance = 0.00 WHERE acc_no = ?');
                $stmt2->bind_param('i', $acc['acc_no']);
                $stmt2->execute();
                $stmt2->close();

                if ($oldBalance > 0) {
                    $stmt3 = $mysqli->prepare('INSERT INTO transactions (acc_no, type, amount) VALUES (?, "withdraw", ?)');
                    $stmt3->bind_param('id', $acc['acc_no'], $oldBalance);
                    $stmt3->execute();
                    $stmt3->close();
                }

                $mysqli->commit();
                set_flash('success', 'Balance reset to $0.00.');
            } catch (Throwable $e) {
                $mysqli->rollback();
                set_flash('danger', 'Failed to reset balance.');
            }
            header('Location: admin_dashboard.php');
            exit;
        }
    }
}

// Users with balances
$users = [];
$query = 'SELECT u.id, u.name, u.email, u.role, a.acc_no, a.balance
          FROM users u
          LEFT JOIN accounts a ON a.user_id = u.id
          ORDER BY u.role DESC, u.id ASC';
$res = $mysqli->query($query);
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}

// All transactions with user info
$allTxns = [];
$query2 = 'SELECT t.id, t.acc_no, u.name, u.email, t.type, t.amount, t.date
           FROM transactions t
           JOIN accounts a ON a.acc_no = t.acc_no
           JOIN users u ON u.id = a.user_id
           ORDER BY t.date DESC, t.id DESC';
$res2 = $mysqli->query($query2);
while ($row = $res2->fetch_assoc()) {
    $allTxns[] = $row;
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard - MyBank</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="admin_dashboard.php">MyBank Admin</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link active" href="admin_dashboard.php">Dashboard</a></li>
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
    <div class="col-lg-6">
      <div class="card p-3">
        <h2 class="h5">Users and balances</h2>
        <div class="table-responsive mt-2">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Acc #</th>
                <th class="text-end">Balance ($)</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
              <tr>
                <td><?php echo h((string)$u['id']); ?></td>
                <td><?php echo h($u['name']); ?></td>
                <td><?php echo h($u['email']); ?></td>
                <td><span class="badge bg-<?php echo $u['role']==='admin'?'secondary':'primary'; ?>"><?php echo h($u['role']); ?></span></td>
                <td><?php echo h((string)($u['acc_no'] ?? '')); ?></td>
                <td class="text-end"><?php echo h(format_money((float)($u['balance'] ?? 0))); ?></td>
                <td class="text-end">
                  <?php if ($u['role'] !== 'admin'): ?>
                    <form method="post" action="" class="d-inline">
                      <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                      <input type="hidden" name="action" value="reset_balance">
                      <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Reset balance to $0.00?');">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                      </button>
                    </form>
                    <form method="post" action="" class="d-inline ms-1">
                      <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                      <input type="hidden" name="action" value="delete_user">
                      <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this user and all related data?');">
                        <i class="bi bi-trash"></i> Delete
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card p-3">
        <h2 class="h5">All transactions</h2>
        <div class="table-responsive mt-2" style="max-height: 520px; overflow:auto;">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Date</th>
                <th>User</th>
                <th>Email</th>
                <th>Acc #</th>
                <th>Type</th>
                <th class="text-end">Amount ($)</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($allTxns)): ?>
                <tr><td colspan="7" class="text-center text-muted">No transactions yet.</td></tr>
              <?php else: ?>
                <?php foreach ($allTxns as $t): ?>
                  <tr>
                    <td><?php echo h((string)$t['id']); ?></td>
                    <td><?php echo h($t['date']); ?></td>
                    <td><?php echo h($t['name']); ?></td>
                    <td><?php echo h($t['email']); ?></td>
                    <td><?php echo h((string)$t['acc_no']); ?></td>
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
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
