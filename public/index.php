<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

if (isset($_GET['logout'])) {
  logout_user();
  header('Location: index.php'); exit;
}

if (!empty($_SESSION['user_id'])) {
  switch ($_SESSION['role']) {
    case 'admin': header('Location: admin_dashboard.php'); exit;
    case 'lawyer': header('Location: lawyer_dashboard.php'); exit;
    case 'paralegal': header('Location: paralegal_dashboard.php'); exit;
    case 'client':header('Location: client_dashboard.php'); exit;
    default: header('Location: index.php'); exit;
  }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
  $password = $_POST['password'] ?? '';
  if (!$email) $error = 'Enter valid email.';
  elseif (login_user($email, $password)) {
    switch ($_SESSION['role']) {
      case 'admin': header('Location: admin_dashboard.php'); break;
      case 'lawyer': header('Location: lawyer_dashboard.php'); break;
      case 'paralegal': header('Location: paralegal_dashboard.php'); break;
      case  'client' : header('Location: client_dashboard.php'); break;
      default: header('Location: index.php'); break;
    }
    exit;
  } else $error = 'Invalid credentials.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= SITE_NAME ?> — Login</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/main.css" rel="stylesheet">
</head>
<body class="auth-body">
  <div class="auth-card text-center">
    <h3 class="auth-title mb-3"><?= SITE_NAME ?></h3>
    <p class="auth-subtitle mb-4">Sign in to your account</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <div class="mb-3 text-start">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="mb-3 text-start">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-100">Login</button>
    </form>
    <p class="mt-3"><a href="register.php" class="text-decoration-none">Register as Client</a></p>
  </div>
</body>
</html>
