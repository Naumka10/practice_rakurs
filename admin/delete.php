<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
  $stmt = $mysqli->prepare("SELECT image FROM projects WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();

  if ($row && !empty($row['image'])) {
    $filePath = __DIR__ . '/../uploads/' . $row['image'];
    if (is_file($filePath)) {
      @unlink($filePath);
    }
  }

  $delete = $mysqli->prepare("DELETE FROM projects WHERE id = ?");
  $delete->bind_param('i', $id);
  $delete->execute();
}

header('Location: index.php');
exit;