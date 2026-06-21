<?php
require_once __DIR__ . '/bootstrap.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

  if (!login_rate_limit_allowed()) {
    $error = login_rate_limit_message();
  } else {
    $stmt = $mysqli->prepare("SELECT u.id, u.username, u.password_hash, COALESCE(r.role_key, 'main_admin') AS role_key FROM admin_users u LEFT JOIN admin_roles r ON r.user_id = u.id WHERE u.username = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {
      login_rate_limit_reset();
      session_regenerate_id(true);
      $_SESSION['admin_id'] = (int)$user['id'];
      $_SESSION['admin_username'] = $user['username'];
      $_SESSION['admin_role'] = $user['role_key'];
      header('Location: ' . default_dashboard_for_role($user['role_key']));
      exit;
    }

    login_rate_limit_fail();
    $error = 'Неверный логин или пароль.';
  }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Вход в админ-панель</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="auth-page">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card shadow-sm auth-card">
          <div class="card-body p-4 p-md-5">
            <h1 class="h3 mb-2">Вход в админ-панель</h1>
            <p class="text-muted mb-4">Используйте учётную запись администратора для управления каталогом, новостями, заявками и пользователями.</p>
            <?php if ($error !== ''): ?>
              <div class="alert alert-danger"><?php echo h($error); ?></div>
            <?php endif; ?>
            <form method="post" novalidate>
              <?php echo csrf_field(); ?>
              <div class="mb-3">
                <label class="form-label">Логин</label>
                <input class="form-control" name="username" required autocomplete="username" value="<?php echo h((string)($_POST['username'] ?? '')); ?>">
              </div>
              <div class="mb-4">
                <label class="form-label">Пароль</label>
                <input type="password" class="form-control" name="password" required autocomplete="current-password">
              </div>
              <button class="btn btn-primary w-100">Войти</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>