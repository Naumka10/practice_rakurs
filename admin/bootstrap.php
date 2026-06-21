<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/site_helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');

    if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        http_response_code(400);
        die('Недействительный CSRF-токен.');
    }
}

function login_rate_limit_state(): array
{
    $state = $_SESSION['login_rate_limit'] ?? ['attempts' => 0, 'locked_until' => 0];
    $state['attempts'] = (int)($state['attempts'] ?? 0);
    $state['locked_until'] = (int)($state['locked_until'] ?? 0);
    return $state;
}

function login_rate_limit_allowed(): bool
{
    $state = login_rate_limit_state();
    return time() >= $state['locked_until'];
}

function login_rate_limit_message(): string
{
    $state = login_rate_limit_state();
    if (time() < $state['locked_until']) {
        $minutes = (int)ceil(($state['locked_until'] - time()) / 60);
        return 'Слишком много попыток входа. Повторите через ' . $minutes . ' мин.';
    }

    return '';
}

function login_rate_limit_fail(): void
{
    $state = login_rate_limit_state();
    $state['attempts']++;
    if ($state['attempts'] >= 5) {
        $state['locked_until'] = time() + 15 * 60;
        $state['attempts'] = 0;
    }

    $_SESSION['login_rate_limit'] = $state;
}

function login_rate_limit_reset(): void
{
    unset($_SESSION['login_rate_limit']);
}

function admin_role_map(): array
{
    return [
        'main_admin' => ['label' => 'Главный администратор', 'level' => 100],
        'deputy_admin' => ['label' => 'Заместитель главного', 'level' => 80],
        'catalog_admin' => ['label' => 'Админ каталога', 'level' => 60],
        'news_admin' => ['label' => 'Админ новостей', 'level' => 50],
        'support_admin' => ['label' => 'Технический админ', 'level' => 40],
    ];
}

function admin_level(string $roleKey): int
{
    $roles = admin_role_map();
    return $roles[$roleKey]['level'] ?? 0;
}

function admin_label(string $roleKey): string
{
    $roles = admin_role_map();
    return $roles[$roleKey]['label'] ?? $roleKey;
}

function current_admin(): array
{
    global $mysqli;

    if (empty($_SESSION['admin_id'])) {
        return [];
    }

    $stmt = $mysqli->prepare("SELECT u.id, u.username, u.password_hash, COALESCE(r.role_key, 'main_admin') AS role_key FROM admin_users u LEFT JOIN admin_roles r ON r.user_id = u.id WHERE u.id = ? LIMIT 1");
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    return $admin ?: [];
}

function require_role_at_least(int $minimumLevel): void
{
    $admin = current_admin();
    if (!$admin || admin_level($admin['role_key']) < $minimumLevel) {
        header('Location: index.php');
        exit;
    }
}

function can_manage_admins(): bool
{
    $admin = current_admin();
    return $admin && in_array($admin['role_key'], ['main_admin', 'deputy_admin'], true);
}

function can_manage_services(): bool
{
    $admin = current_admin();
    if (!$admin) {
        return false;
    }

    return in_array($admin['role_key'], ['main_admin', 'deputy_admin', 'catalog_admin'], true);
}

function can_manage_news(): bool
{
    $admin = current_admin();
    if (!$admin) {
        return false;
    }

    return in_array($admin['role_key'], ['main_admin', 'deputy_admin', 'news_admin'], true);
}

function can_manage_requests(): bool
{
    $admin = current_admin();
    if (!$admin) {
        return false;
    }

    return in_array($admin['role_key'], ['main_admin', 'deputy_admin', 'support_admin'], true);
}

function default_dashboard_for_role(string $roleKey): string
{
    if ($roleKey === 'news_admin') {
        return 'news.php';
    }

    if ($roleKey === 'support_admin') {
        return 'requests.php';
    }

    return 'index.php';
}

function allowed_role_keys_for_current_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        return [];
    }

    $currentLevel = admin_level($admin['role_key']);
    $allowed = [];
    foreach (admin_role_map() as $roleKey => $meta) {
        if ($meta['level'] < $currentLevel) {
            $allowed[$roleKey] = $meta['label'];
        }
    }

    return $allowed;
}

function save_image_from_upload(?array $file, string $destinationDir): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', ''];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['', 'Ошибка загрузки файла.'];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['', 'Файл слишком большой. Максимум 2 МБ.'];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name'] ?? '');

    if (!isset($allowedMimeTypes[$mimeType])) {
        return ['', 'Допустимы только изображения JPG, PNG, WEBP или GIF.'];
    }

    $extension = $allowedMimeTypes[$mimeType];
    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = rtrim($destinationDir, '/') . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['', 'Не удалось сохранить файл.'];
    }

    return [$fileName, ''];
}

function save_service_image(?array $file): array
{
    return save_image_from_upload($file, __DIR__ . '/../uploads');
}

function save_project_image(?array $file): array
{
    return save_image_from_upload($file, __DIR__ . '/../uploads');
}

function save_news_image(?array $file): array
{
    return save_image_from_upload($file, __DIR__ . '/../uploads');
}

function save_request_attachment(?array $file): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', '', ''];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['', '', 'Ошибка загрузки файла.'];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['', '', 'Файл слишком большой. Максимум 5 МБ.'];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/msword' => 'doc',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name'] ?? '');

    if (!isset($allowedMimeTypes[$mimeType])) {
        return ['', '', 'Разрешены файлы JPG, PNG, WEBP, GIF, PDF, DOC, DOCX.'];
    }

    $extension = $allowedMimeTypes[$mimeType];
    $directory = __DIR__ . '/../uploads/requests';
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    $originalName = basename((string)($file['name'] ?? 'attachment'));
    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $directory . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['', '', 'Не удалось сохранить файл.'];
    }

    return [$fileName, $originalName, ''];
}

function request_fingerprint(string $fullName, string $phone, string $email, string $topic, string $message): string
{
    $normalized = mb_strtolower(trim($fullName)) . '|' . mb_strtolower(trim($phone)) . '|' . mb_strtolower(trim($email)) . '|' . mb_strtolower(trim($topic)) . '|' . mb_strtolower(trim($message));
    return hash('sha256', $normalized);
}

function is_duplicate_request(string $fingerprint, int $minutes = 30): bool
{
    global $mysqli;

    $stmt = $mysqli->prepare("SELECT id FROM requests WHERE request_hash = ? AND created_at >= (NOW() - INTERVAL ? MINUTE) LIMIT 1");
    $stmt->bind_param('si', $fingerprint, $minutes);
    $stmt->execute();

    return (bool)$stmt->get_result()->fetch_assoc();
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}