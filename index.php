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
    $requestHash = request_fingerprint($fullName, '', $email, 'Сообщение с портфолио', $message);

    if ($fullName === '' || $email === '' || $message === '') {
        $errorMessage = 'Заполните все обязательные поля.';
    } elseif (is_duplicate_request($requestHash, 10)) {
        $errorMessage = 'Похоже, это сообщение уже отправлено.';
    } else {
        $stmt = $mysqli->prepare("INSERT INTO requests (full_name, email, topic, message, request_hash, status) VALUES (?, ?, 'Сообщение с портфолио', ?, ?, 'new')");
        $stmt->bind_param('ssss', $fullName, $email, $message, $requestHash);
        $stmt->execute();
        header('Location: index.php?sent=1#contacts');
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
  <title>Алина — Портфолио веб-разработчика</title>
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
        <li class="nav-item"><a class="nav-link" href="#projects">Проекты</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/catalog.php">Архив работ</a></li>
        <li class="nav-item"><a class="nav-link" href="#contacts">Контакты</a></li>
        <li class="nav-item"><a class="nav-link btn btn-sm btn-outline-primary px-3 ms-lg-3 text-primary-hover" href="/alinapp/admin/login.php">Админка</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4 py-lg-5">

  <section class="hero-panel mb-5">
    <div class="hero-copy">
      <p class="eyebrow mb-2">Веб-разработчик / Fullstack</p>
      <h1 class="fw-bold">Создаю интерактивные веб-системы и интерфейсы</h1>
      <p class="lead mb-4 text-muted">Разрабатываю чистый код на PHP и JavaScript, проектирую базы данных и превращаю сложные задачи в интуитивно понятные веб-приложения.</p>
      <div class="d-flex gap-3 flex-wrap">
        <a href="#projects" class="btn btn-primary px-4 py-2">Смотреть проекты</a>
        <a href="#contacts" class="btn btn-outline-secondary px-4 py-2">Связаться со мной</a>
      </div>
    </div>
    <div class="text-center p-3">
      <div class="position-relative d-inline-block">
        <div class="position-absolute top-50 start-50 translate-middle bg-primary opacity-10 rounded-circle" style="width: 300px; height: 300px; filter: blur(40px);"></div>
        <img src="img/avatar.png" alt="Алина — Веб-разработчик" class="img-fluid position-relative rounded-circle border border-secondary" style="width: 240px; height: 240px; object-fit: cover; box-shadow: var(--shadow);">
      </div>
    </div>
  </section>


  <section class="mb-5">
    <div class="section-title mb-4">
      <div>
        <p class="eyebrow mb-1">Стек технологий</p>
        <h2 class="h3 mb-0 fw-bold">Мои навыки</h2>
      </div>
    </div>
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <article class="feature-card d-flex flex-column h-100">
          <h3 class="h5 text-primary fw-bold mb-3">Frontend</h3>
          <p class="mb-0 text-muted small">HTML5, CSS3 (Flexbox, Grid), Vanilla JS, ES6, Bootstrap 5, Chart.js, AJAX, адаптивная верстка под любые устройства.</p>
        </article>
      </div>
      <div class="col-12 col-md-4">
        <article class="feature-card d-flex flex-column h-100">
          <h3 class="h5 text-primary fw-bold mb-3">Backend</h3>
          <p class="mb-0 text-muted small">PHP (ООП, MVC), Composer, REST API, парсинг данных, разработка безопасных административных панелей.</p>
        </article>
      </div>
      <div class="col-12 col-md-4">
        <article class="feature-card d-flex flex-column h-100">
          <h3 class="h5 text-primary fw-bold mb-3">БД и Инструменты</h3>
          <p class="mb-0 text-muted small">MySQL, SQL оптимизация, Git (GitHub), Nginx, Linux (Ubuntu), Docker basics, обеспечение безопасности сессий и CSRF.</p>
        </article>
      </div>
    </div>
  </section>


  <section id="projects" class="mb-5 py-3">
    <div class="section-title mb-4">
      <div>
        <p class="eyebrow mb-1">Портфолио</p>
        <h2 class="h3 mb-0 fw-bold">Мои проекты</h2>
      </div>
      <a class="btn btn-sm btn-outline-secondary" href="/alinapp/catalog.php">Все работы</a>
    </div>

    <div class="row g-4">
      <?php

      $stmt = $mysqli->query("SELECT * FROM projects ORDER BY is_featured DESC, project_date DESC, id DESC LIMIT 9");
      if ($stmt && $stmt->num_rows > 0):
        while ($row = $stmt->fetch_assoc()):
          $techs = array_map('trim', explode(',', (string)$row['technologies']));
      ?>
          <div class="col-12 col-md-6 col-lg-4">
            <div class="card h-100 project-card" data-bs-toggle="modal" data-bs-target="#projectModal<?php echo $row['id']; ?>">
              <div class="card-img-wrapper">
                <?php if ($row['is_featured']): ?>
                  <span class="featured-label">Выделенный</span>
                <?php endif; ?>
                <?php if (!empty($row['image'])): ?>
                  <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['title']); ?>" loading="lazy">
                <?php else: ?>
                  <div class="placeholder-img d-flex align-items-center justify-content-center text-muted">Скриншот отсутствует</div>
                <?php endif; ?>
              </div>
              <div class="card-body d-flex flex-column justify-content-between">
                <div>
                  <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($row['title']); ?></h5>
                  <p class="card-text text-muted small line-clamp-3"><?php echo htmlspecialchars(mb_strimwidth($row['description'], 0, 140, '...')); ?></p>
                </div>
                <div class="tech-badges mt-3">
                  <?php
                  $count = 0;
                  foreach ($techs as $tech):
                    if ($count++ >= 4) { echo '<span class="tech-badge">...</span>'; break; }
                  ?>
                    <span class="tech-badge"><?php echo htmlspecialchars($tech); ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>


          <div class="modal fade" id="projectModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="modalLabel<?php echo $row['id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
              <div class="modal-content bg-dark-surface border border-secondary text-light">
                <div class="modal-header border-bottom border-secondary">
                  <h5 class="modal-title fw-bold" id="modalLabel<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></h5>
                  <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body p-4">
                  <?php if (!empty($row['image'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" class="modal-project-img img-fluid" alt="<?php echo htmlspecialchars($row['title']); ?>">
                  <?php endif; ?>

                  <h6 class="fw-bold text-primary mb-2">О проекте</h6>
                  <p class="mb-4 text-secondary" style="font-size: 0.95rem; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>

                  <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                      <h6 class="fw-bold text-primary mb-2">Использованные технологии</h6>
                      <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($techs as $tech): ?>
                          <span class="tech-badge"><?php echo htmlspecialchars($tech); ?></span>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <div class="col-12 col-sm-6">
                      <h6 class="fw-bold text-primary mb-2">Информация</h6>
                      <p class="mb-1 text-muted small">Дата создания: <strong class="text-light"><?php echo htmlspecialchars(date('d.m.Y', strtotime($row['project_date']))); ?></strong></p>
                      <?php if ($row['is_featured']): ?>
                        <p class="mb-0 text-success small fw-bold">✓ Выделенный проект</p>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                  <?php if (!empty($row['github_link'])): ?>
                    <a href="<?php echo htmlspecialchars($row['github_link']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary d-flex align-items-center gap-2">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-github" viewBox="0 0 16 16">
                        <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8"/>
                      </svg>
                      Открыть на GitHub
                    </a>
                  <?php endif; ?>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
              </div>
            </div>
          </div>
      <?php
        endwhile;
      else:
      ?>
        <div class="col-12">
          <div class="alert alert-info">Проекты в портфолио пока не добавлены. Зайдите в админ-панель, чтобы добавить работы.</div>
        </div>
      <?php endif; ?>
    </div>
  </section>


  <section id="contacts" class="py-4">
    <div class="card card-body shadow-sm border border-secondary p-4 p-lg-5">
      <div class="section-title mb-4">
        <div>
          <p class="eyebrow mb-1">Обратная связь</p>
          <h2 class="h3 mb-0 fw-bold">Напишите мне</h2>
        </div>
      </div>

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

      <form method="post" class="row g-3">
        <?php echo csrf_field(); ?>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold">Ваше имя *</label>
          <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars((string)($_POST['full_name'] ?? '')); ?>" placeholder="Иван Петров">
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold">Email *</label>
          <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars((string)($_POST['email'] ?? '')); ?>" placeholder="ivan@example.com">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Сообщение *</label>
          <textarea class="form-control" name="message" rows="5" required placeholder="Здравствуйте! Хочу заказать разработку сайта..." style="resize: vertical; min-height: 120px;"><?php echo htmlspecialchars((string)($_POST['message'] ?? '')); ?></textarea>
        </div>
        <div class="col-12 mt-4">
          <button class="btn btn-primary px-4 py-2">Отправить сообщение</button>
        </div>
      </form>
    </div>
  </section>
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