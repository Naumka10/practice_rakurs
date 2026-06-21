<?php include __DIR__ . '/config/connect.php'; ?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Новости — Веб-студия</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav">
  <div class="container">
    <a class="navbar-brand" href="/alinapp/index.php">Веб-студия</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="/alinapp/index.php">Главная</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/catalog.php">Каталог</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/contacts.php">Контакты</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/admin/login.php">Админ</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4 py-lg-5">
  <?php
  $id = (int)($_GET['id'] ?? 0);

  if ($id > 0) {
      $stmt = $mysqli->prepare("SELECT * FROM news WHERE id = ? AND is_active = 1 LIMIT 1");
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $news = $stmt->get_result()->fetch_assoc();

      if ($news):
  ?>
        <article class="contact-surface">
          <p class="eyebrow mb-2"><?php echo htmlspecialchars(date('d.m.Y', strtotime($news['published_at']))); ?></p>
          <h1 class="h2 mb-4"><?php echo htmlspecialchars($news['title']); ?></h1>
          <?php if (!empty($news['image'])): ?>
            <img src="uploads/<?php echo htmlspecialchars($news['image']); ?>" class="img-fluid rounded-4 mb-4" alt="<?php echo htmlspecialchars($news['title']); ?>">
          <?php endif; ?>
          <p class="lead"><?php echo htmlspecialchars($news['excerpt']); ?></p>
          <div class="news-content">
            <p><?php echo nl2br(htmlspecialchars($news['content'])); ?></p>
          </div>
          <a href="index.php" class="btn btn-outline-secondary mt-3">Назад на главную</a>
        </article>
  <?php
          else:
  ?>
        <div class="alert alert-warning">Новость не найдена или скрыта.</div>
  <?php
      endif;
  } else {
      $list = $mysqli->query("SELECT * FROM news WHERE is_active = 1 ORDER BY published_at DESC, id DESC");
  ?>
      <div class="section-title mb-4">
        <div>
          <p class="eyebrow mb-1">Новости</p>
          <h1 class="h3 mb-0">Все новости</h1>
        </div>
      </div>
      <div class="row g-4">
        <?php while ($news = $list->fetch_assoc()): ?>
          <div class="col-12 col-md-6 col-xl-4">
            <article class="card h-100 service-card">
              <?php if (!empty($news['image'])): ?>
                <img src="uploads/<?php echo htmlspecialchars($news['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($news['title']); ?>">
              <?php else: ?>
                <div class="placeholder-img"></div>
              <?php endif; ?>
              <div class="card-body">
                <p class="eyebrow mb-2"><?php echo htmlspecialchars(date('d.m.Y', strtotime($news['published_at']))); ?></p>
                <h2 class="h5"><?php echo htmlspecialchars($news['title']); ?></h2>
                <p class="card-text"><?php echo htmlspecialchars($news['excerpt']); ?></p>
                <a class="btn btn-sm btn-primary" href="news.php?id=<?php echo (int)$news['id']; ?>">Читать далее</a>
              </div>
            </article>
          </div>
        <?php endwhile; ?>
      </div>
  <?php } ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>