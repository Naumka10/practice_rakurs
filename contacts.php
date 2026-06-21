<?php
require_once __DIR__ . '/config/connect.php';
require_once __DIR__ . '/admin/bootstrap.php';

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $fullName = trim((string)($_POST['full_name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $message = trim((string)($_POST['message'] ?? ''));
  $requestHash = request_fingerprint($fullName, '', $email, 'Сообщение с контактов', $message);

  if ($fullName === '' || $email === '' || $message === '') {
    $errorMessage = 'Заполните все обязательные поля.';
  } elseif (is_duplicate_request($requestHash, 10)) {
    $errorMessage = 'Похоже, это сообщение уже отправлено.';
  } else {
    $stmt = $mysqli->prepare("INSERT INTO requests (full_name, email, topic, message, request_hash, status) VALUES (?, ?, 'Сообщение с контактов', ?, ?, 'new')");
    $stmt->bind_param('ssss', $fullName, $email, $message, $requestHash);
    $stmt->execute();
    header('Location: contacts.php?sent=1');
    exit;
  }
}

if (isset($_GET['sent'])) {
  $successMessage = 'Ваше письмо отправлено';
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Контакты — Alina.dev</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/alinapp/index.php">Alina.dev</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="/alinapp/index.php">Главная</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/index.php#projects">Проекты</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/catalog.php">Архив работ</a></li>
        <li class="nav-item"><a class="nav-link active" href="/alinapp/contacts.php">Контакты</a></li>
        <li class="nav-item"><a class="nav-link btn btn-sm btn-outline-primary px-3 ms-lg-3 text-primary-hover" href="/alinapp/admin/login.php">Админка</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4 py-lg-5">
  <div class="contact-surface">
    <div class="section-title mb-4">
      <div>
        <p class="eyebrow mb-1">Связь со мной</p>
        <h1 class="h3 mb-0 fw-bold">Контакты</h1>
      </div>
    </div>

    <div class="row g-4 align-items-stretch">
      <div class="col-12 col-lg-7">
        <div class="card card-body h-100 border border-secondary p-4">
          <h2 class="h5 fw-bold text-primary mb-3">Информация</h2>
          <p class="mb-3"><strong>Локация:</strong> г. Барнаул, Россия</p>
          <p class="mb-3"><strong>Email:</strong> alina-dev@example.com</p>
          <p class="mb-3"><strong>GitHub:</strong> <a href="https://github.com/alina-dev" target="_blank" rel="noopener noreferrer">github.com/alina-dev</a></p>
          <p class="mb-4"><strong>Рабочие часы:</strong> Пн–Пт 10:00–19:00 (МСК+4)</p>

          <div class="contact-map">
            <iframe
              src="https://yandex.ru/map-widget/v1/?text=%D0%91%D0%B0%D1%80%D0%BD%D0%B0%D1%83%D0%BB&lang=ru_RU&scroll=true"
              allowfullscreen="true"
              loading="lazy"
              title="Яндекс карта: г. Барнаул"></iframe>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="card card-body h-100 border border-secondary p-4">
          <h2 class="h5 fw-bold text-primary mb-3">Форма обратной связи</h2>
          <p class="text-muted small mb-4">Напишите мне сообщение, и я отвечу вам на указанный email в течение рабочего дня.</p>

          <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-check-circle-fill text-success" viewBox="0 0 16 16">
                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
              </svg>
              <div><strong><?php echo htmlspecialchars($successMessage); ?></strong></div>
            </div>
          <?php endif; ?>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger mb-4" role="alert">
              <?php echo htmlspecialchars($errorMessage); ?>
            </div>
          <?php endif; ?>

          <form method="post" class="d-flex flex-column gap-3">
            <?php echo csrf_field(); ?>
            <div>
              <label class="form-label fw-semibold">Ваше имя *</label>
              <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars((string)($_POST['full_name'] ?? '')); ?>" placeholder="Имя">
            </div>
            <div>
              <label class="form-label fw-semibold">Email *</label>
              <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars((string)($_POST['email'] ?? '')); ?>" placeholder="your-email@example.com">
            </div>
            <div>
              <label class="form-label fw-semibold">Сообщение *</label>
              <textarea class="form-control" name="message" rows="6" required placeholder="Введите текст сообщения..." style="resize: vertical;"><?php echo htmlspecialchars((string)($_POST['message'] ?? '')); ?></textarea>
            </div>
            <button class="btn btn-primary w-100 mt-2 py-2">Отправить сообщение</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<footer class="bg-dark text-white py-4 mt-5 border-top border-secondary">
  <div class="container text-center">
    <p class="mb-2 fw-semibold">© <?php echo date('Y'); ?> Alina.dev — Сайт-портфолио веб-разработчика</p>
    <p class="small text-muted mb-0">Спроектировано в рамках производственной практики ПМ.05</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/app.js"></script>
</body>
</html>