<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

$admin = current_admin();
$roleLabel = $admin ? admin_label($admin['role_key']) : 'Администратор';

$res = $mysqli->query("SELECT * FROM projects ORDER BY id DESC");
$newsRes = $mysqli->query("SELECT * FROM news ORDER BY published_at DESC, id DESC LIMIT 4");
$requestsRes = $mysqli->query("SELECT * FROM requests ORDER BY created_at DESC LIMIT 4");
$newRequestsCount = 0;
$canServices = can_manage_services();
$canNews = can_manage_news();
$canAdmins = can_manage_admins();
$canRequests = can_manage_requests();
if ($canRequests) {
  $countRes = $mysqli->query("SELECT COUNT(*) AS total FROM requests WHERE status = 'new'");
  $newRequestsCount = (int)($countRes->fetch_assoc()['total'] ?? 0);
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админ — услуги</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="h3 mb-1">Администрирование</h1>
      <p class="text-muted mb-0"><?php echo h($roleLabel); ?>: доступны только разрешённые разделы.</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="index.php">Обновить</a>
      <a class="btn btn-outline-primary" href="password_change.php">Сменить пароль</a>
      <a class="btn btn-outline-danger" href="logout.php">Выйти</a>
    </div>
  </div>

  <?php if ($canRequests && $newRequestsCount > 0): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>Есть новые заявки: <?php echo (int)$newRequestsCount; ?></div>
      <a class="btn btn-sm btn-warning" href="requests.php">Перейти к обработке</a>
    </div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <?php if ($canServices): ?>
      <div class="col-12 col-md-4">
        <div class="card card-body shadow-sm h-100">
          <h2 class="h5">Портфолио</h2>
          <p class="text-muted small mb-3">Проекты, скриншоты, технологии и даты создания.</p>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-primary btn-sm" href="add.php">Добавить проект</a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canNews): ?>
      <div class="col-12 col-md-4">
        <div class="card card-body shadow-sm h-100">
          <h2 class="h5">Новости</h2>
          <p class="text-muted small mb-3">Публикации, баннеры и блок новостей на главной.</p>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-primary btn-sm" href="news.php">Управлять новостями</a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canAdmins): ?>
      <div class="col-12 col-md-4">
        <div class="card card-body shadow-sm h-100">
          <h2 class="h5">Администраторы</h2>
          <p class="text-muted small mb-3">Назначение ролей и управление пользователями.</p>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-dark btn-sm" href="admins.php">Открыть админов</a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canRequests): ?>
      <div class="col-12 col-md-4">
        <div class="card card-body shadow-sm h-100">
          <h2 class="h5">Заявки</h2>
          <p class="text-muted small mb-3">Обработка обращений клиентов и смена статусов.</p>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-success btn-sm" href="requests.php">Открыть заявки</a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="col-12 col-md-4">
      <div class="card card-body shadow-sm h-100">
        <h2 class="h5">Профиль</h2>
        <p class="text-muted small mb-3">Смена пароля текущего администратора.</p>
        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-outline-primary btn-sm" href="password_change.php">Сменить пароль</a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <?php if ($canServices): ?>
    <div class="col-12 col-xl-7">
      <div class="table-responsive admin-table">
        <table class="table table-striped align-middle">
          <thead><tr><th>#</th><th>Название</th><th>Технологии</th><th>Дата проекта</th><th>Выделенный</th><th>Скриншот</th><th>Действия</th></tr></thead>
          <tbody>
          <?php while ($r = $res->fetch_assoc()): ?>
            <tr>
              <td><?php echo (int) $r['id']; ?></td>
              <td><strong><?php echo htmlspecialchars($r['title']); ?></strong></td>
              <td><span class="small text-muted"><?php echo htmlspecialchars($r['technologies']); ?></span></td>
              <td><?php echo htmlspecialchars(date('d.m.Y', strtotime($r['project_date']))); ?></td>
              <td>
                <?php if ($r['is_featured']): ?>
                  <span class="badge bg-success">Выделенный</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Нет</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($r['image'])): ?>
                  <img src="../uploads/<?php echo htmlspecialchars($r['image']); ?>" alt="" style="max-height: 40px; border-radius: 4px;">
                <?php else: ?>
                  <span class="text-muted small">Нет</span>
                <?php endif; ?>
              </td>
              <td class="text-nowrap">
                <?php if ($canServices): ?>
                  <a class="btn btn-sm btn-warning" href="edit.php?id=<?php echo (int) $r['id']; ?>">Ред.</a>
                  <a class="btn btn-sm btn-danger" href="delete.php?id=<?php echo (int) $r['id']; ?>" onclick="return confirm('Удалить проект?')">Удал.</a>
                <?php else: ?>
                  <span class="text-muted small">Нет прав</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <div class="col-12 <?php echo $canServices ? 'col-xl-5' : ''; ?>">
      <div class="card card-body shadow-sm mb-4">
        <h2 class="h5 mb-3">Последние новости</h2>
        <?php while ($news = $newsRes->fetch_assoc()): ?>
          <article class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between gap-2">
              <strong><?php echo h($news['title']); ?></strong>
              <small class="text-muted"><?php echo h(date('d.m.Y', strtotime($news['published_at']))); ?></small>
            </div>
            <p class="text-muted mb-2"><?php echo h($news['excerpt']); ?></p>
            <div class="d-flex gap-2 flex-wrap">
              <?php if ($canNews): ?><a class="btn btn-sm btn-outline-primary" href="news_edit.php?id=<?php echo (int)$news['id']; ?>">Редактировать</a><?php endif; ?>
              <a class="btn btn-sm btn-outline-secondary" href="/alinapp/news.php?id=<?php echo (int)$news['id']; ?>">Просмотр</a>
            </div>
          </article>
        <?php endwhile; ?>
      </div>

      <?php if ($canRequests): ?>
      <div class="card card-body shadow-sm">
        <h2 class="h5 mb-3">Последние заявки</h2>
        <?php while ($request = $requestsRes->fetch_assoc()): ?>
          <article class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between gap-2 flex-wrap">
              <strong><?php echo h($request['full_name']); ?></strong>
              <small class="text-muted"><?php echo h(date('d.m.Y H:i', strtotime($request['created_at']))); ?></small>
            </div>
            <p class="mb-1 text-muted"><?php echo h($request['topic']); ?></p>
            <p class="mb-2 small text-muted"><?php echo h($request['status']); ?></p>
            <a class="btn btn-sm btn-outline-success" href="requests.php?id=<?php echo (int)$request['id']; ?>">Открыть заявку</a>
          </article>
        <?php endwhile; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>