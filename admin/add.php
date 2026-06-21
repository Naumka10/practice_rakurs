<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_services()) {
  header('Location: index.php');
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $title = trim((string)($_POST['title'] ?? ''));
  $desc = trim((string)($_POST['description'] ?? ''));
  $tech = trim((string)($_POST['technologies'] ?? ''));
  $github = trim((string)($_POST['github_link'] ?? ''));
  $projectDate = trim((string)($_POST['project_date'] ?? ''));
  $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
  $img = '';

  if ($title === '' || $desc === '' || $tech === '' || $projectDate === '') {
    $error = 'Заполните все обязательные поля.';
  } else {
    [$img, $uploadError] = save_project_image($_FILES['image'] ?? null);
    if ($uploadError !== '') {
      $error = $uploadError;
    } else {
      $githubValue = $github !== '' ? $github : null;
      $stmt = $mysqli->prepare("INSERT INTO projects (title, description, technologies, github_link, image, project_date, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?)");
      $stmt->bind_param('ssssssi', $title, $desc, $tech, $githubValue, $img, $projectDate, $isFeatured);
      $stmt->execute();
      header('Location: index.php');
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
  <title>Добавить проект</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Добавить проект</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Название проекта *</label>
      <input class="form-control" name="title" required maxlength="255" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Описание *</label>
      <textarea class="form-control" name="description" rows="5" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Перечень использованных технологий *</label>
      <input class="form-control" name="technologies" placeholder="Например: HTML, CSS, JavaScript, PHP" required maxlength="255" value="<?php echo htmlspecialchars($_POST['technologies'] ?? ''); ?>">
      <div class="form-text">Введите технологии через запятую или пробел.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Ссылка на GitHub (опционально)</label>
      <input type="url" class="form-control" name="github_link" maxlength="255" value="<?php echo htmlspecialchars($_POST['github_link'] ?? ''); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Дата создания *</label>
      <input type="date" class="form-control" name="project_date" required value="<?php echo htmlspecialchars($_POST['project_date'] ?? date('Y-m-d')); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Скриншот проекта</label>
      <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">
      <div class="form-text">Изображение JPG, PNG, WEBP или GIF до 2 МБ.</div>
    </div>
    <div class="mb-3 form-check">
      <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
      <label class="form-check-label" for="is_featured">Пометить как «Выделенный» (выводится первым на главной)</label>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="index.php" class="btn btn-secondary">Отмена</a>
    </div>
  </form>
</div>
</body>
</html>