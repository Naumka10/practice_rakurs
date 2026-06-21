<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_requests()) {
    header('Location: index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: requests.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT * FROM requests WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header('Location: requests.php');
    exit;
}

$error = '';
$historyStmt = $mysqli->prepare("SELECT h.*, u.username FROM request_history h LEFT JOIN admin_users u ON u.id = h.admin_id WHERE h.request_id = ? ORDER BY h.created_at DESC, h.id DESC");
$historyStmt->bind_param('i', $id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
    $status = (string)($_POST['status'] ?? 'new');
    $managerComment = trim((string)($_POST['manager_comment'] ?? ''));
    $oldStatus = (string)$request['status'];

    $allowedStatuses = ['new', 'in_progress', 'done', 'closed'];
    if (!in_array($status, $allowedStatuses, true)) {
        $error = 'Недопустимый статус заявки.';
    } else {
      if (in_array($status, ['done', 'closed'], true)) {
        $update = $mysqli->prepare("UPDATE requests SET status = ?, manager_comment = ?, processed_at = NOW() WHERE id = ?");
        $update->bind_param('ssi', $status, $managerComment, $id);
      } else {
        $update = $mysqli->prepare("UPDATE requests SET status = ?, manager_comment = ?, processed_at = NULL WHERE id = ?");
        $update->bind_param('ssi', $status, $managerComment, $id);
      }
        $update->execute();

      $admin = current_admin();
      $history = $mysqli->prepare("INSERT INTO request_history (request_id, admin_id, old_status, new_status, note) VALUES (?, ?, ?, ?, ?)");
      $adminId = (int)($admin['id'] ?? 0);
      $note = $managerComment !== '' ? $managerComment : null;
      $history->bind_param('iisss', $id, $adminId, $oldStatus, $status, $note);
      $history->execute();
        header('Location: requests.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Редактировать заявку</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="p-4">
<div class="container admin-form-wrap">
  <h1 class="h3 mb-3">Заявка #<?php echo (int)$request['id']; ?></h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

  <div class="card card-body shadow-sm mb-4">
    <p class="mb-2"><strong>Имя:</strong> <?php echo h($request['full_name']); ?></p>
    <?php if (!empty($request['phone'])): ?><p class="mb-2"><strong>Телефон:</strong> <?php echo h($request['phone']); ?></p><?php endif; ?>
    <p class="mb-2"><strong>Email:</strong> <?php echo h((string)$request['email'] ?: 'Не указан'); ?></p>
    <?php if (!empty($request['topic'])): ?><p class="mb-2"><strong>Тема:</strong> <?php echo h($request['topic']); ?></p><?php endif; ?>
    <p class="mb-2"><strong>Сообщение:</strong><br><?php echo nl2br(h($request['message'])); ?></p>
    <?php if (!empty($request['attachment_path'])): ?>
      <?php
        $attachmentFile = basename((string)$request['attachment_path']);
        $attachmentUrl = '/alinapp/uploads/requests/' . rawurlencode($attachmentFile);
        $attachmentName = (string)($request['attachment_original_name'] ?: $attachmentFile);
        $attachmentExt = strtolower(pathinfo($attachmentFile, PATHINFO_EXTENSION));
        $isImageAttachment = in_array($attachmentExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
      ?>
      <p class="mb-2"><strong>Вложение:</strong> <a href="<?php echo h($attachmentUrl); ?>" target="_blank" rel="noopener"><?php echo h($attachmentName); ?></a></p>
      <?php if ($isImageAttachment): ?>
        <div class="mb-3">
          <img src="<?php echo h($attachmentUrl); ?>" alt="<?php echo h($attachmentName); ?>" class="img-fluid rounded-3 border" style="max-height: 360px; object-fit: contain;">
        </div>
      <?php endif; ?>
    <?php endif; ?>
    <p class="mb-0"><strong>Создано:</strong> <?php echo h(date('d.m.Y H:i', strtotime($request['created_at']))); ?></p>
  </div>

  <form method="post" class="card card-body shadow-sm">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
      <label class="form-label">Статус</label>
      <select class="form-select" name="status">
        <option value="new" <?php echo $request['status'] === 'new' ? 'selected' : ''; ?>>Новая</option>
        <option value="in_progress" <?php echo $request['status'] === 'in_progress' ? 'selected' : ''; ?>>В работе</option>
        <option value="done" <?php echo $request['status'] === 'done' ? 'selected' : ''; ?>>Выполнена</option>
        <option value="closed" <?php echo $request['status'] === 'closed' ? 'selected' : ''; ?>>Закрыта</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Комментарий менеджера</label>
      <textarea class="form-control" name="manager_comment" rows="5"><?php echo h((string)($_POST['manager_comment'] ?? $request['manager_comment'])); ?></textarea>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary">Сохранить</button>
      <a href="requests.php" class="btn btn-secondary">Назад</a>
    </div>
  </form>

  <?php $historyStmt->execute(); $historyRes = $historyStmt->get_result(); ?>
  <div class="card card-body shadow-sm mt-4">
    <h2 class="h5 mb-3">История обработки</h2>
    <?php if ($historyRes->num_rows === 0): ?>
      <p class="text-muted mb-0">Изменений пока нет.</p>
    <?php else: ?>
      <div class="list-group list-group-flush">
        <?php while ($history = $historyRes->fetch_assoc()): ?>
          <div class="list-group-item px-0">
            <div class="d-flex justify-content-between gap-2 flex-wrap">
              <strong><?php echo h((string)($history['username'] ?? 'Система')); ?></strong>
              <small class="text-muted"><?php echo h(date('d.m.Y H:i', strtotime($history['created_at']))); ?></small>
            </div>
            <p class="mb-1">Статус: <?php echo h((string)($history['old_status'] ?? '')); ?> → <?php echo h($history['new_status']); ?></p>
            <?php if (!empty($history['note'])): ?><p class="mb-0 text-muted"><?php echo h($history['note']); ?></p><?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>