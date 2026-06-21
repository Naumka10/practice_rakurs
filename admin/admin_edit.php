<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_admins()) {
    header('Location: index.php');
    exit;
}

$admin = current_admin();
$roleOptions = allowed_role_keys_for_current_admin();
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0 || $id === (int)$admin['id']) {
    header('Location: admins.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT u.id, u.username, COALESCE(r.role_key, 'main_admin') AS role_key FROM admin_users u LEFT JOIN admin_roles r ON r.user_id = u.id WHERE u.id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || admin_level($row['role_key']) >= admin_level($admin['role_key'])) {
    header('Location: admins.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $roleKey = (string)($_POST['role_key'] ?? '');

    if ($username === '' || $roleKey === '') {
        $error = 'Логин и роль обязательны.';
    } elseif (!isset($roleOptions[$roleKey])) {
        $error = 'Нельзя назначить эту роль.';
    } else {
        $check = $mysqli->prepare("SELECT id FROM admin_users WHERE username = ? AND id <> ? LIMIT 1");
        $check->bind_param('si', $username, $id);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = 'Такой логин уже существует.';
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $mysqli->prepare("UPDATE admin_users SET username = ?, password_hash = ? WHERE id = ?");
                $update->bind_param('ssi', $username, $hash, $id);
            } else {
                $update = $mysqli->prepare("UPDATE admin_users SET username = ? WHERE id = ?");
                $update->bind_param('si', $username, $id);
            }
            $update->execute();

            $roleStmt = $mysqli->prepare("INSERT INTO admin_roles (user_id, role_key) VALUES (?, ?) ON DUPLICATE KEY UPDATE role_key = VALUES(role_key)");
            $roleStmt->bind_param('is', $id, $roleKey);
            $roleStmt->execute();

            header('Location: admins.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Редактировать администратора</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Редактировать администратора</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
  <form method="post" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input class="form-control" name="username" required maxlength="100" value="<?php echo h((string)($_POST['username'] ?? $row['username'])); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Новый пароль</label>
      <input type="password" class="form-control" name="password" placeholder="Оставьте пустым, чтобы не менять">
    </div>
    <div class="mb-3">
      <label class="form-label">Роль</label>
      <select class="form-select" name="role_key" required>
        <?php foreach ($roleOptions as $key => $label): ?>
          <option value="<?php echo h($key); ?>" <?php echo (($_POST['role_key'] ?? $row['role_key']) === $key) ? 'selected' : ''; ?>><?php echo h($label); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="admins.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>
</body>
</html>