<?php
require_once __DIR__ . '/config.php';

// Redirect logged in users
if (is_logged_in()) {
    if (is_admin()) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        set_flash('danger', 'All fields are required.');
    } else {
        $existing = get_user_by_email($mysqli, $email);
        if ($existing) {
            set_flash('danger', 'Email is already registered.');
        } else {
            $mysqli->begin_transaction();
            try {
                $stmt = $mysqli->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "user")');
                $stmt->bind_param('sss', $name, $email, $password);
                $stmt->execute();
                $newUserId = $stmt->insert_id;
                $stmt->close();

                $stmt2 = $mysqli->prepare('INSERT INTO accounts (user_id, balance) VALUES (?, 0.00)');
                $stmt2->bind_param('i', $newUserId);
                $stmt2->execute();
                $stmt2->close();

                $mysqli->commit();
                set_flash('success', 'Registration successful. Please login.');
                header('Location: login.php');
                exit;
            } catch (Throwable $e) {
                $mysqli->rollback();
                set_flash('danger', 'Registration failed. Please try again.');
            }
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
  <title>Register - Bank Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="#">MyBank</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>
      <div class="d-flex">
        <a href="login.php" class="btn btn-light btn-sm">Login</a>
      </div>
    </div>
  </div>
</nav>

<div class="container py-5" style="max-width: 560px;">
  <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>">
      <?php echo h($flash['message']); ?>
    </div>
  <?php endif; ?>

  <div class="card p-4">
    <h1 class="h4 mb-3">Create your account</h1>
    <form method="post" action="">
      <div class="mb-3">
        <label class="form-label">Full name</label>
        <input type="text" class="form-control" name="name" value="<?php echo h($name); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" name="email" value="<?php echo h($email); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus"></i> Register</button>
      </div>
    </form>
  </div>
  <footer class="text-center mt-4 small">&copy; <?php echo date('Y'); ?> MyBank</footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
