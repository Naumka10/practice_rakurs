<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_admins()) {
    header('Location: index.php');
    exit;
}

$admin = current_admin();

$stmt = $mysqli->query("SELECT u.id, u.username, COALESCE(r.role_key, 'main_admin') AS role_key, u.created_at FROM admin_users u LEFT JOIN admin_roles r ON r.user_id = u.id ORDER BY u.id ASC");
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админ — пользователи</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h3 mb-1">Администраторы</h1>
      <p class="text-muted mb-0">Можно создавать только админов ниже собственного уровня.</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="admin_add.php">Добавить админа</a>
      <a class="btn btn-outline-secondary" href="index.php">Назад</a>
    </div>
  </div>

  <div class="table-responsive admin-table mb-4">
    <table class="table table-striped align-middle">
      <thead><tr><th>ID</th><th>Логин</th><th>Роль</th><th>Создан</th><th>Действия</th></tr></thead>
      <tbody>
      <?php while ($row = $stmt->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$row['id']; ?></td>
          <td><?php echo h($row['username']); ?></td>
          <td><?php echo h(admin_label($row['role_key'])); ?></td>
          <td><?php echo h($row['created_at']); ?></td>
          <td class="text-nowrap">
            <?php if ((int)$row['id'] !== (int)$admin['id']): ?>
              <a class="btn btn-sm btn-warning" href="admin_edit.php?id=<?php echo (int)$row['id']; ?>">Ред.</a>
              <?php if (admin_level($row['role_key']) < admin_level($admin['role_key'])): ?>
                <a class="btn btn-sm btn-danger" href="admin_delete.php?id=<?php echo (int)$row['id']; ?>" onclick="return confirm('Удалить администратора?')">Удал.</a>
              <?php endif; ?>
            <?php else: ?>
              <span class="text-muted small">Текущий аккаунт</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>