<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();

if (!can_manage_admins()) {
    header('Location: index.php');
    exit;
}

$admin = current_admin();
$id = (int)($_GET['id'] ?? 0);

if ($id > 0 && $id !== (int)$admin['id']) {
    $stmt = $mysqli->prepare("SELECT COALESCE(r.role_key, 'main_admin') AS role_key FROM admin_users u LEFT JOIN admin_roles r ON r.user_id = u.id WHERE u.id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && admin_level($row['role_key']) < admin_level($admin['role_key'])) {
        $delete = $mysqli->prepare("DELETE FROM admin_users WHERE id = ?");
        $delete->bind_param('i', $id);
        $delete->execute();
    }
}

header('Location: admins.php');
exit;