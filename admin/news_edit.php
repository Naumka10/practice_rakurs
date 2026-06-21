<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_news()) {
    header('Location: index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: news.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT * FROM news WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    header('Location: news.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $excerpt = trim((string)($_POST['excerpt'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $image = trim((string)($_POST['current_image'] ?? ''));

    if ($title === '' || $excerpt === '' || $content === '') {
        $error = 'Заполните все обязательные поля.';
    } else {
        [$newImage, $uploadError] = save_news_image($_FILES['image'] ?? null);
        if ($uploadError !== '') {
            $error = $uploadError;
        } else {
            if ($newImage !== '') {
                if ($image !== '') {
                    $oldPath = __DIR__ . '/../uploads/' . $image;
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $image = $newImage;
            }

            $update = $mysqli->prepare("UPDATE news SET title = ?, excerpt = ?, content = ?, image = ?, is_active = ? WHERE id = ?");
            $update->bind_param('ssssii', $title, $excerpt, $content, $image, $isActive, $id);
            $update->execute();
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
  <title>Редактировать новость</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Редактировать новость</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Заголовок</label>
      <input class="form-control" name="title" required maxlength="255" value="<?php echo h((string)($_POST['title'] ?? $row['title'])); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Краткий анонс</label>
      <input class="form-control" name="excerpt" required maxlength="500" value="<?php echo h((string)($_POST['excerpt'] ?? $row['excerpt'])); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Текст новости</label>
      <textarea class="form-control" name="content" rows="6" required><?php echo h((string)($_POST['content'] ?? $row['content'])); ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Текущее изображение</label>
      <div class="form-control bg-light"><?php echo h((string)$row['image']); ?></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Загрузить новое</label>
      <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?php echo ((int)$row['is_active'] === 1) ? 'checked' : ''; ?>>
      <label class="form-check-label" for="is_active">Показывать на сайте</label>
    </div>
    <input type="hidden" name="current_image" value="<?php echo h((string)$row['image']); ?>">
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="news.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>
</body>
</html>