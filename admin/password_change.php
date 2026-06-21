<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

$admin = current_admin();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($newPassword === '' || $confirmPassword === '') {
        $error = 'Заполните новый пароль.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Пароли не совпадают.';
    } elseif (!password_verify($currentPassword, $admin['password_hash'])) {
        $error = 'Текущий пароль указан неверно.';
    } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
        $stmt->bind_param('si', $hash, $admin['id']);
        $stmt->execute();
        $success = 'Пароль изменён.';
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Смена пароля</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Смена пароля</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
  <?php if ($success !== ''): ?><div class="alert alert-success"><?php echo h($success); ?></div><?php endif; ?>
  <form method="post" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Текущий пароль</label>
      <input type="password" class="form-control" name="current_password" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Новый пароль</label>
      <input type="password" class="form-control" name="new_password" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Повторите новый пароль</label>
      <input type="password" class="form-control" name="confirm_password" required>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="index.php" class="btn btn-secondary">Назад</a>
    </div>
  </form>
</div>
</body>
</html>