<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_news()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $excerpt = trim((string)($_POST['excerpt'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($title === '' || $excerpt === '' || $content === '') {
        $error = 'Заполните все обязательные поля.';
    } else {
        [$image, $uploadError] = save_news_image($_FILES['image'] ?? null);
        if ($uploadError !== '') {
            $error = $uploadError;
        } else {
            $stmt = $mysqli->prepare("INSERT INTO news (title, excerpt, content, image, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssi', $title, $excerpt, $content, $image, $isActive);
            $stmt->execute();
            header('Location: news.php');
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
  <title>Добавить новость</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Добавить новость</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Заголовок</label>
      <input class="form-control" name="title" required maxlength="255" value="<?php echo h((string)($_POST['title'] ?? '')); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Краткий анонс</label>
      <input class="form-control" name="excerpt" required maxlength="500" value="<?php echo h((string)($_POST['excerpt'] ?? '')); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Текст новости</label>
      <textarea class="form-control" name="content" rows="6" required><?php echo h((string)($_POST['content'] ?? '')); ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Изображение</label>
      <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
      <label class="form-check-label" for="is_active">Показывать на сайте</label>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="news.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>
</body>
</html>