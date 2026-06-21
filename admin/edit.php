<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_services()) {
  header('Location: index.php');
  exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header('Location: index.php');
  exit;
}

$stmt = $mysqli->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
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
  $img = trim((string)($_POST['current_image'] ?? ''));

  if ($title === '' || $desc === '' || $tech === '' || $projectDate === '') {
    $error = 'Заполните все обязательные поля.';
  } else {
    [$newImage, $uploadError] = save_project_image($_FILES['image'] ?? null);
    if ($uploadError !== '') {
      $error = $uploadError;
    } else {
      if ($newImage !== '') {
        if ($img !== '') {
          $oldPath = __DIR__ . '/../uploads/' . $img;
          if (is_file($oldPath)) {
            @unlink($oldPath);
          }
        }
        $img = $newImage;
      }

      $githubValue = $github !== '' ? $github : null;
      $update = $mysqli->prepare("UPDATE projects SET title=?, description=?, technologies=?, github_link=?, image=?, project_date=?, is_featured=? WHERE id=?");
      $update->bind_param('ssssssii', $title, $desc, $tech, $githubValue, $img, $projectDate, $isFeatured, $id);
      $update->execute();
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
  <title>Редактировать проект</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Редактировать проект</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Название проекта *</label>
      <input class="form-control" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? $row['title']); ?>" required maxlength="255">
    </div>
    <div class="mb-3">
      <label class="form-label">Описание *</label>
      <textarea class="form-control" name="description" rows="5" required><?php echo htmlspecialchars($_POST['description'] ?? $row['description']); ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Перечень использованных технологий *</label>
      <input class="form-control" name="technologies" value="<?php echo htmlspecialchars($_POST['technologies'] ?? $row['technologies']); ?>" placeholder="Например: HTML, CSS, JavaScript, PHP" required maxlength="255">
      <div class="form-text">Введите технологии через запятую или пробел.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Ссылка на GitHub (опционально)</label>
      <input type="url" class="form-control" name="github_link" value="<?php echo htmlspecialchars($_POST['github_link'] ?? $row['github_link'] ?? ''); ?>" maxlength="255">
    </div>
    <div class="mb-3">
      <label class="form-label">Дата создания *</label>
      <input type="date" class="form-control" name="project_date" required value="<?php echo htmlspecialchars($_POST['project_date'] ?? $row['project_date']); ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Текущее изображение</label>
      <div class="form-control bg-light">
        <?php if (!empty($row['image'])): ?>
          <img src="../uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="" style="max-height: 100px; border-radius: 4px;" class="mb-2 d-block">
          <?php echo htmlspecialchars($row['image']); ?>
        <?php else: ?>
          Нет скриншота
        <?php endif; ?>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Загрузить новое изображение (скриншот)</label>
      <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">
      <div class="form-text">Оставьте пустым, чтобы не менять.</div>
    </div>
    <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($row['image']); ?>">
    <div class="mb-3 form-check">
      <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1" <?php echo (($_POST['is_featured'] ?? $row['is_featured']) == 1) ? 'checked' : ''; ?>>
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