<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_requests()) {
    header('Location: index.php');
    exit;
}

$query = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? 'all');

$where = [];
if ($query !== '') {
  $safeQuery = $mysqli->real_escape_string($query);
  $where[] = "(full_name LIKE '%{$safeQuery}%' OR phone LIKE '%{$safeQuery}%' OR topic LIKE '%{$safeQuery}%')";
}
if ($status !== 'all') {
  $allowedStatuses = ['new', 'in_progress', 'done', 'closed'];
  if (in_array($status, $allowedStatuses, true)) {
    $safeStatus = $mysqli->real_escape_string($status);
    $where[] = "status = '{$safeStatus}'";
  }
}

$sql = 'SELECT * FROM requests';
if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';

$requests = $mysqli->query($sql);
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админ — заявки</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h3 mb-1">Заявки</h1>
      <p class="text-muted mb-0">Менеджер обрабатывает обращения пользователей и меняет статусы.</p>
    </div>
    <a class="btn btn-outline-secondary" href="index.php">Назад</a>
  </div>

  <form class="card card-body shadow-sm mb-4" method="get">
    <div class="row g-3 align-items-end">
      <div class="col-12 col-md-6">
        <label class="form-label">Поиск</label>
        <input class="form-control" type="search" name="q" value="<?php echo h($query); ?>" placeholder="Имя, телефон или тема">
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label">Статус</label>
        <select class="form-select" name="status">
          <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Все</option>
          <option value="new" <?php echo $status === 'new' ? 'selected' : ''; ?>>Новые</option>
          <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>В работе</option>
          <option value="done" <?php echo $status === 'done' ? 'selected' : ''; ?>>Выполненные</option>
          <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Закрытые</option>
        </select>
      </div>
      <div class="col-12 col-md-2">
        <button class="btn btn-primary w-100">Фильтр</button>
      </div>
    </div>
  </form>

  <div class="table-responsive admin-table">
    <table class="table table-striped align-middle">
      <thead><tr><th>#</th><th>Имя</th><th>Тема</th><th>Телефон</th><th>Статус</th><th>Дата</th><th>Действия</th></tr></thead>
      <tbody>
      <?php while ($request = $requests->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$request['id']; ?></td>
          <td><?php echo h($request['full_name']); ?></td>
          <td><?php echo h($request['topic']); ?></td>
          <td><?php echo h($request['phone']); ?></td>
          <td><?php echo h($request['status']); ?></td>
          <td><?php echo h(date('d.m.Y H:i', strtotime($request['created_at']))); ?></td>
          <td>
            <a class="btn btn-sm btn-primary" href="request_edit.php?id=<?php echo (int)$request['id']; ?>">Открыть</a>
            <?php if ($request['status'] === 'new'): ?><span class="badge text-bg-danger ms-1">Новая</span><?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>