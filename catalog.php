<?php
require_once __DIR__ . '/config/connect.php';
require_once __DIR__ . '/admin/bootstrap.php';

$query = trim((string)($_GET['q'] ?? ''));
$techFilter = trim((string)($_GET['tech'] ?? 'all'));
$sort = trim((string)($_GET['sort'] ?? 'newest'));


$techOptions = [];
$techRes = $mysqli->query("SELECT technologies FROM projects");
if ($techRes) {
    while ($tRow = $techRes->fetch_assoc()) {
        $tArray = explode(',', $tRow['technologies']);
        foreach ($tArray as $t) {
            $tTrim = trim($t);
            if ($tTrim !== '') {
                $techOptions[$tTrim] = $tTrim;
            }
        }
    }
}
asort($techOptions);

$where = [];
if ($query !== '') {
  $searchValue = $mysqli->real_escape_string($query);
  $where[] = "(title LIKE '%{$searchValue}%' OR description LIKE '%{$searchValue}%' OR technologies LIKE '%{$searchValue}%')";
}
if ($techFilter !== 'all' && $techFilter !== '') {
  $safeTech = $mysqli->real_escape_string($techFilter);
  $where[] = "technologies LIKE '%{$safeTech}%'";
}

$orderBy = 'project_date DESC, id DESC';
if ($sort === 'oldest') {
  $orderBy = 'project_date ASC, id ASC';
} elseif ($sort === 'title_asc') {
  $orderBy = 'title ASC';
} elseif ($sort === 'title_desc') {
  $orderBy = 'title DESC';
}

$sql = 'SELECT * FROM projects';
if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderBy;

$res = $mysqli->query($sql);
$projectsToRender = [];
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $projectsToRender[] = $row;
  }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Архив работ — Alina.dev</title>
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
        <li class="nav-item"><a class="nav-link active" href="/alinapp/catalog.php">Архив работ</a></li>
        <li class="nav-item"><a class="nav-link" href="/alinapp/contacts.php">Контакты</a></li>
        <li class="nav-item"><a class="nav-link btn btn-sm btn-outline-primary px-3 ms-lg-3 text-primary-hover" href="/alinapp/admin/login.php">Админка</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4 py-lg-5">
  <div class="catalog-surface">
    <div class="section-title mb-4">
      <div>
        <p class="eyebrow mb-1">Все проекты</p>
        <h1 class="h3 mb-0 fw-bold">Архив моих работ</h1>
      </div>
      <p class="text-muted mb-0">Поиск, сортировка и фильтрация по стеку технологий.</p>
    </div>

    <div class="catalog-layout">
      <section>

        <form class="card card-body border border-secondary shadow-sm mb-4" method="get">
          <div class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
              <label class="form-label fw-semibold">Поиск по ключевым словам</label>
              <input class="form-control" type="search" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Название, стек или описание">
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label fw-semibold">Технология</label>
              <select class="form-select" name="tech">
                <option value="all">Все технологии</option>
                <?php foreach ($techOptions as $tech): ?>
                  <option value="<?php echo htmlspecialchars($tech); ?>" <?php echo $techFilter === $tech ? 'selected' : ''; ?>><?php echo htmlspecialchars($tech); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold">Сортировка</label>
              <select class="form-select" name="sort">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Сначала новые</option>
                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Сначала старые</option>
                <option value="title_asc" <?php echo $sort === 'title_asc' ? 'selected' : ''; ?>>Название А-Я</option>
                <option value="title_desc" <?php echo $sort === 'title_desc' ? 'selected' : ''; ?>>Название Я-А</option>
              </select>
            </div>
          </div>
          <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary px-3">Применить</button>
            <a class="btn btn-outline-secondary px-3" href="catalog.php">Сбросить</a>
          </div>
        </form>


        <div class="row g-4">
          <?php if (count($projectsToRender) > 0): ?>
            <?php foreach ($projectsToRender as $r):
              $techs = array_map('trim', explode(',', (string)$r['technologies']));
            ?>
              <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100 project-card" data-bs-toggle="modal" data-bs-target="#projectModal<?php echo $r['id']; ?>">
                  <div class="card-img-wrapper">
                    <?php if ($r['is_featured']): ?>
                      <span class="featured-label">Выделенный</span>
                    <?php endif; ?>
                    <?php if (!empty($r['image'])): ?>
                      <img src="uploads/<?php echo htmlspecialchars($r['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($r['title']); ?>" loading="lazy">
                    <?php else: ?>
                      <div class="placeholder-img d-flex align-items-center justify-content-center text-muted">Скриншот отсутствует</div>
                    <?php endif; ?>
                  </div>
                  <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                      <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($r['title']); ?></h5>
                      <p class="card-text text-muted small"><?php echo htmlspecialchars(mb_strimwidth($r['description'], 0, 120, '...')); ?></p>
                    </div>
                    <div class="tech-badges mt-3">
                      <?php
                      $count = 0;
                      foreach ($techs as $tech):
                        if ($count++ >= 3) { echo '<span class="tech-badge">...</span>'; break; }
                      ?>
                        <span class="tech-badge"><?php echo htmlspecialchars($tech); ?></span>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>


              <div class="modal fade" id="projectModal<?php echo $r['id']; ?>" tabindex="-1" aria-labelledby="modalLabel<?php echo $r['id']; ?>" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                  <div class="modal-content bg-dark-surface border border-secondary text-light">
                    <div class="modal-header border-bottom border-secondary">
                      <h5 class="modal-title fw-bold" id="modalLabel<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                    </div>
                    <div class="modal-body p-4">
                      <?php if (!empty($r['image'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($r['image']); ?>" class="modal-project-img img-fluid" alt="<?php echo htmlspecialchars($r['title']); ?>">
                      <?php endif; ?>

                      <h6 class="fw-bold text-primary mb-2">О проекте</h6>
                      <p class="mb-4 text-secondary" style="font-size: 0.95rem; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($r['description'])); ?></p>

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
                          <p class="mb-1 text-muted small">Дата создания: <strong class="text-light"><?php echo htmlspecialchars(date('d.m.Y', strtotime($r['project_date']))); ?></strong></p>
                          <?php if ($r['is_featured']): ?>
                            <p class="mb-0 text-success small fw-bold">✓ Выделенный проект</p>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                      <?php if (!empty($r['github_link'])): ?>
                        <a href="<?php echo htmlspecialchars($r['github_link']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary d-flex align-items-center gap-2">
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
            <?php endforeach; ?>
          <?php else: ?>
            <div class="col-12">
              <div class="alert alert-info mb-0">По выбранным параметрам проектов не найдено. Попробуйте сбросить фильтры.</div>
            </div>
          <?php endif; ?>
        </div>
      </section>


      <aside class="filters-panel border border-secondary shadow-sm rounded-4 bg-dark-surface p-4">
        <h2 class="h5 fw-bold text-primary mb-3 font-monospace">Технологии</h2>
        <div class="d-grid gap-2">
          <a class="btn btn-outline-secondary <?php echo $techFilter === 'all' || $techFilter === '' ? 'active' : ''; ?>" href="catalog.php">Все</a>
          <?php foreach ($techOptions as $tech): ?>
            <a class="btn btn-outline-secondary text-nowrap <?php echo $techFilter === $tech ? 'active' : ''; ?>" href="catalog.php?tech=<?php echo urlencode($tech); ?>"><?php echo htmlspecialchars($tech); ?></a>
          <?php endforeach; ?>
        </div>
      </aside>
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