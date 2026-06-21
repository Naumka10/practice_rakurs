
CREATE DATABASE IF NOT EXISTS alinapp DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE alinapp;

CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  category VARCHAR(80) NOT NULL DEFAULT 'website',
  price_label VARCHAR(50) NOT NULL,
  price_from INT UNSIGNED DEFAULT NULL,
  image VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  technologies VARCHAR(255) NOT NULL,
  github_link VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  project_date DATE NOT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_roles (
  user_id INT PRIMARY KEY,
  role_key VARCHAR(50) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_roles_user FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  excerpt VARCHAR(500) NOT NULL,
  content TEXT NOT NULL,
  image VARCHAR(255),
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  email VARCHAR(120) DEFAULT NULL,
  topic VARCHAR(255) DEFAULT NULL,
  message TEXT NOT NULL,
  request_hash CHAR(64) NOT NULL,
  attachment_path VARCHAR(255) DEFAULT NULL,
  attachment_original_name VARCHAR(255) DEFAULT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'new',
  manager_comment TEXT DEFAULT NULL,
  processed_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_requests_status_created ON requests (status, created_at);
CREATE INDEX idx_requests_hash ON requests (request_hash);

CREATE TABLE IF NOT EXISTS request_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  admin_id INT DEFAULT NULL,
  old_status VARCHAR(30) DEFAULT NULL,
  new_status VARCHAR(30) NOT NULL,
  note TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_request_history_request FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_request_history_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'Создание сайта «Бизнес»', 'Сайт визитка, адаптивный дизайн, SEO-оптимизация', 'website', 'от 25 000 ₽', 25000, 'service1.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'Создание сайта «Бизнес»');

INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'Настройка рекламы', 'Контекстная и таргетированная реклама, настройка конверсий', 'marketing', 'от 15 000 ₽', 15000, 'service2.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'Настройка рекламы');

INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'SEO-продвижение', 'Аудит, оптимизация и сопровождение', 'seo', 'от 20 000 ₽', 20000, 'service3.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'SEO-продвижение');

INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'Редизайн сайта', 'Обновление визуального стиля, структуры и пользовательских сценариев', 'website', 'от 30 000 ₽', 30000, 'service4.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'Редизайн сайта');

INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'Контент-маркетинг', 'Тексты, публикации и контент-план для привлечения клиентов', 'content', 'от 12 000 ₽', 12000, 'service5.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'Контент-маркетинг');

INSERT INTO services (title, description, category, price_label, price_from, image)
SELECT 'Аналитика и отчётность', 'Настройка метрик, целей и регулярных отчётов по эффективности', 'analytics', 'от 10 000 ₽', 10000, 'service6.jpg'
WHERE NOT EXISTS (SELECT 1 FROM services WHERE title = 'Аналитика и отчётность');

INSERT INTO admin_users (username, password_hash)
SELECT 'admin', '$2y$12$20yp73cv6bsJXV4boqy.1eenEKtI7vHKWNvguxo0iEtmzA2qrPNBy'
WHERE NOT EXISTS (SELECT 1 FROM admin_users WHERE username = 'admin');

INSERT INTO admin_roles (user_id, role_key)
SELECT id, 'main_admin' FROM admin_users WHERE username = 'admin'
ON DUPLICATE KEY UPDATE role_key = VALUES(role_key);

INSERT INTO admin_users (username, password_hash)
SELECT 'manager', '$2y$12$20yp73cv6bsJXV4boqy.1eenEKtI7vHKWNvguxo0iEtmzA2qrPNBy'
WHERE NOT EXISTS (SELECT 1 FROM admin_users WHERE username = 'manager');

INSERT INTO admin_roles (user_id, role_key)
SELECT id, 'support_admin' FROM admin_users WHERE username = 'manager'
ON DUPLICATE KEY UPDATE role_key = VALUES(role_key);

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Новый аудит сайта', 'Запустили услугу экспресс-аудита сайта для малого бизнеса.', 'Полный аудит включает проверку структуры, скорости, SEO и конверсии. Подходит для сайтов, которые нужно быстро улучшить перед рекламной кампанией.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Новый аудит сайта');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Новые рекламные пакеты', 'Подготовили пакеты по настройке рекламы для разных бюджетов.', 'В пакетах предусмотрены настройка аналитики, запуск рекламных кампаний и еженедельная оптимизация. Это помогает быстрее выйти на стабильный поток заявок.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Новые рекламные пакеты');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Запуск обновлённого каталога', 'Каталог услуг стал удобнее и быстрее открывается на мобильных устройствах.', 'Мы переработали структуру каталога, добавили фильтры по категориям и улучшили карточки услуг. Теперь выбрать подходящее решение стало проще.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Запуск обновлённого каталога');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Появилась форма заявки с файлом', 'Теперь к обращению можно прикрепить документ или изображение.', 'Форма заявки поддерживает вложения до 5 МБ и помогает быстрее получить от клиента нужные материалы для старта работ.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Появилась форма заявки с файлом');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Улучшена безопасность входа', 'Для админки добавили CSRF-защиту и ограничение попыток входа.', 'Защита от повторных запросов и блокировка частых попыток входа помогают сохранить доступ к панели управления в безопасности.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Улучшена безопасность входа');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Новая тёмная тема', 'На сайте появился переключатель светлой и тёмной темы.', 'Тёмная тема включена по умолчанию и сохраняется в браузере пользователя, чтобы интерфейс оставался комфортным при любом освещении.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Новая тёмная тема');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Обновлён блок контактов', 'На странице контактов разместили интерактивную карту и часы работы.', 'Теперь посетителям проще найти офис, посмотреть режим работы и сразу отправить заявку через удобную форму.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Обновлён блок контактов');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Новые карточки услуг', 'Добавили больше сервисов по продвижению и поддержке сайта.', 'Расширение каталога помогает показать клиентам полный цикл работ: от запуска сайта до аналитики и сопровождения.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Новые карточки услуг');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Запущена история заявок', 'Менеджеры теперь видят все изменения статуса по каждой заявке.', 'История обработки помогает быстрее разбирать обращения, контролировать этапы работы и не терять важные комментарии.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Запущена история заявок');

INSERT INTO news (title, excerpt, content, image, is_active)
SELECT 'Улучшена админ-панель', 'Роли администраторов теперь разделяют доступ к разделам сайта.', 'Главный, заместитель и профильные администраторы видят только те разделы, которые соответствуют их задачам.', '', 1
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Улучшена админ-панель');

INSERT INTO requests (full_name, phone, email, topic, message, request_hash, status)
SELECT 'Иван Петров', '+7 (900) 123-45-67', 'ivan@example.com', 'Создание сайта', 'Нужна консультация по запуску сайта для компании.', SHA2('Иван Петров|+7 (900) 123-45-67|ivan@example.com|Создание сайта|Нужна консультация по запуску сайта для компании.', 256), 'new'
WHERE NOT EXISTS (SELECT 1 FROM requests WHERE phone = '+7 (900) 123-45-67' AND topic = 'Создание сайта');