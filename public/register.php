<?php
// public/register.php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/auth.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $role = 'client';
    if (!empty($_SESSION['role']) && $_SESSION['role']==='admin' && isset($_POST['role'])) {
        $role = in_array($_POST['role'], ['admin','lawyer','paralegal','staff','client']) ? $_POST['role'] : 'client';
    }
    if (!$name) $errors[] = 'Name is required.';
    if (!$email) $errors[] = 'Valid email required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt2 = $pdo->prepare("INSERT INTO users (role,name,email,phone,password_hash) VALUES (?,?,?,?,?)");
            $stmt2->execute([$role,$name,$email,$phone,$hash]);
            log_action($_SESSION['user_id'] ?? null, 'create_user', "Created user $email role $role");
            flash_set('success','Registration successful.');
            if (!empty($_SESSION['role']) && $_SESSION['role']==='admin') {
                header('Location: users.php'); exit;
            } else {
                header('Location: index.php'); exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= e(SITE_NAME) ?> — Register</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
</head>
<body class="auth-body">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="auth-card">
          <div class="text-center mb-4">
            <img class="auth-logo" src="assets/img/logo.png" alt="">
            <h3 class="auth-title"><?= e(SITE_NAME) ?></h3>
            <p class="auth-subtitle">Create an account</p>
          </div>
          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><ul><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3"><label>Full Name</label><input name="name" class="form-control" value="<?= e($_POST['name'] ?? '') ?>" required></div>
            <div class="mb-3"><label>Email</label><input name="email" type="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required></div>
            <div class="mb-3"><label>Phone</label><input name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>"></div>
            <?php if (!empty($_SESSION['role']) && $_SESSION['role']==='admin'): ?>
              <div class="mb-3">
                <label>Role</label>
                <select name="role" class="form-select">
                  <option value="client">Client</option>
                  <option value="lawyer">Lawyer</option>
                  <option value="paralegal">Paralegal</option>
                  <option value="staff">Staff</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
            <?php endif; ?>
            <div class="mb-3"><label>Password</label><input name="password" type="password" class="form-control" required></div>
            <div class="mb-3"><label>Confirm Password</label><input name="confirm" type="password" class="form-control" required></div>
            <div class="d-grid"><button class="btn btn-primary">Register</button></div>
          </form>
          <div class="mt-3 text-center"><a href="index.php">Back to login</a></div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
