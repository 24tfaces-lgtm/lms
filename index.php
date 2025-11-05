<?php
declare(strict_types=1);
session_start();

// ----------------------------
// Config
// ----------------------------
$ROLE_ACCESS = [
  'operator' => ['dashboard','courses','course','quiz'],
  'hr'       => ['dashboard','vacations','docs','doc'],
  'trainer'  => ['dashboard','courses','course','quiz','docs','doc'],
  'admin'    => ['dashboard','courses','course','quiz','vacations','docs','doc','admin']
];
$DEFAULT_ROUTE = [
  'operator' => 'courses',
  'hr'       => 'vacations',
  'trainer'  => 'courses',
  'admin'    => 'admin',
];
$ROUTE_TITLES = [
  'dashboard'=>'Главная',
  'courses'=>'Курсы',
  'course'=>'Курс',
  'quiz'=>'Тест',
  'vacations'=>'Отпуска',
  'docs'=>'Документы',
  'doc'=>'Документ',
  'admin'=>'Админка',
  'login'=>'Вход',
];

function isLoggedIn(): bool { return isset($_SESSION['user']); }
function userRole(): string { return $_SESSION['user']['role'] ?? 'operator'; }
function userEmail(): string { return $_SESSION['user']['email'] ?? ''; }

function route(): string {
  $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
  $path = rtrim($path, '/');
  if ($path === '') $path = '/';
  if ($path === '/') return 'dashboard';
  return ltrim($path, '/');
}

function canAccess(string $role, string $route, array $ROLE_ACCESS): bool {
  return in_array($route, $ROLE_ACCESS[$role] ?? [], true) || $route === 'login' || $route === 'logout';
}

function defaultRoute(string $role, array $DEFAULT_ROUTE): string {
  return $DEFAULT_ROUTE[$role] ?? 'dashboard';
}

function redirect(string $to) { header("Location: /$to"); exit; }

// ----------------------------
// Auth endpoints (demo)
// ----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && route() === 'login') {
  $email = trim($_POST['email'] ?? '');
  $role  = $_POST['role'] ?? 'operator';
  if ($email === '') { $_SESSION['flash'] = 'Введите email'; redirect('login'); }
  $_SESSION['user'] = ['email'=>$email, 'role'=>$role];
  redirect(defaultRoute($role, $DEFAULT_ROUTE));
}

if (route() === 'logout') {
  session_destroy();
  header('Location: /login');
  exit;
}

// ----------------------------
// Guards
// ----------------------------
$r = route();
if (!isLoggedIn() && $r !== 'login') {
  redirect('login');
}
if (isLoggedIn() && !canAccess(userRole(), $r, $ROLE_ACCESS)) {
  redirect(defaultRoute(userRole(), $DEFAULT_ROUTE));
}

// ----------------------------
// View helpers
// ----------------------------
function layout(string $title, string $content, array $menu, string $active): void {
  $email = htmlspecialchars(userEmail());
  $role  = htmlspecialchars(userRole());
  $titleFull = 'LMS • ' . $title;
  echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"/>';
  echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>';
  echo '<title>'.$titleFull.'</title>';
  echo '<link rel="stylesheet" href="/assets/style.css" />';
  echo '</head><body>';
  echo '<header class="topbar"><div class="brand"><div class="logo"></div> LMS</div>';
  echo '<nav class="nav">';
  foreach ($menu as $href=>$label) {
    $cls = ($active===$href)?' class="active"':'';
    echo '<a'.$cls.' href="/'.$href.'">'.htmlspecialchars($label).'</a>';
  }
  echo '</nav>';
  echo '<div class="userbox">'.$email.' • '.strtoupper($role).' <a class="btn ghost" href="/logout">Выйти</a></div>';
  echo '</header>';
  echo '<main class="container">';
  echo $content;
  echo '</main>';
  echo '<script src="/assets/app.js"></script>';
  echo '</body></html>';
}

function menuFor(string $role, array $ROLE_ACCESS, array $ROUTE_TITLES): array {
  $menu = [];
  foreach ($ROLE_ACCESS[$role] ?? [] as $r) {
    // скрываем технические внутренние маршруты (course, quiz, doc) из меню
    if (in_array($r, ['course','quiz','doc'], true)) continue;
    $menu[$r] = $ROUTE_TITLES[$r] ?? ucfirst($r);
  }
  return $menu;
}

// ----------------------------
// Views
// ----------------------------
function view_login(): void {
  $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
  echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"/>';
  echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>';
  echo '<title>Вход — LMS</title>';
  echo '<link rel="stylesheet" href="/assets/style.css" />';
  echo '</head><body class="loginBody">';
  echo '<div class="loginBox">';
  echo '<div class="brand big"><div class="logo"></div> LMS</div>';
  echo '<h1>Вход</h1>';
  if ($flash) echo '<div class="flash">'.$flash.'</div>';
  echo '<form method="post" action="/login" class="stack">';
  echo '<label>Email <input type="email" name="email" required placeholder="you@company.com"/></label>';
  echo '<label>Роль ';
  echo '<select name="role"><option value="operator">Оператор</option><option value="hr">HR</option><option value="trainer">Тренер</option><option value="admin">Админ</option></select>';
  echo '</label>';
  echo '<button class="btn primary" type="submit">Войти</button>';
  echo '</form>';
  echo '<div class="muted small">В продакшене здесь будет кнопка корпоративного SSO (SAML/OIDC).</div>';
  echo '</div></body></html>';
}

function card(string $title, string $html): string {
  return '<section class="card"><h3>'.htmlspecialchars($title).'</h3>'.$html.'</section>';
}

// ----------------------------
// Router
// ----------------------------
if (route() === 'login') { view_login(); exit; }

$role = userRole();
$menu = menuFor($role, $ROLE_ACCESS, $ROUTE_TITLES);
$title = $ROUTE_TITLES[route()] ?? 'LMS';

ob_start();
switch (route()) {
  case 'dashboard':
    echo '<div class="grid">';
    if ($role !== 'hr') {
      echo card('Мой прогресс', '<div class="kpi"><span class="big" id="kpiCompleted">0</span> курсов завершено</div><div class="progress"><div id="progressBar" class="bar" style="width:0%"></div></div>');
      echo card('Ближайшие активности', '<table class="table" id="upcoming"><tr><th>Дата</th><th>Событие</th><th></th></tr></table>');
    }
    if ($role === 'hr' || $role === 'admin') {
      echo card('Документы на ревью', '<div id="docsReview" class="stack"></div>');
      echo card('HR‑метрики', '<table class="table"><tr><th>Показатель</th><th>Значение</th></tr><tr><td>Просрочено ревью документов</td><td><span class="tag red">3</span></td></tr><tr><td>Заявки на отпуск в ожидании</td><td><span class="tag yellow">4</span></td></tr></table>');
    }
    if ($role === 'trainer' || $role === 'admin') {
      echo card('Метрики тренера', '<table class="table"><tr><th>Группа</th><th>Завершение</th><th>Средний балл</th></tr><tr><td>Склад‑1</td><td>78%</td><td>82</td></tr><tr><td>Склад‑2</td><td>64%</td><td>79</td></tr></table>');
    }
    echo card('Рекомендованные курсы', '<div id="courseCards" class="grid"></div>');
    echo '</div>';
    break;

  case 'courses':
    echo '<div class="row between"><h2>Каталог курсов</h2><input class="input" placeholder="Поиск курса…" oninput="filterCourses(this.value)"></div>';
    echo '<div id="catalog" class="grid"></div>';
    break;

  case 'course':
    echo '<div class="breadcrumbs"><a href="/courses">Каталог</a> › <b id="courseTitle">Курс</b></div>';
    echo '<div class="grid two">';
    echo card('Урок', '<div class="video"><iframe width="100%" height="320" src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video" frameborder="0" allowfullscreen></iframe></div><div class="muted">Описание курса. Встроенный плеер поддерживает YouTube/Vimeo/HLS.</div><div class="row gap"><a class="btn primary" href="/quiz">Пройти тест</a><button class="btn" onclick="markLesson()">Отметить как просмотрено</button><span class="pill" id="lessonStatus">Прогресс: 0%</span></div>');
    echo card('Содержание', '<table class="table"><tr><th>#</th><th>Урок</th><th>Статус</th></tr><tbody id="lessonList"></tbody></table>');
    echo '</div>';
    break;

  case 'quiz':
    echo '<div class="breadcrumbs"><a href="/course">Курс</a> › <b>Тест</b></div>';
    echo card('Пожарная безопасность — базовый', '<div class="row between"><div class="pill">Таймер: <span id="timer">05:00</span></div><div class="muted">Попытка №1 из 2 • Проходной балл 80%</div></div><div id="quizArea" class="stack"></div><div class="row end gap"><a class="btn ghost" href="/course">← Назад</a><button class="btn primary" onclick="nextQ()">Дальше →</button><button class="btn ok" onclick="finishQuiz()">Завершить</button></div>');
    break;

  case 'vacations':
    echo '<div class="row between"><h2>Отпуска</h2></div>';
    echo '<div class="grid two">';
    echo card('Календарь (ноябрь 2025)', '<table class="table"><tr><th>Сотрудник</th><th>Даты</th><th>Статус</th></tr><tr><td>Иван Петров</td><td>23–27 ноя</td><td><span class="tag green">одобрено</span></td></tr><tr><td>Мария Орлова</td><td>12–15 ноя</td><td><span class="tag yellow">на согласовании</span></td></tr><tr><td>Сергей Ким</td><td>18–19 ноя</td><td><span class="tag red">отклонено</span></td></tr></table>');
    echo card('Новая заявка', '<input class="input" placeholder="Тип (ежегодный/больничный/учебный)" id="vacType"><div class="row"><input class="input" type="date" id="vacFrom"><input class="input" type="date" id="vacTo"></div><textarea class="input" rows="3" placeholder="Комментарий" id="vacComment"></textarea><div class="row between"><div class="muted">Остаток: <b>10</b> дней</div><button class="btn primary" onclick="submitVacation()">Отправить</button></div>');
    echo '</div>';
    break;

  case 'docs':
    echo '<div class="row between"><h2>Документы</h2><a class="btn" href="/doc">+ Новый документ</a></div>';
    echo '<div id="docList" class="grid"></div>';
    break;

  case 'doc':
    echo '<div class="breadcrumbs"><a href="/docs">Документы</a> › <b id="docTitle">Документ</b></div>';
    echo '<div class="grid two">';
    echo card('Регламент: Онбординг — чек‑лист', '<p class="muted">Редактор (Markdown/HTML) — макет. Ниже «сырой» MD:</p><pre class="code" id="mdArea">---\ntitle: Онбординг — чек‑лист\nstatus: draft\nreview_due: 2025-12-01\n---\n\n1. Подготовить рабочее место\n2. Доступы: почта, CRM, LMS\n3. Назначить наставника\n4. Бриф «Культура и ценности»</pre>');
    echo card('Мета‑данные', '<div class="row"><span class="pill">Статус: draft</span><span class="pill">Владелец: HR</span></div><button class="btn ok" onclick="publishDoc()">Опубликовать</button><a class="btn" href="/docs">← К списку</a><div class="footer-note">Связь с GitHub: <span class="muted">/content/policies/onboarding.md</span></div>');
    echo '</div>';
    break;

  case 'admin':
    echo '<h2>Админка</h2>';
    echo '<div class="grid two">';
    echo card('Пользователи', '<table class="table"><tr><th>Имя</th><th>Email</th><th>Роль</th><th></th></tr><tr><td>Иван Петров</td><td>ivan@corp</td><td>HR</td><td><button class="btn">Редактировать</button></td></tr><tr><td>Мария Орлова</td><td>maria@corp</td><td>Тренер</td><td><button class="btn">Редактировать</button></td></tr></table>');
    echo card('Настройки', '<label class="muted">Видео‑провайдер</label><select class="input"><option>YouTube</option><option>Vimeo</option><option>HLS (внутренний)</option></select><label class="muted">S3‑хранилище</label><input class="input" placeholder="s3://bucket/…"><button class="btn ok">Сохранить</button><button class="btn" onclick="exportRolePages()">Скачать версии по ролям (HTML)</button>');
    echo '</div>';
    break;

  default:
    http_response_code(404);
    echo '<h1>404</h1><p>Страница не найдена</p>';
    break;
}
$content = ob_get_clean();
layout($title, $content, $menu, route());
