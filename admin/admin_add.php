<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_admins()) {
    header('Location: index.php');
    exit;
}

$error = '';
$roleOptions = allowed_role_keys_for_current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $roleKey = (string)($_POST['role_key'] ?? '');

    if ($username === '' || $password === '' || $roleKey === '') {
        $error = 'Заполните все поля.';
    } elseif (!isset($roleOptions[$roleKey])) {
        $error = 'Нельзя назначить эту роль.';
    } else {
        $stmt = $mysqli->prepare("SELECT id FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $error = 'Такой логин уже существует.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insertUser = $mysqli->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)");
            $insertUser->bind_param('ss', $username, $hash);
            $insertUser->execute();
            $newId = $insertUser->insert_id;

            $insertRole = $mysqli->prepare("INSERT INTO admin_roles (user_id, role_key) VALUES (?, ?)");
            $insertRole->bind_param('is', $newId, $roleKey);
            $insertRole->execute();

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
  <title>Добавить администратора</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Добавить администратора</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
  <form method="post" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input class="form-control" name="username" required maxlength="100" value="<?php echo h((string)($_POST['username'] ?? '')); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Пароль</label>
      <input type="password" class="form-control" name="password" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Роль</label>
      <select class="form-select" name="role_key" required>
        <option value="">Выберите роль</option>
        <?php foreach ($roleOptions as $key => $label): ?>
          <option value="<?php echo h($key); ?>" <?php echo (($_POST['role_key'] ?? '') === $key) ? 'selected' : ''; ?>><?php echo h($label); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Создать</button>
      <a href="admins.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>
</body>
</html>