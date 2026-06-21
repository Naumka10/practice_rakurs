<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_news()) {
    header('Location: index.php');
    exit;
}

$newsRes = $mysqli->query("SELECT * FROM news ORDER BY published_at DESC, id DESC");
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админ — новости</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h3 mb-1">Новости</h1>
      <p class="text-muted mb-0">Добавляйте новости, которые выводятся на главной странице.</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="news_add.php">Добавить новость</a>
      <a class="btn btn-outline-secondary" href="index.php">Назад</a>
    </div>
  </div>

  <div class="table-responsive admin-table">
    <table class="table table-striped align-middle">
      <thead><tr><th>ID</th><th>Заголовок</th><th>Статус</th><th>Дата</th><th>Действия</th></tr></thead>
      <tbody>
      <?php while ($row = $newsRes->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$row['id']; ?></td>
          <td><?php echo h($row['title']); ?></td>
          <td><?php echo $row['is_active'] ? 'Показана' : 'Скрыта'; ?></td>
          <td><?php echo h(date('d.m.Y', strtotime($row['published_at']))); ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-warning" href="news_edit.php?id=<?php echo (int)$row['id']; ?>">Ред.</a>
            <a class="btn btn-sm btn-danger" href="news_delete.php?id=<?php echo (int)$row['id']; ?>" onclick="return confirm('Удалить новость?')">Удал.</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>